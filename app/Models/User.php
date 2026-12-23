<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
    protected $fillable=['login_id','name','password','role','position','status'];
    protected $hidden=['password','remember_token'];
    protected function casts(): array { return ['password'=>'hashed']; }
    public function schedules(){return $this->hasMany(Schedule::class);}
    public function attendances(){return $this->hasMany(Attendance::class);}
    public function requests(){return $this->hasMany(LeaveRequest::class);}
    public function notices(){return $this->hasMany(Notice::class);}
}
