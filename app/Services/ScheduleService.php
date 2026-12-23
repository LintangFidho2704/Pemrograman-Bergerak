<?php
namespace App\Services;
use App\Models\{Schedule,Shift,User};
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
class ScheduleService {
    public static function check(int $user,string $date,Shift $shift,?int $ignore=null): void {
        $existing=Schedule::with('shift','attendance')->where('user_id',$user)->whereBetween('date',[Carbon::parse($date)->subDay()->toDateString(),Carbon::parse($date)->addDay()->toDateString()])->get();
        foreach($existing as $other){
            if($other->id===$ignore) continue;
            if($other->date===$date) throw ValidationException::withMessages(['date'=>'Jadwal sudah ada untuk '.$date.'. Ubah dari daftar jadwal.']);
            if($shift->is_off||$other->shift->is_off) continue;
            [$a,$b]=$shift->bounds($date); [$c,$d]=$other->shift->bounds($other->date);
            if($a->lt($d)&&$b->gt($c)) throw ValidationException::withMessages(['date'=>'Shift bentrok dengan jadwal tanggal '.$other->date.'.']);
        }
    }
}
