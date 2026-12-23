@extends('layouts.app')
@section('title','Jenis Shift')
@section('back',route('admin.schedules'))
@section('content')
@foreach($shifts->concat([new \App\Models\Shift(['color'=>'#805332'])]) as $shift)
<x-card><details {{$shift->exists?'':'open'}}><summary><h3>{{$shift->exists?$shift->label().' · '.$shift->hours():'Tambah Jenis Shift'}}</h3></summary>
<form method="post" action="{{route('admin.shifts.save',$shift->id)}}" class="form-stack">@csrf
<label>Nama shift<input name="name" value="{{$shift->name}}" required></label>
<label>Jenis<select name="is_off"><option value="0">Kerja</option><option value="1" @selected($shift->is_off)>OFF</option></select></label>
<div class="two"><label>Masuk<input type="time" name="start_time" value="{{substr($shift->start_time??'',0,5)}}"></label><label>Pulang<input type="time" name="end_time" value="{{substr($shift->end_time??'',0,5)}}"></label></div>
<div class="two"><label>Warna<input type="color" name="color" value="{{$shift->color}}"></label><label>Toleransi (menit)<input type="number" name="tolerance" min="0" max="180" value="{{$shift->tolerance}}" placeholder="Default outlet"></label></div>
<x-button>Simpan Shift</x-button></form></details></x-card>
@endforeach
@endsection
