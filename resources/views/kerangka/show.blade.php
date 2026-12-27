@extends('layouts.app')
@section('title', $kerangka->kode)
@section('heading', $kerangka->kode.' · '.$kerangka->nama)
@section('content')
@php $f = fn ($x) => rtrim(rtrim(number_format((float) $x, 2, ',', '.'), '0'), ','); @endphp
@if (auth()->user()->punyaPeran('super_admin', 'admin_pusat'))
 <div class="card"><a class="btn p s" href="{{ route('instrumen.edit', $kerangka) }}">Ubah instrumen</a> <span class="muted">Kelola domain, aspek, indikator, kriteria, dan bobot.</span></div>
@endif
<div class="card">
 <h2>Predikat nilai</h2>
 @foreach ($kerangka->predikats as $p)
  <span class="chip">{{ $p->label }}: {{ $p->batas_bawah === null ? 'di bawah batas terendah' : ($p->inklusif ? '≥ ' : '> ').$f($p->batas_bawah) }}</span>
 @endforeach
</div>
@foreach ($kerangka->domains as $d)
 <div class="card">
  <h2>{{ $d->kode }}. {{ $d->nama }} <span class="chip">{{ $f($d->bobot) }}%</span></h2>
  @foreach ($d->aspeks as $a)
   <h3>{{ $a->kode }}. {{ $a->nama }} <span class="muted">({{ $f($a->bobot) }}%)</span></h3>
   @foreach ($a->indikators as $i)
    <details>
     <summary><b>{{ $i->kode }}</b> {{ $i->nama }} <span class="muted">· bobot {{ $f($i->bobot) }}% · {{ $i->kriterias->count() }} {{ $kerangka->jenis_nilai === 'level' ? 'tingkat' : 'kriteria' }}</span></summary>
     <div class="bd">
      @if ($kerangka->jenis_nilai === 'level')
       <ol>@foreach ($i->kriterias as $k)<li>{{ $k->teks }}</li>@endforeach</ol>
      @else
       <ol>
        @foreach ($i->kriterias as $k)
         <li>{{ $k->teks }}
          @if ($k->berlaku_untuk !== 'semua')<span class="chip w">{{ ucfirst($k->berlaku_untuk) }}</span>@endif
          @if ($k->bukti_dukung)<span class="bk">Bukti dukung: {{ $k->bukti_dukung }}</span>@endif
         </li>
        @endforeach
       </ol>
      @endif
     </div>
    </details>
   @endforeach
  @endforeach
 </div>
@endforeach
@endsection
