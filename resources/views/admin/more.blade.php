@extends('layouts.app')
@section('title','Lainnya')
@section('content')
<h1 class="page-title">Lainnya</h1>
@foreach([
['Persetujuan Pengajuan','file-text','admin.requests'],['Laporan Presensi','clipboard','admin.report'],['Jenis Shift','clock','admin.shifts'],['Pengaturan Outlet','settings','admin.settings'],['Pengumuman','megaphone','admin.announcements'],['Riwayat Aktivitas','history','admin.activity'],['Notifikasi','bell','notifications'],['Profil Admin','user','profile']
] as [$label,$icon,$route])
<a class="card menu-row" href="{{route($route)}}"><span class="stat-icon peach-badge"><x-icon :name="$icon"/></span><strong>{{$label}}</strong><x-icon name="chevron-right"/></a>
@endforeach
<form method="post" action="{{route('logout')}}" data-confirm="Keluar dari akun admin?">@csrf<x-button><x-icon name="log-out"/> Logout</x-button></form>
@endsection
