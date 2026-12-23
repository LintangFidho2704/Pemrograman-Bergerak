<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OutletSetting extends Model {
    protected $guarded=[];
    protected $casts=['simulation'=>'boolean'];
    public static function current(): self {return self::firstOrFail();}
}
