@extends('layouts.app')
@section('title', 'Forum')
@section('heading', $topik->judul)
@section('content')
<div class="card">
 <div class="fm" style="justify-content:space-between">
  <div><span class="chip {{ $topik->kategori === 'pengumuman' ? 'w' : '' }}">{{ $topik->kategori }}</span>
   <span class="chip {{ $topik->status === 'selesai' ? '' : 'w' }}">{{ $topik->status }}</span>
   <span class="muted">oleh {{ $topik->user->name }} · {{ $topik->created_at->format('d M Y H:i') }}</span></div>
  @if (auth()->user()->adalahAdmin() || (int) auth()->id() === (int) $topik->user_id)
   <form method="POST" action="{{ route('forum.tutup', $topik) }}">@csrf @method('PATCH')<button class="btn o s" type="submit">{{ $topik->status === 'selesai' ? 'Buka kembali' : 'Tandai selesai' }}</button></form>
  @endif
 </div>
 <p style="white-space:pre-line">{{ $topik->isi }}</p>
</div>

@foreach ($topik->balasans as $b)
 <div class="card" style="margin-left:24px">
  <b>{{ $b->user->name }}</b> <span class="muted">· {{ $b->user->role->nama }} · {{ $b->created_at->format('d M Y H:i') }}</span>
  <p style="white-space:pre-line;margin-bottom:0">{{ $b->isi }}</p>
 </div>
@endforeach

@if ($topik->status === 'terbuka')
 <div class="card">
  <form method="POST" action="{{ route('forum.balas', $topik) }}">
   @csrf
   <label class="lbl" for="isi">Balasan</label><textarea id="isi" name="isi" required>{{ old('isi') }}</textarea>
   <div class="acts"><button class="btn p" type="submit">Kirim balasan</button></div>
  </form>
 </div>
@else
 <div class="card muted">Topik ini sudah ditutup.</div>
@endif
<p><a href="{{ route('forum.index') }}">&larr; Kembali ke forum</a></p>
@endsection
