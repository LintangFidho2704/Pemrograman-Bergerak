@extends('layouts.app')
@section('content')
@php
$shift=$todaySchedule?->shift;
$canCheck=$shift&&!$shift->is_off&&!$approved&&!($todaySchedule?->attendance);
@endphp
<section class="welcome">
<div class="between align-end"><div><div class="eyebrow">WELCOME BACK</div><h1>{{auth()->user()->name}}</h1></div><a class="btn peach mini" href="{{route('crew.recap')}}"><x-icon name="clipboard" :size="16"/> Rekap Log <x-icon name="arrow-right" :size="15"/></a></div>
<p class="shift-line"><x-icon name="clock" :size="15"/> {{$shift?$shift->label().' • '.$shift->hours():'Tidak ada shift kerja hari ini'}}</p>
</section>
@if($active)
<x-card class="timer-card" data-timer data-in="{{$active->check_in->timestamp}}" data-server="{{now()->timestamp}}" data-target="{{$active->targetSeconds()}}">
<div class="between"><span class="timer-label"><i class="green-dot"></i> DURASI KERJA BERJALAN</span><span class="badge green">Sedang Bekerja</span></div>
<div class="timer-value"><strong data-elapsed>00:00:00</strong><span>/ <span data-target-display>08:00:00</span></span></div>
<div class="progress"><div data-progress></div></div>
<div class="timer-in"><x-icon name="log-in" :size="14"/> Masuk: {{$active->check_in->format('H:i')}} WIB · {{$active->date}}</div>
</x-card>
@endif
<form method="post" action="{{$active?route('crew.checkout'):route('crew.checkin')}}" id="attendance-form" data-attendance data-simulation="{{$outlet->simulation?'1':'0'}}" data-outlet-lat="{{$outlet->latitude}}" data-outlet-lon="{{$outlet->longitude}}" data-radius="{{$outlet->radius}}" data-max-accuracy="{{$outlet->max_accuracy}}">
@csrf
<input type="hidden" name="simulation_distance" id="distance-input" value="25">
<input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy">
<x-button variant="peach" :disabled="!$active&&!$canCheck">{{$active?'Check Out':($todaySchedule?->attendance?'Presensi Selesai':'Check In')}} <x-icon :name="$active?'log-out':'log-in'"/></x-button>
<p class="help" data-location-error hidden></p>
</form>
<section class="shift-card">
@if($active)
<h3><x-icon name="clock"/> Shift {{$active->shift_name}}</h3><p>{{$active->shift_start?substr($active->shift_start,0,5):'—'}} - {{substr($active->shift_end,0,5)}} WIB · {{$active->statusLabel()}}</p>
@elseif($approved)
<h3><x-icon name="calendar-x"/> Pengajuan disetujui</h3><p>{{ucfirst($approved->type)}} · Anda tidak perlu melakukan presensi hari ini.</p>
@elseif(!$shift||$shift->is_off)
<h3><x-icon name="calendar-x"/> Tidak Ada Shift</h3><p>Shift Anda pada tanggal {{now()->locale('id')->translatedFormat('d M Y')}} OFF atau kosong. Jika terjadi kesalahan, mohon hubungi manager Anda.</p>
@elseif($todaySchedule->attendance)
<h3><x-icon name="check-circle"/> Presensi Selesai</h3><p>Durasi: {{$todaySchedule->attendance->durationLabel()}} · {{$todaySchedule->attendance->statusLabel()}}</p>
@else
<h3><x-icon name="calendar"/> {{$shift->label()}}</h3><p>{{$shift->hours()}}. Pastikan lokasi Anda berada dalam radius outlet sebelum check-in.</p>
@endif
</section>
<x-card class="location-card">
<div class="between"><h3>{{$outlet->name}}</h3><x-icon name="chevron-up"/></div>
<p class="muted small" data-distance-text>{{$outlet->simulation?'Anda berada 25 m dari lokasi kerja':'Lokasi GPS belum diperiksa'}}</p>
<p class="small coordinates">Lokasi Saya: <span data-coordinates>{{$outlet->simulation?'(simulasi; outlet '.$outlet->latitude.', '.$outlet->longitude.')':'—'}}</span></p>
<div class="map" data-map>
<div class="map-world" data-map-world>
<div class="map-block block-a"></div><div class="map-block block-b"></div><div class="map-block block-c"></div>
<div class="road road-1"><span>Jl. Joranan</span></div><div class="road road-2"><span>Jl. Margo Bawero Barat</span></div><div class="road road-3"></div><div class="road road-4"><span>Jl. Sudirman</span></div>
<div class="map-marker"><x-icon name="map-pin" :size="31"/><span>Outlet</span></div><span class="user-dot" data-user-dot></span>
</div>
<span class="map-label">Ilustrasi peta</span><div class="zoom"><button type="button" data-zoom="1" aria-label="Perbesar">+</button><button type="button" data-zoom="-1" aria-label="Perkecil">−</button></div>
</div>
<div class="between map-details"><span class="badge {{$outlet->simulation?'orange':'green'}}">{{$outlet->simulation?'Mode simulasi':'Mode GPS'}}</span><span class="small muted">Radius {{$outlet->radius}} m</span></div>
@if($outlet->simulation)
<label for="simulation">Simulasi jarak</label><select id="simulation" data-simulation-select data-radius="{{$outlet->radius}}"><option value="25">25 meter · dekat outlet</option><option value="1200">1.200 meter · jauh dari outlet</option></select>
@else
<button type="button" class="btn outline" data-gps>Periksa lokasi GPS</button>
@endif
</x-card>
<x-calendar :month="$month" :dates="$dates" :selected="$selected" :selectedShift="$selectedShift"/>
@endsection
