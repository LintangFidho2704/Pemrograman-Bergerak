@extends('layouts.app')
@section('title','Pengaturan Outlet')
@section('back',route('admin.more'))
@section('content')
<x-card><form method="post" action="{{route('admin.settings.save')}}" class="form-stack">@csrf
<label>Nama outlet<input name="name" required value="{{old('name',$outlet->name)}}"></label>
<label>Alamat<textarea name="address" required>{{old('address',$outlet->address)}}</textarea></label>
<div class="two"><label>Latitude<input type="number" step="any" name="latitude" value="{{$outlet->latitude}}" required></label><label>Longitude<input type="number" step="any" name="longitude" value="{{$outlet->longitude}}" required></label></div>
<label>Radius presensi (m)<input type="number" name="radius" value="{{$outlet->radius}}" min="1" max="10000" required></label>
<label>Toleransi terlambat (menit)<input type="number" name="tolerance" value="{{$outlet->tolerance}}" min="0" max="180" required></label>
<label>Batas akurasi GPS (m)<input type="number" name="max_accuracy" value="{{$outlet->max_accuracy}}" min="1" max="1000" required></label>
<label>Mode presensi<select name="simulation"><option value="1" @selected($outlet->simulation)>Simulasi lokasi (demo)</option><option value="0" @selected(!$outlet->simulation)>GPS perangkat</option></select></label>
<p class="help">Waktu server: Asia/Jakarta. GPS membutuhkan localhost atau HTTPS dan izin lokasi.</p>
<x-button>Simpan Pengaturan</x-button></form></x-card>
@endsection
