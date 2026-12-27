@extends('layouts.app')
@section('title', 'Pusat Pengetahuan')
@section('heading', 'Pusat pengetahuan')
@section('content')
<div class="card">
 <form method="GET" class="fm">
  <div style="flex:1"><label for="q">Cari pedoman, regulasi, atau materi</label><input id="q" type="text" name="q" value="{{ $q }}" style="width:100%" placeholder="mis. bukti dukung, kematangan, predikat"></div>
  <button class="btn p" type="submit">Cari</button>
  @if (auth()->user()->punyaPeran('super_admin', 'admin_pusat'))<a class="btn o" href="{{ route('artikel.create') }}">Tambah artikel</a>@endif
 </form>
</div>
@forelse ($kategori as $kode => $nama)
 @if (isset($artikels[$kode]))
  <div class="card">
   <h2>{{ $nama }}</h2>
   @foreach ($artikels[$kode] as $a)
    <div style="padding:8px 0;border-bottom:1px solid var(--line)">
     <a href="{{ route('artikel.show', $a) }}"><b>{{ $a->judul }}</b></a>
     @if ($a->ringkasan)<div class="muted">{{ $a->ringkasan }}</div>@endif
    </div>
   @endforeach
  </div>
 @endif
@empty
@endforelse
@if ($artikels->isEmpty())<div class="card muted">Tidak ada artikel yang cocok.</div>@endif
@endsection
