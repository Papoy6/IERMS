@extends('layouts.app')
@section('title', 'Asesmen')
@section('heading', 'Asesmen')
@section('content')
@include('partials.pilih-instansi')
<div class="card">
 <p class="muted" style="margin-top:0">Asesmen dibuka per periode evaluasi. Hanya periode berstatus <b>buka</b> yang bisa diisi.</p>
 <div class="tw"><table>
  <thead><tr><th>Kerangka</th><th>Periode</th><th>Jadwal</th><th>Status periode</th><th>Asesmen</th><th></th></tr></thead>
  <tbody>
  @forelse ($periodes as $p)
   @php $a = $asesmens[$p->id] ?? null; @endphp
   <tr>
    <td><b>{{ $p->kerangka->kode }}</b></td>
    <td>{{ $p->nama }}</td>
    <td>{{ $p->tanggal_mulai->format('d M Y') }} sampai {{ $p->tanggal_selesai->format('d M Y') }}</td>
    <td><span class="chip {{ $p->status === 'buka' ? '' : 'w' }}">{{ $p->status }}</span></td>
    <td>@if ($a)<span class="chip">{{ $a->status }}</span>@else<span class="muted">belum dibuka</span>@endif</td>
    <td>
     @if ($a)
      <a class="btn s" href="{{ route('asesmen.show', $a) }}">Buka</a>
     @elseif ($bisaIsi && $p->status === 'buka' && $instansiId)
      <form method="POST" action="{{ route('asesmen.store') }}">@csrf
       <input type="hidden" name="periode_id" value="{{ $p->id }}">
       <input type="hidden" name="instansi_id" value="{{ $instansiId }}">
       <button class="btn p s" type="submit">Mulai asesmen</button>
      </form>
     @endif
    </td>
   </tr>
  @empty
   <tr><td colspan="6" class="muted">Belum ada periode. Super Admin dapat membuatnya di menu Periode Evaluasi.</td></tr>
  @endforelse
  </tbody></table></div>
</div>
@endsection
