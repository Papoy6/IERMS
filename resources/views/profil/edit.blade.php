@extends('layouts.app')
@section('title', 'Profil saya')
@section('heading', 'Profil saya')
@section('content')
<div class="card" style="max-width:560px">
 <p class="muted" style="margin-top:0">{{ $user->email }} · {{ $user->role->nama }}@if ($user->instansi) · {{ $user->instansi->nama }}@endif</p>
 <form method="POST" action="{{ route('profil.update') }}">
  @csrf @method('PUT')
  <div style="margin-bottom:12px"><label class="lbl" for="name">Nama</label><input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" style="width:100%"></div>
  <h3>Ganti kata sandi (opsional)</h3>
  <div style="margin-bottom:12px"><label class="lbl" for="current_password">Kata sandi saat ini</label><input id="current_password" type="password" name="current_password" autocomplete="current-password"></div>
  <div class="fm" style="margin-bottom:12px">
   <div><label for="password">Kata sandi baru</label><input id="password" type="password" name="password" autocomplete="new-password"></div>
   <div><label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"></div>
  </div>
  <button class="btn p" type="submit">Simpan</button>
 </form>
</div>
@endsection
