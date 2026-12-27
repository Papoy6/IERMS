@extends('layouts.app')
@section('title', 'Pengguna')
@section('heading', 'Pengguna dan peran')
@section('content')
<div class="card">
 <div class="fm" style="justify-content:space-between;margin-bottom:10px">
  <p class="muted" style="margin:0">Peran menentukan halaman yang bisa dibuka. Peran selain Super Admin dan Admin Pusat terikat pada satu instansi.</p>
  <a class="btn p" href="{{ route('pengguna.create') }}">Tambah pengguna</a>
 </div>
 <div class="tw"><table>
  <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Instansi</th><th>Terakhir masuk</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @foreach ($users as $u)
   <tr>
    <td><b>{{ $u->name }}</b></td>
    <td>{{ $u->email }}</td>
    <td>{{ $u->role->nama }}</td>
    <td>{{ $u->instansi?->nama ?? '–' }}</td>
    <td>{{ $u->last_login_at?->format('d M Y H:i') ?? 'belum pernah' }}</td>
    <td><span class="chip {{ $u->is_active ? '' : 'b' }}">{{ $u->is_active ? 'aktif' : 'nonaktif' }}</span></td>
    <td>
     <div class="acts" style="margin:0">
      <a class="btn o s" href="{{ route('pengguna.edit', $u) }}">Ubah</a>
      <form method="POST" action="{{ route('pengguna.aktif', $u) }}">@csrf @method('PATCH')
       <button class="btn o s" type="submit" @disabled($u->is(auth()->user()))>{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
      <form method="POST" action="{{ route('pengguna.reset', $u) }}" onsubmit="return confirm('Buat kata sandi sementara baru untuk {{ $u->name }}?')">@csrf
       <button class="btn o s" type="submit">Reset sandi</button></form>
     </div>
    </td>
   </tr>
  @endforeach
  </tbody></table></div>
</div>
@endsection
