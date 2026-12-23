<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\{User,Shift,Schedule,Attendance,OutletSetting,LeaveRequest,Notice};
use Carbon\Carbon;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        OutletSetting::firstOrCreate(['id'=>1],['name'=>'Sudirman Madiun (347)','address'=>'Jl. Sudirman, Madiun','latitude'=>-7.6362043,'longitude'=>111.5347596,'radius'=>100,'tolerance'=>15,'max_accuracy'=>50,'simulation'=>true]);
        $admin=User::firstOrCreate(['login_id'=>'admin'],['name'=>'Admin Outlet','role'=>'admin','position'=>'Manager','status'=>'active','password'=>'123']);
        $pagi=Shift::firstOrCreate(['name'=>'Pagi'],['start_time'=>'08:00','end_time'=>'16:00','color'=>'#07966e']);
        $sore=Shift::firstOrCreate(['name'=>'Sore'],['start_time'=>'15:00','end_time'=>'23:00','color'=>'#e99a20']);
        $off=Shift::firstOrCreate(['name'=>'OFF'],['is_off'=>true,'color'=>'#a1a1aa']);
        foreach(['crew'=>'Rizky Aditya Pratama','lintang'=>'Muhammad Lintang','nadia'=>'Nadia','dimas'=>'Dimas','ayu'=>'Ayu'] as $id=>$name){
            $u=User::firstOrCreate(['login_id'=>$id],['name'=>$name,'role'=>'crew','position'=>'Barista','password'=>'123','status'=>'active']);
            for($offset=-12;$offset<=14;$offset++){
                $date=now()->startOfDay()->addDays($offset)->toDateString();
                $shift=$offset===0?($id==='ayu'?$off:$pagi):($offset%6===0?$off:($offset%3===0?$sore:$pagi));
                $schedule=Schedule::firstOrCreate(['user_id'=>$u->id,'date'=>$date],['shift_id'=>$shift->id,'published'=>true]);
                if($offset<0 && !$shift->is_off && $schedule->shift_id===$shift->id && $offset%5!==0){
                    [$start,$end]=$shift->bounds($date); $in=$start->copy()->subMinutes(2); $out=$end->copy()->addMinutes(5);
                    Attendance::firstOrCreate(['schedule_id'=>$schedule->id],['user_id'=>$u->id,'date'=>$date,'shift_name'=>$shift->name,'shift_start'=>$shift->start_time,'shift_end'=>$shift->end_time,'check_in'=>$in,'check_out'=>$out,'duration_seconds'=>(int)$in->diffInSeconds($out),'status'=>'on_time','location_mode'=>'simulation','distance_m'=>25,'checkout_distance_m'=>25,'checkout_location_mode'=>'simulation']);
                }
            }
            Notice::firstOrCreate(['user_id'=>$u->id,'title'=>'Selamat datang'],['message'=>'Jadwal shift Anda telah diterbitkan.']);
            if($id==='nadia') LeaveRequest::firstOrCreate(['user_id'=>$u->id,'date'=>now()->addDay()->toDateString(),'type'=>'izin'],['reason'=>'Keperluan keluarga','status'=>'pending']);
        }
    }
}
