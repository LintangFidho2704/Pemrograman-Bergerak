@extends('layouts.app')
@section('title','Jadwal Karyawan')
@section('content')
<div class="between"><h1 class="page-title">Jadwal</h1><a class="btn peach mini" href="{{route('admin.schedules.form')}}"><x-icon name="plus" :size="16"/> Buat Jadwal</a></div>
<div class="filter-row"><a class="icon-button" href="{{route('admin.schedules',['month'=>\Carbon\Carbon::parse($month.'-01')->subMonth()->format('Y-m'),'user_id'=>request('user_id')])}}"><x-icon name="chevron-left"/></a><strong>{{\Carbon\Carbon::parse($month.'-01')->locale('id')->translatedFormat('F Y')}}</strong><a class="icon-button" href="{{route('admin.schedules',['month'=>\Carbon\Carbon::parse($month.'-01')->addMonth()->format('Y-m'),'user_id'=>request('user_id')])}}"><x-icon name="chevron-right"/></a></div>
<form method="get" class="filter-stack"><div class="two"><input type="month" name="month" value="{{$month}}"><select name="user_id" aria-label="Karyawan"><option value="">Semua karyawan</option>@foreach($employees as $u)<option value="{{$u->id}}" @selected(request('user_id')==$u->id)>{{$u->name}}</option>@endforeach</select></div><x-button variant="outline">Filter</x-button></form>
<a class="menu-row card" href="{{route('admin.shifts')}}"><x-icon name="clock"/> Kelola Jenis Shift <x-icon name="chevron-right"/></a>
@php($base=\Carbon\Carbon::parse($month.'-01'))
<x-card class="calendar-card"><h3>Kalender Jadwal</h3><div class="calendar-grid">
@foreach(['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $day)<span class="weekday">{{$day}}</span>@endforeach
@for($i=0;$i<$base->dayOfWeek;$i++)<span></span>@endfor
@for($i=1;$i<=$base->daysInMonth;$i++) @php($date=$base->copy()->day($i)->toDateString())
<a class="day {{now()->toDateString()===$date?'selected':''}}" href="#date-{{$date}}">{{$i}}@if($n=$schedules->where('date',$date)->count())<i class="schedule-dot">{{$n}}</i>@endif</a>
@endfor
</div></x-card>
@forelse($schedules->groupBy('date') as $date=>$items)
<h3 class="section-title" id="date-{{$date}}">{{\Carbon\Carbon::parse($date)->locale('id')->translatedFormat('l, d M Y')}}</h3>
@foreach($items as $s)<x-card><div class="between"><strong>{{$s->user->name}}</strong><span class="badge {{$s->published?'green':'orange'}}">{{$s->published?'Terbit':'Draft'}}</span></div><p class="small"><span class="dot" style="background:{{$s->shift->color}}"></span> {{$s->shift->label()}} · {{$s->shift->hours()}}</p>@if(!$s->attendance)<a class="btn outline mini" href="{{route('admin.schedules.form',$s->id)}}">Ubah / Terbitkan</a>@else<p class="small muted">Terkunci · sudah ada presensi</p>@endif</x-card>@endforeach
@empty<x-card>Belum ada jadwal.</x-card>@endforelse
@endsection
