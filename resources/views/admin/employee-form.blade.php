@extends('layouts.app')
@section('title',$employee?'Ubah Karyawan':'Tambah Karyawan')
@section('back',route('admin.employees'))
@section('content')
<x-card><form method="post" action="{{route('admin.employees.save',$employee?->id)}}" class="form-stack">@csrf
<label>ID Login<input name="login_id" value="{{old('login_id',$employee?->login_id)}}" required></label>
<label>Nama lengkap<input name="name" value="{{old('name',$employee?->name)}}" required></label>
<label>Jabatan<input name="position" value="{{old('position',$employee?->position??'Barista')}}" required></label>
<label>Status<select name="status">@foreach(['active'=>'Aktif','inactive'=>'Nonaktif','archived'=>'Arsip (riwayat dipertahankan)'] as $s=>$l)<option value="{{$s}}" @selected(old('status',$employee?->status??'active')===$s)>{{$l}}</option>@endforeach</select></label>
@if(!$employee)<label>Password<input type="password" name="password" required minlength="3"></label>@endif
<x-button>Simpan Karyawan</x-button></form></x-card>
@if($employee)<x-card><h3>Reset Password</h3><form class="form-stack" method="post" action="{{route('admin.employees.reset',$employee->id)}}" data-confirm="Reset password karyawan?">@csrf<label>Password baru<input type="password" name="password" required minlength="3"></label><x-button variant="outline">Reset Password</x-button></form></x-card>@endif
@endsection
