@extends('layouts.app')
@section('title', 'Artikel')
@section('heading', $artikel->exists ? 'Ubah artikel' : 'Tambah artikel')
@section('content')
<div class="card" style="max-width:820px">
 <form method="POST" action="{{ $artikel->exists ? route('artikel.update', $artikel) : route('artikel.store') }}">
  @csrf
  @if ($artikel->exists) @method('PUT') @endif
  <div class="fm" style="margin-bottom:10px">
   <div style="flex:1"><label for="judul">Judul</label><input id="judul" type="text" name="judul" value="{{ old('judul', $artikel->judul) }}" style="width:100%"></div>
   <div><label for="kategori">Kategori</label>
    <select id="kategori" name="kategori">@foreach ($kategori as $k => $n)<option value="{{ $k }}" @selected(old('kategori', $artikel->kategori) === $k)>{{ $n }}</option>@endforeach</select></div>
  </div>
  <div style="margin-bottom:10px"><label class="lbl" for="ringkasan">Ringkasan</label><input id="ringkasan" type="text" name="ringkasan" value="{{ old('ringkasan', $artikel->ringkasan) }}" style="width:100%"></div>
  <div style="margin-bottom:10px"><label class="lbl" for="isi">Isi</label><textarea id="isi" name="isi" style="min-height:240px;font-family:inherit">{{ old('isi', $artikel->isi) }}</textarea></div>
  <div style="margin-bottom:10px"><label class="lbl" for="tautan">Tautan terkait (opsional)</label><input id="tautan" type="text" name="tautan" value="{{ old('tautan', $artikel->tautan) }}" style="width:100%"></div>
  <div class="acts"><button class="btn p" type="submit">Simpan</button><a class="btn o" href="{{ route('artikel.index') }}">Batal</a></div>
 </form>
</div>
@endsection
