@extends('layouts.app')
@section('title','Notifikasi')
@section('back',route('home'))
@section('content')
<div class="between"><h1 class="page-title">Notifikasi</h1><form method="post" action="{{route('notifications.read')}}">@csrf<x-button variant="outline" class="mini">Tandai dibaca</x-button></form></div>
@forelse($notices as $notice)
<x-card><div class="between"><strong>{{$notice->title}}</strong>@if(!$notice->read_at)<span class="badge orange">Baru</span>@endif</div><p>{{$notice->message}}</p><small class="muted">{{$notice->created_at->format('d/m/Y H:i')}}</small></x-card>
@empty<x-card>Belum ada notifikasi.</x-card>@endforelse
@endsection
