@extends('layouts.app')
@section('title',$schedule?'Ubah Jadwal':'Buat Jadwal')
@section('back',route('admin.schedules'))
@section('content')
<x-card><form method="post" action="{{route('admin.schedules.save',$schedule?->id)}}" class="form-stack" >@csrf
<label>Karyawan<select name="user_id" required>@foreach($employees->where('status','active') as $u)<option value="{{$u->id}}" @selected(old('user_id',$schedule?->user_id)==$u->id)>{{$u->name}}</option>@endforeach</select></label>
<label>Jenis shift<select name="shift_id" required>@foreach($shifts as $shift)<option value="{{$shift->id}}" @selected(old('shift_id',$schedule?->shift_id)==$shift->id)>{{$shift->label()}} · {{$shift->hours()}}</option>@endforeach</select></label>
<label>Tanggal mulai<input type="date" name="date" value="{{old('date',$schedule?->date??now()->toDateString())}}" required></label>
@if(!$schedule)<label>Sampai tanggal (opsional)<input type="date" name="end_date" value="{{old('end_date')}}"></label>
<div><label>Hari berulang (opsional)</label><div class="weekday-checkboxes">@foreach(['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $i=>$day)<label><input type="checkbox" name="weekdays[]" value="{{$i}}" @checked(in_array($i,old('weekdays',[])))> {{$day}}</label>@endforeach</div><small>Kosongkan untuk semua hari pada periode.</small></div>@endif
<label>Status penerbitan<select name="published"><option value="1" @selected(old('published',$schedule?->published??true))>Terbitkan</option><option value="0" @selected(old('published',$schedule?->published??true)==='0'||($schedule&&!$schedule->published))>Simpan draft</option></select></label>
<p class="help">Sistem menolak jadwal ganda dan benturan jam antar hari. Maksimum 63 tanggal per penyimpanan.</p>
<div class="two"><x-button variant="outline" name="intent" value="preview">Cek Benturan</x-button><x-button name="intent" value="save">Simpan Jadwal</x-button></div></form></x-card>
@endsection
