<?php
namespace App\Services;
use App\Models\OutletSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
class Location {
    public static function validate(Request $request, OutletSetting $outlet): array {
        if($outlet->simulation) {
            $v=$request->validate(['simulation_distance'=>'required|in:25,1200']);
            $distance=(int)$v['simulation_distance'];
            $data=['location_mode'=>'simulation','distance_m'=>$distance,'latitude'=>round((float)$outlet->latitude+$distance/111195,7),'longitude'=>(float)$outlet->longitude,'accuracy'=>null];
        } else {
            $v=$request->validate(['latitude'=>'required|numeric|between:-90,90','longitude'=>'required|numeric|between:-180,180','accuracy'=>'required|numeric|min:0']);
            if($v['accuracy']>$outlet->max_accuracy) throw ValidationException::withMessages(['location'=>'Akurasi GPS belum memenuhi batas outlet.']);
            $lat1=deg2rad((float)$outlet->latitude); $lat2=deg2rad((float)$v['latitude']);
            $a=sin(($lat2-$lat1)/2)**2+cos($lat1)*cos($lat2)*sin(deg2rad((float)$v['longitude']-(float)$outlet->longitude)/2)**2;
            $distance=6371000*2*asin(sqrt(min(1,max(0,$a))));
            $data=['location_mode'=>'gps','distance_m'=>round($distance,2),'latitude'=>$v['latitude'],'longitude'=>$v['longitude'],'accuracy'=>$v['accuracy']];
        }
        if($distance>$outlet->radius) throw ValidationException::withMessages(['location'=>'Presensi ditolak: Anda berada di luar radius outlet ('.round($distance).' m).']);
        return $data;
    }
}
