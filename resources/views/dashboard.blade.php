@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
<div class="card">Selamat datang, <b>{{ auth()->user()->name }}</b> ({{ auth()->user()->role->nama }}).</div>
<div class="grid">
 <div class="card k"><small>Kerangka</small><div class="v">{{ $kerangkas->count() }}</div></div>
 <div class="card k"><small>Instansi</small><div class="v">{{ $totalInstansi }}</div></div>
 <div class="card k"><small>Periode berstatus buka</small><div class="v">{{ $periodeBuka }}</div></div>
 <div class="card k"><small>Asesmen</small><div class="v">{{ $totalAsesmen }}</div></div>
</div>

@if ($ringkasan->isNotEmpty())
 <div class="card">
  <h2>Progres instansi Anda</h2>
  @foreach ($ringkasan as $r)
   @php $persen = $r['total'] > 0 ? round($r['disetujui'] / $r['total'] * 100) : 0; @endphp
   <div style="margin-bottom:14px">
    <div class="fm" style="justify-content:space-between">
     <div><b>{{ $r['kerangka']->kode }}</b> · {{ $r['asesmen']->periode->nama }} <span class="chip">{{ $r['asesmen']->status }}</span></div>
     <div>Indeks: <b>{{ \App\Support\Tampil::indeks($r['asesmen']->nilai_indeks, $r['kerangka']->jenis_nilai) }}</b> {{ $r['asesmen']->predikat ? '('.$r['asesmen']->predikat.')' : '' }}</div>
    </div>
    <div class="bar" style="margin:6px 0"><i style="width:{{ $persen }}%"></i></div>
    <span class="muted">{{ $r['disetujui'] }} dari {{ $r['total'] }} indikator terverifikasi</span>
   </div>
  @endforeach
  <div class="muted">Tindakan yang belum selesai: <b>{{ $tindakanTerbuka }}</b></div>
 </div>
@endif

<div class="grid">
 @foreach ($kerangkas as $k)
  <div class="card k">
   <small>{{ $k->kode }}</small>
   <div class="v">{{ $indikatorPerKerangka[$k->id] ?? 0 }}</div>
   <div class="muted" style="margin-bottom:8px">indikator terdaftar</div>
   @if ($k->aktif)<a class="chip" href="{{ route('kerangka.show', $k) }}">Lihat instrumen</a>@else<span class="chip w">Instrumen belum ada</span>@endif
  </div>
 @endforeach
</div>
<div class="card muted">Total {{ $totalKriteria }} baris kriteria tersimpan di database.</div>
@endsection
