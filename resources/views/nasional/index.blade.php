@extends('layouts.app')
@section('title', 'Dashboard Nasional')
@section('heading', 'Dashboard nasional')
@section('content')
<form method="GET" class="card fm" style="margin-bottom:16px">
 <div><label for="tahun">Tahun periode</label>
  <select id="tahun" name="tahun" onchange="this.form.submit()">
   @forelse ($tahunList as $t)<option value="{{ $t }}" @selected((int) $t === (int) $tahun)>{{ $t }}</option>@empty<option>{{ $tahun }}</option>@endforelse
  </select></div>
 <noscript><button class="btn" type="submit">Tampilkan</button></noscript>
 <span class="muted">Ringkasan skor terverifikasi seluruh instansi. Hanya indeks dan predikat yang ditampilkan.</span>
</form>

<div class="grid">
 @foreach ($data as $d)
  <div class="card k">
   <small>{{ $d['kerangka']->kode }} · rata-rata nasional</small>
   <div class="v">{{ \App\Support\Tampil::indeks($d['rata'], $d['kerangka']->jenis_nilai) }}</div>
   <div class="muted">{{ $d['predikat'] ?? 'Belum ada nilai' }} · {{ $d['asesmens']->count() }} instansi</div>
  </div>
 @endforeach
</div>

@foreach ($data as $d)
 @php $k = $d['kerangka']; @endphp
 <div class="card">
  <h2>{{ $k->kode }} · {{ $k->nama }}</h2>
  <div class="tw"><table>
   <thead><tr><th>#</th><th>Instansi</th><th>Jenis</th><th style="width:30%">Indeks</th><th>Predikat</th><th class="r">Terverifikasi</th><th>Status</th></tr></thead>
   <tbody>
   @forelse ($d['asesmens'] as $i => $a)
    @php $lebar = $a->nilai_indeks === null ? 0 : min(100, (float) $a->nilai_indeks / $k->skala_maks * 100); @endphp
    <tr>
     <td>{{ $i + 1 }}</td>
     <td><b>{{ $a->instansi->nama }}</b></td>
     <td>{{ ucfirst($a->instansi->jenis) }}</td>
     <td><div class="fm" style="flex-wrap:nowrap;gap:8px"><div class="bar" style="flex:1"><i style="width:{{ $lebar }}%"></i></div><b>{{ \App\Support\Tampil::indeks($a->nilai_indeks, $k->jenis_nilai) }}</b></div></td>
     <td>{{ $a->predikat ?? '–' }}</td>
     <td class="r">{{ $a->disetujui_count }} / {{ $d['total'] }}</td>
     <td><span class="chip">{{ $a->status }}</span></td>
    </tr>
   @empty
    <tr><td colspan="7" class="muted">Belum ada asesmen pada tahun {{ $tahun }}.</td></tr>
   @endforelse
   </tbody></table></div>
 </div>
@endforeach
@endsection
