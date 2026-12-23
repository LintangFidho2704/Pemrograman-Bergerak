@extends('layouts.app')
@section('title','Pengajuan')
@section('content')
<h1 class="page-title">Pengajuan</h1>
<x-card>
<h3>Buat Pengajuan</h3>
<form method="post" action="{{route('crew.requests.store')}}" enctype="multipart/form-data" class="form-stack">@csrf
<label>Jenis pengajuan<select name="type" data-request-type required>@foreach(\App\Models\LeaveRequest::TYPES as $value=>$label)<option value="{{$value}}" @selected(old('type')===$value)>{{$label}}</option>@endforeach</select></label>
<label>Tanggal<input type="date" name="date" value="{{old('date',now()->toDateString())}}" required></label>
<label>Alasan<textarea name="reason" rows="3" required maxlength="1000">{{old('reason')}}</textarea></label>
<div data-correction-fields hidden class="two"><label>Usulan masuk<input type="time" name="proposed_in" value="{{old('proposed_in')}}"></label><label>Usulan pulang<input type="time" name="proposed_out" value="{{old('proposed_out')}}"></label></div>
<label>Lampiran (opsional)<input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf"><small>Maks. 5 MB · JPG, PNG, PDF</small></label>
<x-button>Kirim Pengajuan</x-button>
</form>
</x-card>
<h2 class="section-title">Riwayat Pengajuan</h2>
@forelse($requests as $item)
<x-card><div class="between"><strong>{{\App\Models\LeaveRequest::TYPES[$item->type]}}</strong><span class="badge {{$item->status==='approved'?'green':($item->status==='pending'?'orange':'neutral')}}">{{\App\Models\LeaveRequest::STATUSES[$item->status]}}</span></div><p class="small muted">{{$item->date}}</p><p>{{$item->reason}}</p>
@if($item->type==='koreksi')<p class="small">{{$item->proposed_in}} – {{$item->proposed_out}}</p>@endif
@if($item->attachment)<a class="link" href="{{route('attachment',$item->id)}}">Lihat lampiran</a>@endif
@if($item->decision_reason)<p class="small">Catatan admin: {{$item->decision_reason}}</p>@endif
@if($item->status==='pending')<form method="post" action="{{route('crew.requests.cancel',$item->id)}}" data-confirm="Batalkan pengajuan ini?">@csrf <x-button variant="outline">Batalkan</x-button></form>@endif
</x-card>
@empty<x-card>Belum ada pengajuan.</x-card>@endforelse
@endsection
