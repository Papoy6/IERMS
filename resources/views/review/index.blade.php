@extends('layouts.app')
@section('title', 'Review dan Scoring')
@section('heading', 'Review dan Scoring')
@section('content')
@include('partials.pilih-instansi')
<div class="card">
 <div class="tw"><table>
  <thead><tr><th>Kerangka</th><th>Periode</th><th>Status</th><th class="r">Menunggu verifikasi</th><th class="r">Disetujui</th><th class="r">Indeks</th><th>Predikat</th><th></th></tr></thead>
  <tbody>
  @forelse ($asesmens as $a)
   <tr>
    <td><b>{{ $a->periode->kerangka->kode }}</b></td>
    <td>{{ $a->periode->nama }}</td>
    <td><span class="chip">{{ $a->status }}</span></td>
    <td class="r">{{ $a->diajukan_count }}</td>
    <td class="r">{{ $a->disetujui_count }}</td>
    <td class="r">{{ \App\Support\Tampil::indeks($a->nilai_indeks, $a->periode->kerangka->jenis_nilai) }}</td>
    <td>{{ $a->predikat ?? '–' }}</td>
    <td><a class="btn s" href="{{ route('review.show', $a) }}">Tinjau</a></td>
   </tr>
  @empty
   <tr><td colspan="8" class="muted">Belum ada asesmen untuk instansi ini.</td></tr>
  @endforelse
  </tbody></table></div>
</div>
@endsection
