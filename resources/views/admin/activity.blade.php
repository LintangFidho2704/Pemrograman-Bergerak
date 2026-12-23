@extends('layouts.app')
@section('title','Riwayat Aktivitas')
@section('back',route('admin.more'))
@section('content')
@forelse($logs as $log)
<x-card><div class="between"><strong>{{$log->action}}</strong><span class="small muted">{{$log->created_at->format('d/m H:i')}}</span></div><p>{{$log->subject}} · {{$log->user->name}}</p>@if($log->reason)<p class="small">{{$log->reason}}</p>@endif
<details><summary class="small brown">Nilai sebelum dan sesudah</summary><p class="small">Sebelum</p><pre>{{json_encode($log->before,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)}}</pre><p class="small">Sesudah</p><pre>{{json_encode($log->after,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)}}</pre></details></x-card>
@empty<x-card>Belum ada aktivitas admin.</x-card>@endforelse
@endsection
