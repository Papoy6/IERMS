@extends('layouts.app')
@section('title', $artikel->judul)
@section('heading', $artikel->judul)
@section('content')
<div class="card">
 <div class="fm" style="justify-content:space-between;margin-bottom:8px">
  <span class="chip">{{ $kategori[$artikel->kategori] ?? $artikel->kategori }}</span>
  @if (auth()->user()->punyaPeran('super_admin', 'admin_pusat'))
   <div class="acts" style="margin:0">
    <a class="btn o s" href="{{ route('artikel.edit', $artikel) }}">Ubah</a>
    <form method="POST" action="{{ route('artikel.destroy', $artikel) }}" onsubmit="return confirm('Hapus artikel ini?')">@csrf @method('DELETE')<button class="btn d s" type="submit">Hapus</button></form>
   </div>
  @endif
 </div>
 @if ($artikel->ringkasan)<p class="muted">{{ $artikel->ringkasan }}</p>@endif
 <div style="white-space:pre-line">{{ $artikel->isi }}</div>
 @if ($artikel->tautan)<p><a href="{{ $artikel->tautan }}" target="_blank" rel="noopener">Buka tautan terkait</a></p>@endif
</div>
<p><a href="{{ route('artikel.index') }}">&larr; Kembali ke pusat pengetahuan</a></p>
@endsection
