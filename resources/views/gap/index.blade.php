@extends('layouts.app')
@section('title', 'Gap dan Tindakan')
@section('heading', 'Gap dan Tindakan')
@section('content')
@include('partials.pilih-instansi')
<div class="card muted">Gap dihitung dari indikator yang sudah disetujui. Target: tingkat {{ config('ierms.target_level') }} untuk indikator berskala 1 sampai 5, dan seluruh kriteria terpenuhi untuk SDI.</div>

@forelse ($asesmens as $a)
 @php $k = $a->periode->kerangka; $daftarGap = $gaps[$a->id]; @endphp
 <div class="card">
  <h2>{{ $k->kode }} · {{ $a->periode->nama }}</h2>
  <div class="tw"><table>
   <thead><tr><th>Indikator</th><th>Nilai</th><th>Rekomendasi</th><th></th></tr></thead>
   <tbody>
   @forelse ($daftarGap as $g)
    @php $ada = $tindakans->where('asesmen_id', $a->id)->where('indikator_id', $g['indikator']->id)->isNotEmpty(); @endphp
    <tr>
     <td><b>{{ $g['indikator']->kode }}</b> {{ $g['indikator']->nama }}</td>
     <td>{{ $g['tampil'] }}</td>
     <td>{{ $g['rekomendasi'] }}</td>
     <td>
      @if ($bisaBuat && ! $ada)
       <form method="POST" action="{{ route('tindakan.store') }}">@csrf
        <input type="hidden" name="asesmen_id" value="{{ $a->id }}">
        <input type="hidden" name="indikator_id" value="{{ $g['indikator']->id }}">
        <button class="btn s" type="submit">Buat tindakan</button>
       </form>
      @elseif ($ada)<span class="chip">sudah ada</span>@endif
     </td>
    </tr>
   @empty
    <tr><td colspan="4" class="muted">Belum ada gap. Gap muncul dari indikator terverifikasi yang belum mencapai target.</td></tr>
   @endforelse
   </tbody></table></div>
 </div>
@empty
 <div class="card muted">Belum ada asesmen untuk instansi ini.</div>
@endforelse

<div class="card">
 <h2>Daftar tindakan</h2>
 <div class="tw"><table>
  <thead><tr><th>Tindakan</th><th>Rekomendasi</th><th>Tenggat</th><th>Status</th></tr></thead>
  <tbody>
  @forelse ($tindakans as $t)
   <tr>
    <td>{{ $t->judul }}</td>
    <td>{{ $t->rekomendasi }}</td>
    <td>{{ $t->tenggat?->format('d M Y') ?? '–' }}</td>
    <td>
     @if ($bisaUbah)
      <form method="POST" action="{{ route('tindakan.update', $t) }}" class="fm">@csrf @method('PATCH')
       <select name="status" onchange="this.form.submit()">
        @foreach (['terbuka', 'berjalan', 'selesai'] as $s)<option value="{{ $s }}" @selected($t->status === $s)>{{ $s }}</option>@endforeach
       </select>
      </form>
     @else<span class="chip">{{ $t->status }}</span>@endif
    </td>
   </tr>
  @empty
   <tr><td colspan="4" class="muted">Belum ada tindakan.</td></tr>
  @endforelse
  </tbody></table></div>
</div>
@endsection
