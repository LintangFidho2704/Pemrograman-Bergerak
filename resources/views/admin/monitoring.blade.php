@extends('layouts.app')
@section('title',$report?'Laporan Presensi':'Monitoring Presensi')
@section('content')
<h1 class="page-title">{{$report?'Laporan Presensi':'Monitoring Presensi'}}</h1>
<x-card class="no-print">
<form method="get" class="form-stack">
<div class="two"><label>Dari<input type="date" name="from" value="{{$filters['from']}}" required></label><label>Sampai<input type="date" name="to" value="{{$filters['to']}}" required></label></div>
<label>Nama / ID<input name="q" value="{{$filters['q']??''}}" placeholder="Cari karyawan"></label>
<div class="two"><label>Karyawan<select name="user_id"><option value="">Semua</option>@foreach($employees as $u)<option value="{{$u->id}}" @selected(($filters['user_id']??null)==$u->id)>{{$u->name}}</option>@endforeach</select></label><label>Shift<select name="shift_id"><option value="">Semua</option>@foreach($shifts as $s)<option value="{{$s->id}}" @selected(($filters['shift_id']??null)==$s->id)>{{$s->name}}</option>@endforeach</select></label></div>
<label>Status<select name="status"><option value="">Semua</option>@foreach(['Tepat Waktu','Terlambat','Sedang Bekerja','Belum Lengkap','Belum Presensi','Alpa','OFF','Izin disetujui','Sakit disetujui','Cuti disetujui'] as $state)<option value="{{$state}}" @selected(($filters['status']??null)===$state)>{{$state}}</option>@endforeach</select></label>
<x-button variant="outline">Terapkan Filter</x-button></form>
</x-card>
@if($report)
<div class="two">
<x-card><small>TOTAL JAM</small><h2>{{number_format($rows->sum(fn($row)=>$row['attendance']?->duration_seconds??0)/3600,1,',','.')}} Jam</h2></x-card>
<x-card><small>KEHADIRAN</small><h2>{{$rows->whereNotNull('attendance')->count()}} Hari</h2></x-card>
</div>
<div class="two no-print"><a class="btn primary" href="{{route('admin.report',array_merge($filters,['export'=>'csv']))}}"><x-icon name="download"/> CSV</a><button class="btn peach" type="button" data-print><x-icon name="printer"/> Cetak</button></div>
@endif
<p class="small muted">{{count($rows)}} catatan · {{$filters['from']}} – {{$filters['to']}}</p>
@forelse($rows as $row)
@php($s=$row['schedule']) @php($a=$row['attendance'])
<x-card><div class="between"><strong>{{$s->user->name}}</strong><span class="badge {{$a?'green':($row['label']==='OFF'?'neutral':'orange')}}">{{$row['label']}}</span></div><p class="small muted">{{$s->date}} · Shift {{$a?->shift_name??$s->shift->name}}</p>
<div class="log-times"><div class="time-pair"><span class="stat-icon green"><x-icon name="log-in" :size="14"/></span><div><small>MASUK</small><b>{{$a?->check_in?->format('H:i')??'—'}}</b></div></div><x-icon name="arrow-right" :size="15"/><div class="time-pair"><span class="stat-icon blue"><x-icon name="log-out" :size="14"/></span><div><small>PULANG</small><b>{{$a?->check_out?->format('H:i')??'—'}}</b></div></div><span class="badge peach-badge">{{$a?->durationLabel()??'—'}}</span></div>
@if($a)<p class="small muted">{{$a->statusLabel()}} · Lokasi masuk: {{$a->location_mode==='manual'?'Koreksi manual':($a->location_mode==='simulation'?'Simulasi':'GPS').' · Valid · '.$a->distance_m.' m'}} @if($a->checkout_distance_m!==null)· Pulang {{$a->checkout_distance_m}} m @endif</p><details><summary class="small brown">Detail validasi lokasi</summary><p class="small">Masuk: {{$a->latitude??'—'}}, {{$a->longitude??'—'}} · akurasi {{$a->accuracy??'—'}} m</p><p class="small">Pulang: {{$a->checkout_latitude??'—'}}, {{$a->checkout_longitude??'—'}} · akurasi {{$a->checkout_accuracy??'—'}} m</p></details>@endif
@if(!$report && ($a||!$s->shift->is_off))
<details class="no-print"><summary class="brown">Koreksi presensi</summary><form class="form-stack" method="post" action="{{route('admin.correct',$s->id)}}" data-confirm="Simpan koreksi presensi?">@csrf
<label>Jam masuk<input type="datetime-local" name="check_in" required value="{{$a?$a->check_in->format('Y-m-d\TH:i'):$s->date.'T'.substr($s->shift->start_time??'08:00',0,5)}}"></label>
<label>Jam pulang<input type="datetime-local" name="check_out" @if(!$a||$a->check_out) required @endif value="{{$a?->check_out?->format('Y-m-d\TH:i')??''}}"></label>
<label>Alasan<textarea name="reason" required maxlength="1000"></textarea></label><x-button variant="outline">Simpan Koreksi</x-button></form></details>
@endif
</x-card>
@empty<x-card>Tidak ada data sesuai filter.</x-card>@endforelse
@endsection
