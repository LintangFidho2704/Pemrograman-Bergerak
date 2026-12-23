<?php
namespace App\Http\Controllers;
use App\Models\{User,Shift,Schedule,Attendance,LeaveRequest,OutletSetting,ActivityLog};
use App\Services\{Audit,ScheduleService,AttendanceCorrection};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class AdminController {
    public function home(){
        $today=now()->toDateString(); $active=User::where('role','crew')->where('status','active')->count();
        $rows=$this->rows(['from'=>$today,'to'=>$today,'active_only'=>true]);
        $scheduled=$rows->whereNotIn('label',['OFF','Izin disetujui','Sakit disetujui','Cuti disetujui'])->count();
        $present=$rows->whereNotNull('attendance')->count(); $off=$rows->where('label','OFF')->count();
        $absent=$rows->whereIn('label',['Belum Presensi','Alpa'])->count(); $pending=LeaveRequest::where('status','pending')->count();
        $week=[]; for($i=6;$i>=0;$i--){$d=now()->subDays($i); $week[]=['date'=>$d->format('d/m'),'count'=>Attendance::where('date',$d->toDateString())->count()];}
        return view('admin.home',compact('active','scheduled','present','off','absent','pending','week'));
    }
    public function employees(Request $r){
        $q=User::where('role','crew');
        if($r->filled('q')) $q->where(fn($b)=>$b->where('name','like','%'.$r->q.'%')->orWhere('login_id','like','%'.$r->q.'%'));
        if($r->filled('status')) $q->where('status',$r->status);
        if($r->filled('position')) $q->where('position','like','%'.$r->position.'%');
        return view('admin.employees',['employees'=>$q->orderBy('name')->get()]);
    }
    public function employeeForm(?int $id=null){$employee=$id?User::where('role','crew')->findOrFail($id):null;return view('admin.employee-form',compact('employee'));}
    public function saveEmployee(Request $r,?int $id=null){
        $employee=$id?User::where('role','crew')->findOrFail($id):null;
        $v=$r->validate(['login_id'=>['required','alpha_dash','max:60',Rule::unique('users','login_id')->ignore($id)],'name'=>'required|string|max:120','position'=>'required|string|max:100','status'=>'required|in:active,inactive,archived','password'=>($id?'nullable':'required').'|string|min:3|max:100']);
        if(empty($v['password'])) unset($v['password']);
        DB::transaction(function()use($employee,$v){
            $before=$employee?->toArray();
            if($employee)$employee->update($v);else $employee=User::create($v+['role'=>'crew']);
            Audit::log($before?'Ubah karyawan':'Tambah karyawan','Karyawan #'.$employee->id,$before,$employee->fresh()->toArray());
        });
        return redirect()->route('admin.employees')->with('success','Data karyawan disimpan.');
    }
    public function resetPassword(Request $r,int $id){
        $v=$r->validate(['password'=>'required|string|min:3|max:100']); $u=User::where('role','crew')->findOrFail($id);
        DB::transaction(function()use($u,$v){$u->update($v);Audit::log('Reset password','Karyawan #'.$u->id);});
        return back()->with('success','Password berhasil direset.');
    }
    public function schedule(Request $r){
        $v=$r->validate(['month'=>'nullable|date_format:Y-m','user_id'=>'nullable|integer']);$month=$v['month']??now()->format('Y-m');
        $start=Carbon::createFromFormat('!Y-m',$month);
        $q=Schedule::with('user','shift','attendance')->whereBetween('date',[$start->toDateString(),$start->copy()->endOfMonth()->toDateString()]);
        if(!empty($v['user_id']))$q->where('user_id',$v['user_id']);
        return view('admin.schedules',['schedules'=>$q->orderBy('date')->get(),'month'=>$month,'employees'=>$this->crew(),'shifts'=>Shift::orderBy('id')->get()]);
    }
    public function scheduleForm(?int $id=null){
        return view('admin.schedule-form',['schedule'=>$id?Schedule::with('attendance')->findOrFail($id):null,'employees'=>$this->crew(),'shifts'=>Shift::all()]);
    }
    public function saveSchedule(Request $r,?int $id=null){
        $v=$r->validate(['user_id'=>'required|exists:users,id','shift_id'=>'required|exists:shifts,id','date'=>'required|date_format:Y-m-d','end_date'=>'nullable|date_format:Y-m-d|after_or_equal:date','published'=>'nullable|boolean','weekdays'=>'nullable|array','weekdays.*'=>'integer|between:0,6','intent'=>'nullable|in:preview,save']);
        $shift=Shift::findOrFail($v['shift_id']);$start=Carbon::parse($v['date']);$end=Carbon::parse($v['end_date']??$v['date']);
        if($start->diffInDays($end)>62) throw ValidationException::withMessages(['end_date'=>'Maksimum 63 hari per penyalinan.']);
        $preview=($v['intent']??'save')==='preview';
        $count=DB::transaction(function()use($v,$id,$shift,$start,$end,$preview){
            $user=User::where('role','crew')->where('status','active')->whereKey($v['user_id'])->lockForUpdate()->firstOrFail();
            $schedule=$id?Schedule::lockForUpdate()->findOrFail($id):null;
            if($schedule?->attendance()->exists()) throw ValidationException::withMessages(['date'=>'Jadwal yang telah memiliki presensi tidak dapat diubah.']);
            if($schedule && $schedule->user_id!=$user->id) throw ValidationException::withMessages(['user_id'=>'Karyawan pada jadwal lama tidak dapat diganti.']);
            $days=0;
            for($day=$start->copy();$day->lte($end);$day->addDay()){
                if(!empty($v['weekdays'])&&!in_array($day->dayOfWeek,$v['weekdays'])) continue;
                $date=$day->toDateString(); ScheduleService::check($user->id,$date,$shift,$schedule?->id);
                if($preview){$days++;if($schedule)break;continue;}
                $data=['user_id'=>$user->id,'shift_id'=>$shift->id,'date'=>$date,'published'=>(bool)($v['published']??false)];
                $before=$schedule?->toArray();
                if($schedule){$schedule->update($data);$saved=$schedule;}else $saved=Schedule::create($data);
                Audit::log($schedule?'Ubah jadwal':'Buat jadwal','Jadwal #'.$saved->id,$before,$saved->fresh()->toArray());
                if($saved->published) Audit::notice($user->id,'Jadwal terbit',$date.' · '.$shift->label().' · '.$shift->hours());
                $days++; if($schedule)break;
            }
            if(!$days)throw ValidationException::withMessages(['weekdays'=>'Tidak ada tanggal sesuai pilihan.']);
            return $days;
        });
        if($preview)return back()->withInput()->with('success','Pratinjau: '.$count.' jadwal tidak bentrok. Belum ada data disimpan.');
        return redirect()->route('admin.schedules',['month'=>$start->format('Y-m')])->with('success','Jadwal disimpan.');
    }
    public function shifts(){return view('admin.shifts',['shifts'=>Shift::all()]);}
    public function saveShift(Request $r,?int $id=null){
        $v=$r->validate(['name'=>['required','string','max:50',Rule::unique('shifts')->ignore($id)],'is_off'=>'nullable|boolean','start_time'=>'nullable|date_format:H:i','end_time'=>'nullable|date_format:H:i','color'=>'required|regex:/^#[0-9a-fA-F]{6}$/','tolerance'=>'nullable|integer|between:0,180']);
        $v['is_off']=(bool)($v['is_off']??false);
        if($v['is_off']){$v['start_time']=null;$v['end_time']=null;}
        elseif(empty($v['start_time'])||empty($v['end_time'])||$v['start_time']===$v['end_time'])throw ValidationException::withMessages(['start_time'=>'Isi jam masuk dan pulang yang berbeda.']);
        DB::transaction(function()use($v,$id){
            $shift=$id?Shift::lockForUpdate()->findOrFail($id):new Shift;
            $before=$id?$shift->toArray():null; $shift->fill($v); $shift->save();
            foreach($shift->schedules()->where('date','>=',now()->toDateString())->get() as $s)ScheduleService::check($s->user_id,$s->date,$shift,$s->id);
            Audit::log($id?'Ubah shift':'Tambah shift','Shift #'.$shift->id,$before,$shift->toArray());
        });
        return back()->with('success','Jenis shift disimpan.');
    }
    private function crew(){return User::where('role','crew')->orderBy('name')->get();}
    private function filters(Request $r,bool $report=false): array {
        $v=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d|after_or_equal:from','user_id'=>'nullable|integer','shift_id'=>'nullable|integer','status'=>'nullable|string|max:100','q'=>'nullable|string|max:100']);
        $v['from']=$v['from']??($report?now()->startOfMonth()->toDateString():now()->toDateString());
        $v['to']=$v['to']??now()->toDateString();
        if($v['to']<$v['from']) throw ValidationException::withMessages(['to'=>'Tanggal akhir harus setelah tanggal awal.']);
        return $v;
    }
    private function rows(array $filters){
        $q=Schedule::with(['user','shift','attendance'])->where(fn($b)=>$b->where('published',true)->orWhereHas('attendance'))->whereBetween('date',[$filters['from'],$filters['to']]);
        if(!empty($filters['active_only']))$q->whereHas('user',fn($b)=>$b->where('status','active'));
        if(!empty($filters['q']))$q->whereHas('user',fn($b)=>$b->where('name','like','%'.$filters['q'].'%')->orWhere('login_id','like','%'.$filters['q'].'%'));
        if(!empty($filters['user_id']))$q->where('user_id',$filters['user_id']);
        if(!empty($filters['shift_id']))$q->where('shift_id',$filters['shift_id']);
        $leaves=LeaveRequest::where('status','approved')->whereIn('type',['izin','sakit','cuti'])->whereBetween('date',[$filters['from'],$filters['to']])->get()->keyBy(fn($l)=>$l->user_id.'|'.$l->date);
        return $q->orderByDesc('date')->get()->map(function($s)use($leaves){
            $a=$s->attendance; $leave=$leaves->get($s->user_id.'|'.$s->date);
            if($a){$label=$a->statusLabel();if(!$a->check_out)$label=now()->gt(Carbon::parse($s->date.' '.$a->shift_start)->addSeconds($a->targetSeconds()))?'Belum Lengkap':'Sedang Bekerja';}
            elseif($s->shift->is_off)$label='OFF';
            elseif($leave)$label=ucfirst($leave->type).' disetujui';
            else{[, $end]=$s->shift->bounds($s->date);$label=now()->gt($end)?'Alpa':'Belum Presensi';}
            return ['schedule'=>$s,'attendance'=>$a,'label'=>$label];
        })->filter(fn($row)=>empty($filters['status'])||$row['label']===$filters['status'])->values();
    }
    public function monitoring(Request $r){
        $filters=$this->filters($r);return view('admin.monitoring',['rows'=>$this->rows($filters),'filters'=>$filters,'employees'=>$this->crew(),'shifts'=>Shift::all(),'report'=>false]);
    }
    public function report(Request $r){
        $filters=$this->filters($r,true); $rows=$this->rows($filters);
        if($r->query('export')==='csv')return response()->streamDownload(function()use($rows){
            $f=fopen('php://output','w'); fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Karyawan','Tanggal','Shift','Masuk','Pulang','Durasi (detik)','Lokasi','Status'],',','"','');
            $safe=fn($x)=>preg_match('/^[=+@\-\t\r]/',(string)$x)?"'".$x:$x;
            foreach($rows as $row){$s=$row['schedule'];$a=$row['attendance'];fputcsv($f,[$safe($s->user->name),$s->date,$safe($a?->shift_name??$s->shift->name),$a?->check_in?->format('Y-m-d H:i:s'),$a?->check_out?->format('Y-m-d H:i:s'),$a?->duration_seconds,$a?->location_mode,$row['label']],',','"','');} fclose($f);
        },'coffee-attendance.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
        return view('admin.monitoring',['rows'=>$rows,'filters'=>$filters,'employees'=>$this->crew(),'shifts'=>Shift::all(),'report'=>true]);
    }
    public function correct(Request $r,int $id){
        $v=$r->validate(['check_in'=>'required|date_format:Y-m-d\TH:i','check_out'=>'nullable|date_format:Y-m-d\TH:i','reason'=>'required|string|max:1000']);
        DB::transaction(function()use($id,$v){
            $s=Schedule::findOrFail($id); User::whereKey($s->user_id)->lockForUpdate()->firstOrFail();$s=Schedule::lockForUpdate()->findOrFail($id);
            AttendanceCorrection::apply($s,$v['check_in'],$v['check_out']??null,$v['reason']);
        });return back()->with('success','Koreksi tersimpan.');
    }
    public function requests(Request $r){
        $q=LeaveRequest::with('user')->latest();if($r->filled('status'))$q->where('status',$r->status);
        return view('admin.requests',['requests'=>$q->get()]);
    }
    public function decide(Request $r,int $id){
        $v=$r->validate(['status'=>'required|in:approved,rejected','reason'=>'nullable|required_if:status,rejected|string|max:1000']);
        DB::transaction(function()use($id,$v){
            $initial=LeaveRequest::findOrFail($id);User::whereKey($initial->user_id)->lockForUpdate()->firstOrFail();$req=LeaveRequest::lockForUpdate()->findOrFail($id);
            if($req->status!=='pending')throw ValidationException::withMessages(['status'=>'Pengajuan sudah diproses.']);
            if($v['status']==='approved' && $req->type==='koreksi'){
                $s=Schedule::where('user_id',$req->user_id)->where('date',$req->date)->lockForUpdate()->first();
                if(!$s)throw ValidationException::withMessages(['status'=>'Tidak ada jadwal untuk koreksi ini.']);
                AttendanceCorrection::apply($s,$req->proposed_in,$req->proposed_out,'Pengajuan #'.$req->id.': '.$req->reason,true);
            }
            if($v['status']==='approved' && $req->type!=='koreksi' && Attendance::where('user_id',$req->user_id)->where('date',$req->date)->exists())throw ValidationException::withMessages(['status'=>'Tanggal tersebut sudah memiliki presensi.']);
            $before=$req->toArray();$req->update(['status'=>$v['status'],'decision_reason'=>$v['reason']??null,'decided_by'=>auth()->id()]);
            Audit::log('Putuskan pengajuan','Pengajuan #'.$req->id,$before,$req->fresh()->toArray(),$v['reason']??null);
            Audit::notice($req->user_id,'Pengajuan '.LeaveRequest::STATUSES[$req->status],LeaveRequest::TYPES[$req->type].' '.$req->date.' · '.($v['reason']??'Keputusan admin'));
        });return back()->with('success','Keputusan disimpan.');
    }
    public function settings(){return view('admin.settings',['outlet'=>OutletSetting::current()]);}
    public function saveSettings(Request $r){
        $v=$r->validate(['name'=>'required|string|max:100','address'=>'required|string|max:255','latitude'=>'required|numeric|between:-90,90','longitude'=>'required|numeric|between:-180,180','radius'=>'required|integer|between:1,10000','tolerance'=>'required|integer|between:0,180','max_accuracy'=>'required|integer|between:1,1000','simulation'=>'required|boolean']);
        DB::transaction(function()use($v){$outlet=OutletSetting::current();$before=$outlet->toArray();$outlet->update($v);Audit::log('Pengaturan outlet','Outlet',$before,$outlet->fresh()->toArray());});
        return back()->with('success','Pengaturan disimpan.');
    }
    public function announcements(){return view('admin.announcements',['employees'=>$this->crew()]);}
    public function announce(Request $r){
        $v=$r->validate(['user_id'=>'required|string','title'=>'required|string|max:120','message'=>'required|string|max:1000']);
        $q=User::where('role','crew')->where('status','active');if($v['user_id']!=='all')$q->whereKey($v['user_id']);
        $ids=$q->pluck('id');if($ids->isEmpty())throw ValidationException::withMessages(['user_id'=>'Tidak ada penerima aktif.']);
        DB::transaction(function()use($ids,$v){foreach($ids as $id)Audit::notice($id,$v['title'],$v['message']);Audit::log('Kirim pengumuman','Notifikasi',null,['title'=>$v['title'],'recipients'=>$ids->all()]);});
        return back()->with('success','Pengumuman dikirim.');
    }
    public function activity(){return view('admin.activity',['logs'=>ActivityLog::with('user')->latest()->limit(150)->get()]);}
    public function more(){return view('admin.more');}
}
