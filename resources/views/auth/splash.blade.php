@extends('layouts.app')
@section('main-class','splash-screen')
@section('content')
<div class="splash-center" data-splash-url="{{auth()->check()?route('home'):route('login')}}">
<x-logo/><h1>COFFEE ATTENDANCE</h1><p>Employee Attendance System</p>
<div class="loading-dots" aria-label="Memuat"><i></i><i></i><i></i></div>
<noscript><a href="{{auth()->check()?route('home'):route('login')}}">Lanjutkan</a></noscript>
</div>
@endsection
