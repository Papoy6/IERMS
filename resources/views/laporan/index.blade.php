@extends('layouts.app')
@section('title', 'Laporan')
@section('heading', 'Laporan instansi')
@section('content')
@include('partials.pilih-instansi')
<div class="card">
 <form method="GET" class="fm" style="margin-bottom:12px">
  @if (auth()->user()->adalahAdmin())<input type="hidden" name="instansi" value="{{ $instansiId }}">@endif
  <div><label for="tahun">Tahun periode</label>
   <select id="tahun" name="tahun" onchange="this.form.submit()">
    <option value="">Semua tahun</option>
    @foreach ($tahunList as $t)<option value="{{ $t }}" @selected((int) $tahun === (int) $t)>{{ $t }}</option>@endforeach
   </select></div>
  <div class="acts" style="margin:0">
   <a class="btn o s" href="{{ route('laporan.csv', ['instansi' => $instansiId, 'tahun' => $tahun]) }}">Unduh CSV</a>
   <a class="btn o s" href="{{ route('laporan.xls', ['instansi' => $instansiId, 'tahun' => $tahun]) }}">Unduh Excel</a>
   <a class="btn p s" href="{{ route('laporan.cetak', ['instansi' => $instansiId, 'tahun' => $tahun]) }}" target="_blank" rel="noopener">Cetak atau simpan PDF</a>
  </div>
 </form>
 <div class="tw"><table>
  <thead><tr><th>Kerangka</th><th>Periode</th><th class="r">Indeks</th><th>Predikat</th><th class="r">Terverifikasi</th><th class="r">Gap</th><th>Status</th></tr></thead>
  <tbody>
  @forelse ($baris as $b)
   <tr>
    <td><b>{{ $b['kerangka'] }}</b></td><td>{{ $b['periode'] }}</td>
    <td class="r">{{ $b['indeks'] === '' ? '–' : $b['indeks'] }}</td>
    <td>{{ $b['predikat'] ?: '–' }}</td>
    <td class="r">{{ $b['disetujui'] }} / {{ $b['total'] }}</td>
    <td class="r">{{ $b['gap'] }}</td>
    <td><span class="chip">{{ $b['status'] }}</span></td>
   </tr>
  @empty
   <tr><td colspan="7" class="muted">Belum ada asesmen untuk instansi dan tahun ini.</td></tr>
  @endforelse
  </tbody></table></div>
 <p class="muted" style="margin-bottom:0">Indeks hanya dihitung dari indikator yang sudah disetujui Walidata, dan bukan nilai resmi.</p>
</div>
@endsection
