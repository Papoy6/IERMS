@extends('layouts.app')
@section('title', 'Profil Instansi')
@section('heading', $instansi->nama)
@section('content')
<div class="card">
 <div class="fm" style="align-items:flex-start;gap:30px">
  <div><div class="lbl">Jenis</div>{{ ucfirst($instansi->jenis) }}</div>
  <div><div class="lbl">Alamat</div>{{ $instansi->alamat ?: '–' }}</div>
  <div><div class="lbl">Kontak Walidata</div>
   {{ $instansi->kontak_walidata_nama ?: '–' }}
   @if ($instansi->kontak_walidata_email)<span class="bk">{{ $instansi->kontak_walidata_email }}</span>@endif
   @if ($instansi->kontak_walidata_telepon)<span class="bk">{{ $instansi->kontak_walidata_telepon }}</span>@endif</div>
  <div><div class="lbl">Unit kerja</div>{{ $instansi->unitKerjas->pluck('nama')->implode(', ') ?: '–' }}</div>
 </div>
</div>

<div class="grid">
 @forelse ($ringkasan as $r)
  @php $persen = $r['total'] > 0 ? round($r['disetujui'] / $r['total'] * 100) : 0; @endphp
  <div class="card k">
   <small>{{ $r['kerangka']->kode }} · {{ $r['asesmen']->periode->nama }}</small>
   <div class="v">{{ \App\Support\Tampil::indeks($r['asesmen']->nilai_indeks, $r['kerangka']->jenis_nilai) }}</div>
   <div class="muted">{{ $r['asesmen']->predikat ?? 'Belum ada nilai' }}</div>
   <div class="bar" style="margin:8px 0"><i style="width:{{ $persen }}%"></i></div>
   <div class="muted">{{ $r['disetujui'] }} dari {{ $r['total'] }} terverifikasi<br>{{ $r['gap'] }} gap · {{ $r['tindakan'] }} tindakan terbuka</div>
  </div>
 @empty
  <div class="card muted" style="grid-column:1/-1">Instansi ini belum memiliki asesmen.</div>
 @endforelse
</div>
@endsection
