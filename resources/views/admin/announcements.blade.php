@extends('layouts.app')
@section('title','Pengumuman')
@section('back',route('admin.more'))
@section('content')
<x-card><h3>Kirim Pengumuman</h3><form class="form-stack" method="post" action="{{route('admin.announce')}}">@csrf
<label>Penerima<select name="user_id"><option value="all">Semua karyawan aktif</option>@foreach($employees->where('status','active') as $u)<option value="{{$u->id}}">{{$u->name}}</option>@endforeach</select></label>
<label>Judul<input name="title" required maxlength="120"></label><label>Pesan<textarea name="message" required maxlength="1000" rows="4"></textarea></label><x-button>Kirim Pengumuman</x-button></form></x-card>
@endsection
