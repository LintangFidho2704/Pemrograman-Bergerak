@extends('layouts.app')
@section('title','Rekap Absensi Karyawan')
@section('back',route('crew.home'))
@section('content')
<form class="filter-row recap-filter" method="get"><label for="month" class="sr-only">Bulan</label><input id="month" type="month" name="month" value="{{$month}}"><select name="sort" aria-label="Urutan"><option value="desc">Terbaru</option><option value="asc" @selected(request('sort')==='asc')>Terlama</option></select><button class="btn mini primary">Filter</button></form>
<div class="summary-grid">
<x-card><div class="stat-label">TOTAL JAM <span class="stat-icon orange"><x-icon name="clock" :size="15"/></span></div><strong>{{number_format($total/3600,1,',','.')}} Jam</strong></x-card>
<x-card><div class="stat-label">PRESENSI <span class="stat-icon blue"><x-icon name="check-circle" :size="15"/></span></div><strong>{{$count}} Hari</strong></x-card>
<x-card><div class="stat-label">RATA-RATA <span class="stat-icon orange"><x-icon name="clock" :size="15"/></span></div><strong>{{number_format($finished->count()?$total/3600/$finished->count():0,1,',','.')}} Jam</strong><small>/ hari selesai</small></x-card>
</div>
<h2 class="section-title">Log Presensi Harian</h2>
@forelse($logs as $log)
<x-card class="log-card">
<div class="log-title"><strong>{{\Carbon\Carbon::parse($log->date)->locale('id')->translatedFormat('l, d M Y')}}</strong><span class="badge {{$log->shift_name==='Pagi'?'green':'orange'}}">• Shift {{$log->shift_name}}</span><span class="badge peach-badge">{{$log->durationLabel()}}</span></div>
<div class="log-times"><div class="time-pair"><span class="stat-icon green"><x-icon name="log-in" :size="14"/></span><div><small>MASUK</small><b>{{$log->check_in->format('H:i')}}</b></div></div><x-icon name="arrow-right" :size="15"/><div class="time-pair"><span class="stat-icon blue"><x-icon name="log-out" :size="14"/></span><div><small>PULANG</small><b>{{$log->check_out?->format('H:i')??'—'}}</b></div></div></div>
<p class="small muted">{{$log->check_out?$log->statusLabel():'Sesi belum selesai'}}</p>
</x-card>
@empty<x-card><p>Belum ada log presensi pada bulan ini.</p></x-card>@endforelse
@endsection
