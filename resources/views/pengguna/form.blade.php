@extends('layouts.app')
@section('title', 'Pengguna')
@section('heading', $user->exists ? 'Ubah pengguna' : 'Tambah pengguna')
@section('content')
<div class="card" style="max-width:640px">
 <form method="POST" action="{{ $user->exists ? route('pengguna.update', $user) : route('pengguna.store') }}">
  @csrf
  @if ($user->exists) @method('PUT') @endif
  <div style="margin-bottom:12px"><label class="lbl" for="name">Nama</label><input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" style="width:100%" required></div>
  <div style="margin-bottom:12px"><label class="lbl" for="email">Email</label><input id="email" type="text" name="email" value="{{ old('email', $user->email) }}" style="width:100%" required></div>
  <div class="fm" style="margin-bottom:12px">
   <div><label for="role_id">Peran</label>
    <select id="role_id" name="role_id">@foreach ($roles as $r)<option value="{{ $r->id }}" @selected((int) old('role_id', $user->role_id) === (int) $r->id)>{{ $r->nama }}</option>@endforeach</select></div>
   <div><label for="instansi_id">Instansi (kosong untuk Super Admin dan Admin Pusat)</label>
    <select id="instansi_id" name="instansi_id"><option value="">–</option>@foreach ($instansis as $i)<option value="{{ $i->id }}" @selected((int) old('instansi_id', $user->instansi_id) === (int) $i->id)>{{ $i->nama }}</option>@endforeach</select></div>
  </div>
  <div class="fm" style="margin-bottom:12px">
   <div><label for="password">Kata sandi {{ $user->exists ? '(kosongkan bila tidak diganti)' : '' }}</label><input id="password" type="password" name="password" autocomplete="new-password"></div>
   <div><label for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"></div>
  </div>
  <label class="opt"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))><span>Akun aktif</span></label>
  <div class="acts"><button class="btn p" type="submit">Simpan</button><a class="btn o" href="{{ route('pengguna.index') }}">Batal</a></div>
 </form>
</div>
@endsection
