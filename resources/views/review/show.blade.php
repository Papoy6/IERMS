@extends('layouts.app')
@section('title', 'Review')
@section('heading', 'Review '.$asesmen->periode->kerangka->kode.' · '.$asesmen->instansi->nama)
@section('content')
@php $kerangka = $asesmen->periode->kerangka; @endphp
<div class="card">
 Status: <span class="chip">{{ $asesmen->status }}</span>
 · Indeks terverifikasi: <b>{{ \App\Support\Tampil::indeks($asesmen->nilai_indeks, $kerangka->jenis_nilai) }}</b>
 @if ($asesmen->predikat)({{ $asesmen->predikat }})@endif
 <p class="muted" style="margin-bottom:0">Persetujuan butuh minimal satu bukti dukung yang tertaut ke indikator. Indeks dihitung ulang otomatis setelah tiap persetujuan.</p>
</div>

@forelse ($jawabans as $j)
 @php
  $i = $j->indikator;
  $selesai = $j->status === 'disetujui';
  $berlaku = $i->kriterias->filter(fn ($k) => $k->berlaku_untuk === 'semua' || $k->berlaku_untuk === $asesmen->instansi->jenis);
  $nilaiAwal = $j->nilai_verifikasi ?? $j->nilai_mandiri;
 @endphp
 <details @if ($j->status === 'diajukan') open @endif>
  <summary><b>{{ $i->kode }}</b> {{ $i->nama }}
   <span class="muted">· bukti tertaut: {{ $bukti[$j->indikator_id] ?? 0 }}</span>
   <span class="chip {{ $j->status === 'perbaikan' ? 'w' : '' }}">{{ $j->status }}</span>
  </summary>
  <div class="bd">
   @if ($j->penjelasan)<div class="flash ok"><b>Penjelasan Produsen Data:</b> {{ $j->penjelasan }}</div>@endif
   <form method="POST">
    @csrf
    @if ($kerangka->jenis_nilai === 'level')
     <p class="muted">Nilai mandiri: tingkat {{ $j->nilai_mandiri }}. Pilih nilai verifikasi:</p>
     @foreach ($i->kriterias as $k)
      <label class="opt"><input type="radio" name="nilai" value="{{ $k->level }}" @checked((int) $nilaiAwal === (int) $k->level) @disabled($selesai)>
       <span>{{ $k->level }}. {{ $k->teks }}</span></label>
     @endforeach
    @else
     <p class="muted">Mandiri: {{ number_format((float) $j->persen_mandiri, 1, ',', '.') }}% terpenuhi. Centang kriteria yang terverifikasi:</p>
     @foreach ($berlaku as $k)
      @php
       $baris = $j->kriterias->firstWhere('kriteria_id', $k->id);
       $dicentang = $baris ? (($baris->terpenuhi_verifikasi ?? $baris->terpenuhi_mandiri) ? true : false) : false;
      @endphp
      <label class="opt"><input type="checkbox" name="kriteria[]" value="{{ $k->id }}" @checked($dicentang) @disabled($selesai)>
       <span>{{ $k->teks }}@if ($k->bukti_dukung)<span class="bk">Bukti dukung: {{ $k->bukti_dukung }}</span>@endif</span></label>
     @endforeach
    @endif
    @unless ($selesai)
     <div style="margin-top:10px"><label class="lbl" for="catatan-{{ $j->id }}">Catatan (wajib bila dikembalikan)</label>
      <textarea id="catatan-{{ $j->id }}" name="catatan">{{ $j->catatan }}</textarea></div>
     <div class="acts">
      <button class="btn p s" type="submit" formaction="{{ route('review.setujui', [$asesmen, $j]) }}">Setujui</button>
      <button class="btn o s" type="submit" formaction="{{ route('review.kembalikan', [$asesmen, $j]) }}">Kembalikan untuk perbaikan</button>
     </div>
    @endunless
   </form>
   @if ($selesai)
    <form method="POST" action="{{ route('review.bukakembali', [$asesmen, $j]) }}" style="margin-top:8px" onsubmit="return confirm('Batalkan persetujuan indikator ini?')">@csrf
     <button class="btn o s" type="submit">Batalkan persetujuan</button></form>
   @endif
  </div>
 </details>
@empty
 <div class="card muted">Belum ada pengajuan dari Produsen Data untuk asesmen ini.</div>
@endforelse
<p><a href="{{ route('review.index', ['instansi' => $asesmen->instansi_id]) }}">&larr; Kembali ke daftar</a></p>
@endsection
