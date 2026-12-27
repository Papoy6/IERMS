@extends('layouts.app')
@section('title', 'Notifikasi')
@section('heading', 'Notifikasi')
@section('content')
<div class="card">
 <div class="fm" style="justify-content:space-between;margin-bottom:10px">
  <span class="muted">Pemberitahuan pengajuan, verifikasi, tindakan, tenggat, dan pengumuman.</span>
  <form method="POST" action="{{ route('notifikasi.semua') }}">@csrf<button class="btn o s" type="submit">Tandai semua dibaca</button></form>
 </div>
 <div class="tw"><table><tbody>
  @forelse ($notifikasis as $n)
   <tr>
    <td style="width:12px">@if (! $n->dibaca_at)<span class="chip" title="Belum dibaca">baru</span>@endif</td>
    <td>
     <div @if (! $n->dibaca_at) style="font-weight:700" @endif>{{ $n->judul }}</div>
     <div class="muted">{{ $n->pesan }}</div>
     <span class="bk">{{ $n->created_at->format('d M Y H:i') }}</span>
    </td>
    <td class="r">
     <form method="POST" action="{{ route('notifikasi.baca', $n) }}">@csrf<button class="btn o s" type="submit">{{ $n->url ? 'Buka' : 'Tandai dibaca' }}</button></form>
    </td>
   </tr>
  @empty
   <tr><td class="muted">Belum ada notifikasi.</td></tr>
  @endforelse
 </tbody></table></div>
 <p>
  @if ($notifikasis->previousPageUrl())<a href="{{ $notifikasis->previousPageUrl() }}">&larr; Lebih baru</a>@endif
  @if ($notifikasis->hasMorePages())<a href="{{ $notifikasis->nextPageUrl() }}" style="margin-left:14px">Lebih lama &rarr;</a>@endif
 </p>
</div>
@endsection
