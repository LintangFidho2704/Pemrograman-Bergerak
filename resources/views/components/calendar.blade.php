@props(['month','dates','selected','selectedShift'])
@php
$cursor=$month->copy()->startOfMonth()->startOfWeek(\Carbon\Carbon::SUNDAY);
$last=$month->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SATURDAY);
$route=request()->routeIs('crew.schedule')?'crew.schedule':'crew.home';
@endphp
<x-card class="calendar-card">
<div class="between"><h3>Shift Saya</h3><x-icon name="chevron-up"/></div>
<div class="small brown bold">{{$selectedShift?->label()??'Tidak Ada Shift'}}</div>
<div class="calendar-heading">
<a class="icon-button" aria-label="Bulan sebelumnya" href="{{route($route,['month'=>$month->copy()->subMonth()->format('Y-m')])}}"><x-icon name="chevron-left"/></a>
<strong>{{$month->locale('id')->translatedFormat('F Y')}}</strong>
<a class="icon-button" aria-label="Bulan berikutnya" href="{{route($route,['month'=>$month->copy()->addMonth()->format('Y-m')])}}"><x-icon name="chevron-right"/></a>
</div>
<div class="calendar-grid">
@foreach(['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $day)<div class="weekday">{{$day}}</div>@endforeach
@while($cursor->lte($last))
@php($date=$cursor->toDateString())
<a class="day {{$cursor->month!==$month->month?'muted-day':''}} {{$selected===$date?'selected':''}}" href="{{route($route,['month'=>$cursor->format('Y-m'),'selected'=>$date])}}" aria-label="{{$date}} {{isset($dates[$date])?$dates[$date]->shift->label():''}}">
<span>{{$cursor->day}}</span>@if(isset($dates[$date]))<i class="schedule-dot" style="background:{{$dates[$date]->shift->color}}">{{$dates[$date]->shift->is_off?'O':'1'}}</i>@endif
</a>
@php($cursor->addDay())
@endwhile
</div>
<div class="calendar-info"><strong>{{\Carbon\Carbon::parse($selected)->locale('id')->translatedFormat('d F Y')}}</strong><br>{{$selectedShift?($selectedShift->label().' · '.$selectedShift->hours()):'Anda tidak memiliki shift kerja pada tanggal ini'}}</div>
</x-card>
