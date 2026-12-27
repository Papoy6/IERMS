@extends('layouts.app')
@section('title', 'Instansi')
@section('heading', 'Instansi')
@section('content')
<div class="card">
 <div class="tw"><table>
  <thead><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th class="r">Unit kerja</th><th class="r">Pengguna</th><th class="r">Asesmen</th><th></th></tr></thead>
  <tbody>
  @foreach ($instansis as $i)
   <tr>
    <td>{{ $i->kode }}</td><td><b>{{ $i->nama }}</b></td><td>{{ ucfirst($i->jenis) }}</td>
    <td class="r">{{ $i->unit_kerjas_count }}</td><td class="r">{{ $i->users_count }}</td><td class="r">{{ $i->asesmens_count }}</td>
    <td><a class="btn o s" href="{{ route('instansi.edit', $i) }}">Ubah</a></td>
   </tr>
  @endforeach
  </tbody></table></div>
</div>
<div class="card">
 <h2>Tambah instansi</h2>
 <form method="POST" action="{{ route('instansi.store') }}" class="fm">
  @csrf
  <div><label for="kode">Kode</label><input id="kode" type="text" name="kode" value="{{ old('kode') }}" size="12" required></div>
  <div><label for="nama">Nama</label><input id="nama" type="text" name="nama" value="{{ old('nama') }}" size="34" required></div>
  <div><label for="jenis">Jenis</label><select id="jenis" name="jenis"><option value="pusat" @selected(old('jenis') === 'pusat')>Pusat</option><option value="daerah" @selected(old('jenis') === 'daerah')>Daerah</option></select></div>
  <button class="btn p" type="submit">Tambah</button>
 </form>
</div>
@endsection
