@extends('layouts.app')
@section('title', 'Profil Instansi')
@section('heading', 'Profil instansi 360°')
@section('content')
<div class="card">
 <div class="tw"><table>
  <thead><tr><th>Instansi</th><th>Jenis</th><th></th></tr></thead>
  <tbody>
  @foreach ($instansis as $i)
   <tr><td><b>{{ $i->nama }}</b></td><td>{{ ucfirst($i->jenis) }}</td><td><a class="btn s" href="{{ route('profilinstansi.show', $i) }}">Buka profil</a></td></tr>
  @endforeach
  </tbody></table></div>
</div>
@endsection
