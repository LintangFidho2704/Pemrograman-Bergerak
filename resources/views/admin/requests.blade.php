@extends('layouts.app')
@section('title','Persetujuan Pengajuan')
@section('back',route('admin.more'))
@section('content')
<form method="get" class="filter-row"><select name="status" aria-label="Status"><option value="">Semua status</option>@foreach(\App\Models\LeaveRequest::STATUSES as $s=>$label)<option value="{{$s}}" @selected(request('status')===$s)>{{$label}}</option>@endforeach</select><x-button variant="outline" class="mini">Filter</x-button></form>
@forelse($requests as $item)
<x-card><div class="between"><strong>{{$item->user->name}}</strong><span class="badge {{$item->status==='pending'?'orange':($item->status==='approved'?'green':'neutral')}}">{{\App\Models\LeaveRequest::STATUSES[$item->status]}}</span></div>
<p class="small muted">{{\App\Models\LeaveRequest::TYPES[$item->type]}} · {{$item->date}}</p><p>{{$item->reason}}</p>
@if($item->type==='koreksi')<p class="small">Usulan: {{$item->proposed_in}} – {{$item->proposed_out}}</p>@endif
@if($item->attachment)<a class="link" href="{{route('attachment',$item->id)}}">Unduh lampiran</a>@endif
@if($item->status==='pending')
<form method="post" action="{{route('admin.decide',$item->id)}}" class="form-stack" data-confirm="Simpan keputusan ini?">@csrf
<label>Catatan keputusan (wajib jika menolak)<textarea name="reason" maxlength="1000"></textarea></label><div class="two"><x-button name="status" value="approved">Setujui</x-button><x-button name="status" value="rejected" variant="outline">Tolak</x-button></div></form>
@else<p class="small muted">Catatan: {{$item->decision_reason??'—'}}</p>@endif
</x-card>
@empty<x-card>Belum ada pengajuan.</x-card>@endforelse
@endsection
