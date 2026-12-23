@extends('layouts.app')
@section('title','Karyawan')
@section('content')
<div class="between"><h1 class="page-title">Karyawan</h1><a href="{{route('admin.employees.form')}}" class="btn peach mini"><x-icon name="plus" :size="16"/> Tambah</a></div>
<form method="get" class="filter-stack"><div class="input-icon"><x-icon name="search"/><input name="q" placeholder="Cari nama atau ID" value="{{request('q')}}"></div><div class="two"><input name="position" placeholder="Jabatan" value="{{request('position')}}"><select name="status" aria-label="Status"><option value="">Semua status</option>@foreach(['active'=>'Aktif','inactive'=>'Nonaktif','archived'=>'Arsip'] as $s=>$l)<option value="{{$s}}" @selected(request('status')===$s)>{{$l}}</option>@endforeach</select></div><x-button variant="outline">Cari / Filter</x-button></form>
@forelse($employees as $employee)
<x-card><div class="between"><div class="person-row"><div class="avatar small-avatar"><x-icon name="user" :size="23"/></div><div><strong>{{$employee->name}}</strong><p class="muted small">{{$employee->login_id}} · {{$employee->position}}</p></div></div><span class="badge {{$employee->status==='active'?'green':'neutral'}}">{{['active'=>'Aktif','inactive'=>'Nonaktif','archived'=>'Arsip'][$employee->status]}}</span></div>
<div class="two"><a href="{{route('admin.employees.form',$employee->id)}}" class="btn outline mini"><x-icon name="edit" :size="15"/> Ubah</a><a href="{{route('admin.schedules',['user_id'=>$employee->id])}}" class="btn peach mini">Jadwal</a></div></x-card>
@empty<x-card>Tidak ada karyawan.</x-card>@endforelse
@endsection
