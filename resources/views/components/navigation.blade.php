@php
$admin=auth()->user()->role==='admin';
$items=$admin?[
 ['Beranda','home','admin.home'],['Karyawan','users','admin.employees'],['Jadwal','calendar','admin.schedules'],['Presensi','clipboard','admin.monitoring'],['Lainnya','more','admin.more']
]:[
 ['Beranda','home','crew.home'],['Jadwal','calendar','crew.schedule'],['Rekap','clipboard','crew.recap'],['Pengajuan','file-text','crew.requests'],['Profil','user','profile']
];
@endphp
<nav class="bottom-nav" aria-label="Navigasi utama">
@foreach($items as [$label,$icon,$route])
<a href="{{route($route)}}" class="{{request()->routeIs($route,$route.'.*')||($admin&&$route==='admin.more'&&!request()->routeIs('admin.home','admin.employees*','admin.schedules*','admin.monitoring'))?'active':''}}"><x-icon :name="$icon" :size="23"/><span>{{$label}}</span></a>
@endforeach
</nav>
