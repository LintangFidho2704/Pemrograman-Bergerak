<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Models\{User,Attendance,Schedule,OutletSetting,LeaveRequest};
use App\Services\{Location,Audit};
use Carbon\Carbon;
class CrewController {
    private function calendar(Request $r): array {
        $month=$r->validate(['month'=>'nullable|date_format:Y-m','selected'=>'nullable|date_format:Y-m-d'])['month']??now()->format('Y-m');
        $base=Carbon::createFromFormat('!Y-m',$month); $selected=$r->query('selected', $month===now()->format('Y-m')?now()->toDateString():$base->toDateString());
        $dates=$r->user()->schedules()->with('shift')->where('published',true)->whereBetween('date',[$base->toDateString(),$base->copy()->endOfMonth()->toDateString()])->get()->keyBy('date');
        return ['month'=>$base,'selected'=>$selected,'dates'=>$dates,'selectedShift'=>$dates->get($selected)?->shift];
    }
    public function home(Request $r){
        $user=$r->user(); $today=now()->toDateString();
        return view('crew.home',$this->calendar($r)+[
            'todaySchedule'=>$user->schedules()->with(['shift','attendance'])->where('published',true)->where('date',$today)->first(),
            'active'=>$user->attendances()->whereNull('check_out')->latest('check_in')->first(),
            'approved'=>$user->requests()->where('date',$today)->where('status','approved')->whereIn('type',['izin','sakit','cuti'])->first(),
            'outlet'=>OutletSetting::current()
        ]);
    }
    public function schedule(Request $r){return view('crew.schedule',$this->calendar($r));}
    public function checkIn(Request $r){
        DB::transaction(function()use($r){
            $user=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $today=now()->toDateString(); $schedule=$user->schedules()->with('shift')->where('published',true)->where('date',$today)->lockForUpdate()->first();
            if(!$schedule || $schedule->shift->is_off) throw ValidationException::withMessages(['attendance'=>'Tidak ada shift kerja terbit untuk hari ini.']);
            if($user->requests()->where('date',$today)->where('status','approved')->whereIn('type',['izin','sakit','cuti'])->exists()) throw ValidationException::withMessages(['attendance'=>'Anda memiliki izin, sakit, atau cuti yang disetujui.']);
            if($schedule->attendance()->exists() || $user->attendances()->whereNull('check_out')->exists()) throw ValidationException::withMessages(['attendance'=>'Sesi presensi sudah tercatat atau masih aktif.']);
            $outlet=OutletSetting::current(); $location=Location::validate($r,$outlet); $now=now();
            [$start]=$schedule->shift->bounds($today); $tolerance=$schedule->shift->tolerance??$outlet->tolerance;
            Attendance::create($location+['user_id'=>$user->id,'schedule_id'=>$schedule->id,'date'=>$today,'shift_name'=>$schedule->shift->name,'shift_start'=>$schedule->shift->start_time,'shift_end'=>$schedule->shift->end_time,'tolerance'=>$tolerance,'check_in'=>$now,'status'=>$now->gt($start->addMinutes($tolerance))?'late':'on_time']);
        });
        return redirect()->route('crew.home')->with('success','Check In berhasil. Selamat bekerja!');
    }
    public function checkOut(Request $r){
        DB::transaction(function()use($r){
            User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $record=$r->user()->attendances()->whereNull('check_out')->lockForUpdate()->latest('check_in')->first();
            if(!$record) throw ValidationException::withMessages(['attendance'=>'Tidak ada sesi kerja aktif.']);
            $location=Location::validate($r,OutletSetting::current()); $end=now();
            if($end->lt($record->check_in)) throw ValidationException::withMessages(['attendance'=>'Waktu pulang tidak boleh sebelum jam masuk.']);
            $record->update(['check_out'=>$end,'duration_seconds'=>(int)$record->check_in->diffInSeconds($end),'checkout_location_mode'=>$location['location_mode'],'checkout_distance_m'=>$location['distance_m'],'checkout_latitude'=>$location['latitude'],'checkout_longitude'=>$location['longitude'],'checkout_accuracy'=>$location['accuracy']]);
        });
        return redirect()->route('crew.home')->with('success','Check Out berhasil. Durasi kerja telah tersimpan.');
    }
    public function recap(Request $r){
        $v=$r->validate(['month'=>'nullable|date_format:Y-m','sort'=>'nullable|in:desc,asc']); $month=$v['month']??now()->format('Y-m');
        $start=Carbon::createFromFormat('!Y-m',$month); $logs=$r->user()->attendances()->whereBetween('date',[$start->toDateString(),$start->copy()->endOfMonth()->toDateString()])->orderBy('date',$v['sort']??'desc')->get();
        $finished=$logs->whereNotNull('check_out'); $total=$finished->sum('duration_seconds'); $count=$logs->count();
        return view('crew.recap',compact('logs','total','count','month','finished'));
    }
    public function requests(Request $r){return view('crew.requests',['requests'=>$r->user()->requests()->latest()->get()]);}
    public function submitRequest(Request $r){
        $v=$r->validate(['type'=>'required|in:izin,sakit,cuti,koreksi','date'=>'required|date_format:Y-m-d','reason'=>'required|string|max:1000','proposed_in'=>'nullable|required_if:type,koreksi|date_format:H:i','proposed_out'=>'nullable|required_if:type,koreksi|date_format:H:i','attachment'=>'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120']);
        unset($v['attachment']);
        DB::transaction(function()use($r,$v){
            User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            if($r->user()->requests()->whereDate('date',$v['date'])->whereIn('status',['pending','approved'])->where('type',$v['type'])->exists()) throw ValidationException::withMessages(['date'=>'Pengajuan sejenis sudah ada pada tanggal ini.']);
            if($v['type']!=='koreksi') {$v['proposed_in']=null;$v['proposed_out']=null;}
            if($r->hasFile('attachment')){ $v['attachment']=$r->file('attachment')->store('requests','local'); $v['attachment_name']=$r->file('attachment')->getClientOriginalName(); }
            $r->user()->requests()->create($v);
            foreach(User::where('role','admin')->where('status','active')->pluck('id') as $id) Audit::notice($id,'Pengajuan baru',$r->user()->name.' mengirim pengajuan '.LeaveRequest::TYPES[$v['type']].'.');
        });
        return back()->with('success','Pengajuan dikirim.');
    }
    public function cancel(Request $r,int $id){
        $count=$r->user()->requests()->whereKey($id)->where('status','pending')->update(['status'=>'cancelled']);
        if(!$count) return back()->withErrors(['request'=>'Pengajuan tidak ditemukan atau tidak dapat dibatalkan.']);
        return back()->with('success','Pengajuan dibatalkan.');
    }
    public function attachment(Request $r,int $id){
        $record=LeaveRequest::findOrFail($id); abort_unless($r->user()->role==='admin'||$record->user_id===$r->user()->id,403);
        abort_unless($record->attachment && Storage::disk('local')->exists($record->attachment),404);
        return Storage::disk('local')->download($record->attachment,$record->attachment_name);
    }
}
