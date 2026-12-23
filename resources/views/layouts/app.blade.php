<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#382216"><meta name="apple-mobile-web-app-capable" content="yes">
<title>@yield('title','Coffee Attendance') · Coffee Attendance</title>
<link rel="manifest" href="{{ asset('manifest.json') }}"><link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<script defer src="{{ asset('js/app.js') }}"></script>
</head>
<body>
<div class="app-shell {{ auth()->check() && !request()->routeIs('splash') ? 'has-nav' : '' }}">
@if(auth()->check() && !request()->routeIs('splash'))
<header class="topbar">
@if(View::hasSection('back'))
<a class="icon-button" href="@yield('back')" aria-label="Kembali"><x-icon name="chevron-left"/></a><h2>@yield('title')</h2>
@else
<div><a class="brand" href="{{route('home')}}">COFFEE ATTENDANCE</a><div class="outlet-tag"><x-icon name="store"/> <span>{{ str_replace(' (347)','',\App\Models\OutletSetting::current()->name) }}</span></div></div>
<a class="icon-button notice-button" href="{{route('notifications')}}" aria-label="Notifikasi"><x-icon name="bell"/>@if(auth()->user()->notices()->whereNull('read_at')->exists())<span class="notification-dot"></span>@endif</a>
@endif
</header>
@endif
<main class="@yield('main-class','content')">
@if(session('success'))<div class="alert success" role="status"><x-icon name="check-circle"/> {{session('success')}}</div>@endif
@if($errors->any())<div class="alert danger" role="alert"><x-icon name="alert-circle"/><div>@foreach($errors->all() as $error)<div>{{$error}}</div>@endforeach</div></div>@endif
@yield('content')
</main>
@if(auth()->check() && !request()->routeIs('splash'))<x-navigation/>@endif
</div>
<div class="offline-indicator" hidden>Anda offline. Perubahan data memerlukan koneksi.</div>
</body>
</html>
