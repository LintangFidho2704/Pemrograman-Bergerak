@extends('layouts.app')
@section('title','Beranda Admin')
@section('content')
<div class="eyebrow">WELCOME BACK · ADMIN</div><h1 class="page-title">{{auth()->user()->name}}</h1><p class="shift-line"><x-icon name="calendar" :size="16"/> {{now()->locale('id')->translatedFormat('l, d F Y')}}</p>
<a href="{{route('admin.schedules.form')}}" class="btn primary"><x-icon name="plus"/> Buat Jadwal</a>
<h2 class="section-title">Ringkasan hari ini</h2>
<div class="admin-stat-grid">
@foreach([
['Karyawan aktif',$active,'users',route('admin.employees',['status'=>'active'])],
['Dijadwalkan',$scheduled,'calendar',route('admin.schedules')],
['Hadir',$present,'check-circle',route('admin.monitoring')],
['Belum presensi',$absent,'clock',route('admin.monitoring')],
['OFF',$off,'calendar-x',route('admin.monitoring',['status'=>'OFF'])],
['Pengajuan menunggu',$pending,'file-text',route('admin.requests',['status'=>'pending'])]
] as [$label,$value,$icon,$url])
<a href="{{$url}}" class="card admin-stat"><span class="stat-icon peach-badge"><x-icon :name="$icon"/></span><div class="small muted">{{$label}}</div><strong>{{$value}}</strong></a>
@endforeach
</div>
<x-card><h3>Kehadiran 7 hari terakhir</h3><div class="week-chart">@foreach($week as $day)<div class="chart-col"><span>{{$day['count']}}</span><div class="bar-track"><i style="height:{{max(0,$day['count']/max(1,max(array_column($week,'count')))*100)}}%"></i></div><small>{{$day['date']}}</small></div>@endforeach</div></x-card>
<a href="{{route('admin.requests',['status'=>'pending'])}}" class="menu-row card"><x-icon name="file-text"/> Tinjau pengajuan <x-icon name="chevron-right"/></a>
@endsection
