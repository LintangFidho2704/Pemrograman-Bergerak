<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
class Shift extends Model {
    protected $guarded=[];
    protected $casts=['is_off'=>'boolean'];
    public function schedules(){return $this->hasMany(Schedule::class);}
    public function bounds(string $date): array {
        $start=Carbon::parse($date.' '.$this->start_time);
        $end=Carbon::parse($date.' '.$this->end_time);
        if($end->lte($start)) $end->addDay();
        return [$start,$end];
    }
    public function label(): string {return $this->is_off?'OFF':'Shift '.$this->name;}
    public function hours(): string {return $this->is_off?'Libur':substr($this->start_time,0,5).' - '.substr($this->end_time,0,5).' WIB';}
}
