@extends('layouts.app')
@section('title', 'Instansi')
@section('heading', $instansi->nama)
@section('content')
<div class="card" style="max-width:760px">
 <h2>Data instansi</h2>
 <form method="POST" action="{{ route('instansi.update', $instansi) }}">
  @csrf @method('PUT')
  <div class="fm" style="margin-bottom:12px">
   <div><label for="kode">Kode</label><input id="kode" type="text" name="kode" value="{{ old('kode', $instansi->kode) }}" size="12"></div>
   <div style="flex:1"><label for="nama">Nama</label><input id="nama" type="text" name="nama" value="{{ old('nama', $instansi->nama) }}" style="width:100%"></div>
   <div><label for="jenis">Jenis</label><select id="jenis" name="jenis"><option value="pusat" @selected(old('jenis', $instansi->jenis) === 'pusat')>Pusat</option><option value="daerah" @selected(old('jenis', $instansi->jenis) === 'daerah')>Daerah</option></select></div>
  </div>
  <div style="margin-bottom:12px"><label class="lbl" for="alamat">Alamat</label><input id="alamat" type="text" name="alamat" value="{{ old('alamat', $instansi->alamat) }}" style="width:100%"></div>
  <h3>Kontak Walidata</h3>
  <div class="fm" style="margin-bottom:12px">
   <div><label for="kw_nama">Nama</label><input id="kw_nama" type="text" name="kontak_walidata_nama" value="{{ old('kontak_walidata_nama', $instansi->kontak_walidata_nama) }}"></div>
   <div><label for="kw_email">Email</label><input id="kw_email" type="text" name="kontak_walidata_email" value="{{ old('kontak_walidata_email', $instansi->kontak_walidata_email) }}"></div>
   <div><label for="kw_tel">Telepon</label><input id="kw_tel" type="text" name="kontak_walidata_telepon" value="{{ old('kontak_walidata_telepon', $instansi->kontak_walidata_telepon) }}"></div>
  </div>
  <div class="acts"><button class="btn p" type="submit">Simpan</button><a class="btn o" href="{{ route('instansi.index') }}">Kembali</a></div>
 </form>
</div>
<div class="card" style="max-width:760px">
 <h2>Unit kerja</h2>
 <div class="tw"><table><tbody>
  @forelse ($instansi->unitKerjas as $u)
   <tr><td>{{ $u->nama }}</td><td class="r">
    <form method="POST" action="{{ route('instansi.unit.destroy', [$instansi, $u]) }}">@csrf @method('DELETE')<button class="btn d s" type="submit">Hapus</button></form></td></tr>
  @empty
   <tr><td class="muted">Belum ada unit kerja.</td></tr>
  @endforelse
 </tbody></table></div>
 <form method="POST" action="{{ route('instansi.unit.store', $instansi) }}" class="fm" style="margin-top:10px">@csrf
  <div><label for="unit">Tambah unit kerja</label><input id="unit" type="text" name="nama" size="34"></div>
  <button class="btn" type="submit">Tambah</button>
 </form>
</div>
<div class="card" style="max-width:760px">
 <h2>Hapus instansi</h2>
 <p class="muted">Hanya bisa dihapus bila belum memiliki pengguna, asesmen, atau bukti dukung.</p>
 <form method="POST" action="{{ route('instansi.destroy', $instansi) }}" onsubmit="return confirm('Hapus instansi ini?')">@csrf @method('DELETE')<button class="btn d" type="submit">Hapus instansi</button></form>
</div>
@endsection
