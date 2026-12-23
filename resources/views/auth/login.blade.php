@extends('layouts.app')
@section('title','Login')
@section('main-class','login-screen')
@section('content')
<div class="login-inner">
<x-logo/>
<h1>Welcome Back</h1><p class="login-subtitle">Presensi barista &amp; staf outlet harian</p>
<form method="post" action="{{route('login.submit')}}" class="login-form">
@csrf
<label for="login_id">ID KARYAWAN / ADMIN</label>
<div class="input-icon"><x-icon name="id-card"/><input id="login_id" name="login_id" placeholder="ID Karyawan / Admin" value="{{old('login_id')}}" autocomplete="username" required></div>
<div class="between"><label for="password">PASSWORD</label><button type="button" class="link" data-forgot>Lupa PIN?</button></div>
<div class="input-icon"><x-icon name="lock"/><input type="password" id="password" name="password" placeholder="Password" autocomplete="current-password" required><button type="button" class="icon-button" data-password aria-label="Tampilkan password"><x-icon name="eye"/></button></div>
<p class="help" data-forgot-message hidden>Silakan hubungi admin atau manager outlet untuk reset password.</p>
<x-button>Masuk ke Presensi <x-icon name="arrow-right"/></x-button>
</form>
<button class="link install-button" hidden data-install>Instal Coffee Attendance</button>
</div>
@endsection
