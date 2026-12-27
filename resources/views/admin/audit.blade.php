@extends('layouts.app')
@section('title', 'Audit Trail')
@section('heading', 'Audit trail')
@section('content')
<div class="card">
 <table>
  <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Subjek</th><th>IP</th></tr></thead>
  <tbody>
  @forelse ($logs as $l)
   <tr>
    <td>{{ $l->created_at?->format('d M Y H:i:s') }}</td>
    <td>{{ $l->user?->name ?? '—' }}</td>
    <td>{{ $l->aksi }}@if ($l->data)<span class="bk">{{ json_encode($l->data, JSON_UNESCAPED_UNICODE) }}</span>@endif</td>
    <td>{{ $l->subjek_tipe ? $l->subjek_tipe.' #'.$l->subjek_id : '—' }}</td>
    <td>{{ $l->ip_address }}</td>
   </tr>
  @empty
   <tr><td colspan="5" class="muted">Belum ada aktivitas.</td></tr>
  @endforelse
  </tbody>
 </table>
 <p>
  @if ($logs->previousPageUrl())<a href="{{ $logs->previousPageUrl() }}">&larr; Lebih baru</a>@endif
  @if ($logs->hasMorePages())<a href="{{ $logs->nextPageUrl() }}" style="margin-left:14px">Lebih lama &rarr;</a>@endif
 </p>
</div>
@endsection
