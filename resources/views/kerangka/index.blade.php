@extends('layouts.app')
@section('title', 'Kerangka')
@section('heading', 'Kerangka evaluasi')
@section('content')
<div class="card">
 <div class="tw">
  <table>
   <thead><tr><th>Kode</th><th>Nama</th><th>Jenis nilai</th><th>Domain</th><th>Indikator</th><th style="text-align:right">Aksi</th></tr></thead>
   <tbody>
   @foreach ($kerangkas as $k)
    <tr>
     <td><b style="font-size:1.05rem;color:var(--pri)">{{ $k->kode }}</b></td>
     <td>{{ $k->nama }}</td>
     <td>{{ $k->jenis_nilai === 'level' ? 'Tingkat 1 sampai 5' : 'Persentase kriteria terpenuhi' }}</td>
     <td><span class="chip">{{ $k->domains_count }} domain</span></td>
     <td><span class="chip">{{ $indikatorPerKerangka[$k->id] ?? 0 }} indikator</span></td>
     <td style="text-align:right">
      <div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap">
       @if ($k->aktif)
        <a class="btn o s" href="{{ route('kerangka.show', $k) }}">Buka</a>
       @else
        <span class="chip w">Tidak aktif</span>
       @endif
       @if (auth()->user()->punyaPeran('super_admin', 'admin_pusat'))
        <a class="btn o s" href="{{ route('domain.index', ['kerangka_id' => $k->id]) }}">Kelola Domain</a>
        <a class="btn p s" href="{{ route('instrumen.paket.index', $k) }}">Paket per Tahun</a>
        <a class="btn o s" href="{{ route('instrumen.edit', $k) }}">Struktur</a>
       @endif
      </div>
     </td>
    </tr>
   @endforeach
   </tbody>
  </table>
 </div>
</div>
@endsection
