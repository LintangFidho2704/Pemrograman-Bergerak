<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
class Attendance extends Model {
    protected $guarded=[];
    protected $casts=['check_in'=>'datetime','check_out'=>'datetime','duration_seconds'=>'integer'];
    public function user(){return $this->belongsTo(User::class);}
    public function schedule(){return $this->belongsTo(Schedule::class);}
    public function durationLabel(): string {return $this->duration_seconds===null?'—':intdiv($this->duration_seconds,3600).'j '.str_pad((string)intdiv($this->duration_seconds%3600,60),2,'0',STR_PAD_LEFT).'m';}
    public function statusLabel(): string {return $this->status==='late'?'Terlambat':'Tepat Waktu';}
    public function targetSeconds(): int {
        $start=Carbon::parse($this->date.' '.$this->shift_start); $end=Carbon::parse($this->date.' '.$this->shift_end);
        if($end->lte($start)) $end->addDay(); return (int)$start->diffInSeconds($end);
    }
}
