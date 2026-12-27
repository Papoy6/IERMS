@extends('layouts.app')
@section('title', 'Asesmen')
@section('heading', $kerangka->kode.' '.$asesmen->periode->tahun.' · '.$asesmen->instansi->nama)
@section('content')
<div class="card">
 <div class="fm" style="justify-content:space-between">
  <div>
   Status asesmen: <span class="chip">{{ $asesmen->status }}</span>
   · Periode: <span class="chip {{ $asesmen->periode->status === 'buka' ? '' : 'w' }}">{{ $asesmen->periode->status }}</span>
   · Jenis instansi: <b>{{ ucfirst($asesmen->instansi->jenis) }}</b>
   @if ($asesmen->nilai_indeks !== null)
    · Indeks terverifikasi: <b>{{ \App\Support\Tampil::indeks($asesmen->nilai_indeks, $kerangka->jenis_nilai) }}</b> ({{ $asesmen->predikat }})
   @endif
  </div>
  @if ($bisaIsi)
   <form method="POST" action="{{ route('asesmen.ajukan', $asesmen) }}">@csrf
    <button class="btn p" type="submit">Ajukan semua draft ke Walidata</button>
   </form>
  @endif
 </div>
 @unless ($bisaIsi)<p class="muted" style="margin-bottom:0">Anda hanya dapat melihat asesmen ini (peran atau periode tidak mengizinkan pengisian).</p>@endunless
 <p class="muted" style="margin-bottom:0">Buka sebuah indikator, isi penilaiannya, lalu tekan Simpan. Bukti dukung dicatat di menu <a href="{{ route('evidence.index', ['instansi' => $asesmen->instansi_id]) }}">Evidence</a>.</p>
</div>

@foreach ($kerangka->domains as $d)
 <div class="card">
  <h2>{{ $d->kode }}. {{ $d->nama }} <span class="chip">{{ \App\Support\Tampil::bobot($d->bobot) }}%</span></h2>
  @foreach ($d->aspeks as $a)
   <h3>{{ $a->kode }}. {{ $a->nama }}</h3>
   @foreach ($a->indikators as $i)
    @php
     $j = $jawabans[$i->id] ?? null;
     $kunci = ! $bisaIsi || ($j && in_array($j->status, ['diajukan', 'disetujui'], true));
     $berlaku = $i->kriterias->filter(fn ($k) => $k->berlaku_untuk === 'semua' || $k->berlaku_untuk === $asesmen->instansi->jenis);
     $terisi = $kerangka->jenis_nilai === 'level'
        ? ($j && $j->nilai_mandiri ? 'tingkat '.$j->nilai_mandiri : 'belum diisi')
        : ($j ? number_format((float) $j->persen_mandiri, 1, ',', '.').'% terpenuhi' : 'belum diisi');
    @endphp
    <details>
     <summary><b>{{ $i->kode }}</b> {{ $i->nama }}
      <span class="muted">· {{ $terisi }} · bukti tertaut: {{ $jumlahBukti[$i->id] ?? 0 }}</span>
      @if ($j)<span class="chip {{ $j->status === 'perbaikan' ? 'w' : '' }}">{{ $j->status }}</span>@endif
     </summary>
     <div class="bd">
      @if ($j && $j->status === 'perbaikan' && $j->catatan)
       <div class="flash err">Catatan Walidata: {{ $j->catatan }}</div>
      @endif
      <form method="POST" action="{{ route('asesmen.simpan', [$asesmen, $i]) }}">
       @csrf
       @if ($kerangka->jenis_nilai === 'level')
        @foreach ($i->kriterias as $k)
         <label class="opt"><input type="radio" name="nilai" value="{{ $k->level }}" @checked($j && (int) $j->nilai_mandiri === (int) $k->level) @disabled($kunci)>
          <span>{{ $k->level }}. {{ $k->teks }}</span></label>
        @endforeach
       @else
        @foreach ($berlaku as $k)
         @php $dicentang = $j && $j->kriterias->where('kriteria_id', $k->id)->where('terpenuhi_mandiri', true)->isNotEmpty(); @endphp
         <label class="opt"><input type="checkbox" name="kriteria[]" value="{{ $k->id }}" @checked($dicentang) @disabled($kunci)>
          <span>{{ $k->teks }}
           @if ($k->berlaku_untuk !== 'semua')<span class="chip w">{{ ucfirst($k->berlaku_untuk) }}</span>@endif
           @if ($k->bukti_dukung)<span class="bk">Bukti dukung: {{ $k->bukti_dukung }}</span>@endif
          </span></label>
        @endforeach
       @endif
       <div style="margin-top:8px"><label class="lbl" for="pj{{ $i->id }}">Penjelasan (opsional)</label>
        <textarea id="pj{{ $i->id }}" name="penjelasan" @disabled($kunci)>{{ $j->penjelasan ?? '' }}</textarea></div>
       @unless ($kunci)<div class="acts"><button class="btn p s" type="submit">Simpan draft</button></div>@endunless
      </form>
      @if ($bisaIsi && $j && $j->status === 'diajukan')
       <form method="POST" action="{{ route('asesmen.tarik', [$asesmen, $i]) }}" style="margin-top:6px">@csrf<button class="btn o s" type="submit">Tarik kembali untuk diubah</button></form>
      @endif
     </div>
    </details>
   @endforeach
  @endforeach
 </div>
@endforeach
@endsection
