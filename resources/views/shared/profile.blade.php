@extends('layouts.app')
@section('title','Profil')
@section('content')
<h1 class="page-title">Profil</h1>
<x-card class="profile-card"><div class="avatar"><x-icon name="user" :size="36"/></div><h2>{{auth()->user()->name}}</h2><span class="badge peach-badge">{{auth()->user()->role==='admin'?'Admin':'Crew'}}</span><dl class="details"><dt>ID</dt><dd>{{auth()->user()->login_id}}</dd><dt>Jabatan</dt><dd>{{auth()->user()->position}}</dd><dt>Outlet</dt><dd>{{$outlet->name}}</dd></dl></x-card>
<x-card><h3>Ganti Password</h3><form method="post" action="{{route('password.update')}}" class="form-stack">@csrf
<label>Password lama<input type="password" name="current_password" required autocomplete="current-password"></label><label>Password baru<input type="password" name="password" required minlength="3" autocomplete="new-password"></label><label>Konfirmasi password<input type="password" name="password_confirmation" required minlength="3" autocomplete="new-password"></label><x-button>Simpan Password</x-button></form></x-card>
<a class="menu-row card" href="{{route('notifications')}}"><x-icon name="bell"/> Notifikasi pribadi <x-icon name="chevron-right"/></a>
<button hidden data-install class="btn outline install-button"><x-icon name="download"/> Instal aplikasi</button>
<form method="post" action="{{route('logout')}}" data-confirm="Keluar dari akun?">@csrf<x-button variant="primary"><x-icon name="log-out"/> Logout</x-button></form>
@endsection
