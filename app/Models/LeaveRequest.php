<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LeaveRequest extends Model {
    protected $table='requests'; protected $guarded=[];
    public const TYPES=['izin'=>'Izin','sakit'=>'Sakit','cuti'=>'Cuti','koreksi'=>'Koreksi presensi'];
    public const STATUSES=['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak','cancelled'=>'Dibatalkan'];
    public function user(){return $this->belongsTo(User::class);}
}
