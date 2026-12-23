<?php
namespace App\Services;
use App\Models\{Attendance,Schedule,OutletSetting,LeaveRequest};
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
class AttendanceCorrection {
    public static function apply(Schedule $schedule,string $in,?string $out,string $reason,bool $clockOnly=false): Attendance {
        $schedule->loadMissing('shift'); $shift=$schedule->shift;
        $record=$schedule->attendance()->lockForUpdate()->first();
        if(!$record && (!$schedule->published||$shift->is_off)) throw ValidationException::withMessages(['correction'=>'Koreksi memerlukan jadwal kerja yang sudah terbit.']);
        if(!$record && LeaveRequest::where('user_id',$schedule->user_id)->where('date',$schedule->date)->where('status','approved')->whereIn('type',['izin','sakit','cuti'])->exists()) throw ValidationException::withMessages(['correction'=>'Tanggal ini memiliki izin yang disetujui.']);
        $before=$record?->toArray();
        $start=Carbon::parse($clockOnly?$schedule->date.' '.$in:$in);
        $end=$out?Carbon::parse($clockOnly?$schedule->date.' '.$out:$out):null;
        if(!$end && (!$record || $record->check_out)) throw ValidationException::withMessages(['check_out'=>'Jam pulang wajib diisi untuk presensi lengkap atau koreksi baru.']);
        if($clockOnly && $end && $end->lt($start)) $end->addDay();
        if(($end&&($end->lt($start)||$start->diffInHours($end)>48))||$start->toDateString()!==$schedule->date) throw ValidationException::withMessages(['correction'=>'Tanggal masuk harus sama dengan tanggal jadwal, dan pulang tidak boleh sebelum masuk atau lebih dari 48 jam.']);
        $tolerance=$record?->tolerance??$shift->tolerance??OutletSetting::current()->tolerance;
        $scheduled=Carbon::parse($schedule->date.' '.($record?->shift_start??$shift->start_time))->addMinutes($tolerance);
        $fields=['check_in'=>$start,'check_out'=>$end,'duration_seconds'=>$end?(int)$start->diffInSeconds($end):null,'status'=>$start->gt($scheduled)?'late':'on_time'];
        if($record) $record->update($fields);
        else $record=Attendance::create($fields+['schedule_id'=>$schedule->id,'user_id'=>$schedule->user_id,'date'=>$schedule->date,'shift_name'=>$shift->name,'shift_start'=>$shift->start_time,'shift_end'=>$shift->end_time,'tolerance'=>$tolerance,'location_mode'=>'manual','distance_m'=>0]);
        Audit::log('Koreksi presensi','Presensi #'.$record->id,$before,$record->fresh()->toArray(),$reason);
        Audit::notice($schedule->user_id,'Koreksi presensi','Presensi tanggal '.$schedule->date.' diperbarui: '.$reason);
        return $record;
    }
}
