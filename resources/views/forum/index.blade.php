@extends('layouts.app')
@section('title', 'Forum')
@section('heading', 'Forum dan helpdesk')
@section('content')
<div class="card">
 <div class="acts" style="margin:0 0 12px">
  <a class="btn {{ $kategori === null ? 'p' : 'o' }} s" href="{{ route('forum.index') }}">Semua</a>
  <a class="btn {{ $kategori === 'pengumuman' ? 'p' : 'o' }} s" href="{{ route('forum.index', ['kategori' => 'pengumuman']) }}">Pengumuman</a>
  <a class="btn {{ $kategori === 'tanya' ? 'p' : 'o' }} s" href="{{ route('forum.index', ['kategori' => 'tanya']) }}">Tanya jawab</a>
  <a class="btn {{ $kategori === 'bantuan' ? 'p' : 'o' }} s" href="{{ route('forum.index', ['kategori' => 'bantuan']) }}">Bantuan teknis</a>
 </div>
 <div class="tw"><table>
  <thead><tr><th>Topik</th><th>Kategori</th><th>Penulis</th><th class="r">Balasan</th><th>Status</th></tr></thead>
  <tbody>
  @forelse ($topiks as $t)
   <tr>
    <td><a href="{{ route('forum.show', $t) }}"><b>{{ $t->judul }}</b></a><span class="bk">{{ $t->created_at->format('d M Y H:i') }}</span></td>
    <td><span class="chip {{ $t->kategori === 'pengumuman' ? 'w' : '' }}">{{ $t->kategori }}</span></td>
    <td>{{ $t->user->name }}</td>
    <td class="r">{{ $t->balasans_count }}</td>
    <td><span class="chip {{ $t->status === 'selesai' ? '' : 'w' }}">{{ $t->status }}</span></td>
   </tr>
  @empty
   <tr><td colspan="5" class="muted">Belum ada topik.</td></tr>
  @endforelse
  </tbody></table></div>
 <p>
  @if ($topiks->previousPageUrl())<a href="{{ $topiks->previousPageUrl() }}">&larr; Lebih baru</a>@endif
  @if ($topiks->hasMorePages())<a href="{{ $topiks->nextPageUrl() }}" style="margin-left:14px">Lebih lama &rarr;</a>@endif
 </p>
</div>
<div class="card">
 <h2>Buat topik baru</h2>
 <form method="POST" action="{{ route('forum.store') }}">
  @csrf
  <div class="fm" style="margin-bottom:10px">
   <div style="flex:1"><label for="judul">Judul</label><input id="judul" type="text" name="judul" value="{{ old('judul') }}" style="width:100%" required></div>
   <div><label for="kategori">Kategori</label>
    <select id="kategori" name="kategori">
     <option value="tanya" @selected(old('kategori') === 'tanya')>Tanya jawab</option>
     <option value="bantuan" @selected(old('kategori') === 'bantuan')>Bantuan teknis</option>
     @if ($bisaUmumkan)<option value="pengumuman" @selected(old('kategori') === 'pengumuman')>Pengumuman</option>@endif
    </select></div>
  </div>
  <label class="lbl" for="isi">Isi</label><textarea id="isi" name="isi" required>{{ old('isi') }}</textarea>
  <div class="acts"><button class="btn p" type="submit">Kirim</button></div>
 </form>
</div>
@endsection
