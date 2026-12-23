@extends('layouts.app')
@section('title','Jadwal Saya')
@section('content')
<h1 class="page-title">Jadwal Saya</h1><p class="muted">Jadwal shift terbit dari admin outlet.</p>
<x-calendar :month="$month" :dates="$dates" :selected="$selected" :selectedShift="$selectedShift"/>
<div class="section-title">Jadwal bulan ini</div>
@forelse($dates->sortKeys() as $date=>$schedule)
<x-card class="between"><div><strong>{{\Carbon\Carbon::parse($date)->locale('id')->translatedFormat('l, d M')}}</strong><p class="small muted">{{$schedule->shift->hours()}}</p></div><span class="badge {{$schedule->shift->is_off?'neutral':'orange'}}">{{$schedule->shift->label()}}</span></x-card>
@empty<x-card>Belum ada jadwal terbit.</x-card>@endforelse
@endsection
