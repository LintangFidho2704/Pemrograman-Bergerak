<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Schedule extends Model {
    protected $guarded=[];
    protected $casts=['published'=>'boolean'];
    public function user(){return $this->belongsTo(User::class);}
    public function shift(){return $this->belongsTo(Shift::class);}
    public function attendance(){return $this->hasOne(Attendance::class);}
}
