@extends('layouts.app')
@section('title', 'Kelola Domain')
@section('heading', 'Kelola Domain')
@section('content')

{{-- Filter Kerangka dan Paket --}}
<div class="card" style="margin-bottom:16px">
 <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
  <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
   <span class="muted" style="font-weight:600;font-size:.85rem">Pilih Kerangka:</span>
   @foreach ($kerangkas as $k)
    <a href="{{ route('domain.index', ['kerangka_id' => $k->id]) }}" 
       class="chip {{ $kerangka->id === $k->id ? '' : 'w' }}"
       style="{{ $kerangka->id === $k->id ? 'background:var(--pri);color:#fff;' : '' }}">
     {{ $k->kode }}
    </a>
   @endforeach
  </div>

  @if ($pakets->isNotEmpty())
   <form method="GET" action="{{ route('domain.index') }}" class="fm" style="gap:8px">
    <input type="hidden" name="kerangka_id" value="{{ $kerangka->id }}">
    <label for="paket_id" style="margin:0;align-self:center">Paket Tahun:</label>
    <select id="paket_id" name="paket_id" onchange="this.form.submit()" style="padding:4px 8px">
     @foreach ($pakets as $p)
      <option value="{{ $p->id }}" @selected($paket && $paket->id === $p->id)>
       {{ $p->nama }} (Tahun {{ $p->tahun }}) - {{ ucfirst($p->status) }}
      </option>
     @endforeach
    </select>
   </form>
  @endif
 </div>
</div>

{{-- Header Ringkasan & Navigasi Cepat --}}
<div class="grid" style="grid-template-columns:repeat(3, 1fr);margin-bottom:16px">
 <div class="card k">
  <small>Total Domain ({{ $kerangka->kode }})</small>
  <div class="v">{{ $domains->count() }}</div>
  <span class="muted">{{ $paket ? 'Paket Tahun ' . $paket->tahun : 'Semua Domain' }}</span>
 </div>

 <div class="card k">
  <small>Total Bobot Domain</small>
  <div class="v" style="{{ abs($totalBobot - 100) > 0.01 ? 'color:var(--bad)' : 'color:var(--soft-t)' }}">
   {{ number_format($totalBobot, 2, ',', '.') }}%
  </div>
  @if (abs($totalBobot - 100) < 0.01)
   <span class="chip" style="background:#e6f4f1;color:#0f6b66">✓ Seimbang (100%)</span>
  @else
   <span class="chip b">Perlu disesuaikan agar pas 100%</span>
  @endif
 </div>

 <div class="card" style="display:flex;flex-direction:column;justify-content:center;gap:8px">
  <small class="muted" style="font-weight:600">Aksi Terkait</small>
  <div class="acts" style="margin:0">
   <a href="{{ route('instrumen.paket.index', $kerangka) }}" class="btn o s">📦 Kelola Paket Instrumen</a>
   @if ($paket)
    <a href="{{ route('instrumen.paket.import', [$kerangka, $paket]) }}" class="btn p s">📥 Import Excel</a>
   @endif
   <a href="{{ route('instrumen.template', $kerangka) }}" class="btn o s">📄 Unduh Format Excel</a>
  </div>
 </div>
</div>

{{-- Info Paket Aktif --}}
@if ($paket)
 <div class="flash ok" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
  <div>
   <b>Paket Aktif:</b> {{ $paket->nama }} (Tahun {{ $paket->tahun }})
   · Sumber: <span class="chip">{{ ucfirst($paket->sumber) }}</span>
   · Status: <span class="chip {{ $paket->status === 'aktif' ? '' : 'w' }}">{{ ucfirst($paket->status) }}</span>
   @if ($paket->hash)
    <span class="muted" style="font-size:.75rem;margin-left:8px">(Hash: {{ substr($paket->hash, 0, 12) }}...)</span>
   @endif
  </div>
  <div>
   <a href="{{ route('instrumen.paket.edit', [$kerangka, $paket]) }}" class="btn o s">Lihat Semua Indikator Paket Ini</a>
  </div>
 </div>
@endif

{{-- Daftar Domain --}}
<div class="card">
 <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
  <h2 style="margin:0">Daftar Domain ({{ $kerangka->kode }}{{ $paket ? ' - Tahun ' . $paket->tahun : '' }})</h2>
  <span class="muted" style="font-size:.8rem">Kode domain tidak boleh duplikat</span>
 </div>

 @if ($domains->isEmpty())
  <div class="flash err" style="margin:0">
   Belum ada domain pada paket/kerangka ini. Tambahkan domain baru melalui formulir di bawah atau <a href="{{ $paket ? route('instrumen.paket.import', [$kerangka, $paket]) : '#' }}" style="font-weight:700">import dari Excel</a>.
  </div>
 @else
  <div class="tw">
   <table>
    <thead>
     <tr>
      <th style="width:60px">Kode</th>
      <th>Nama Domain</th>
      <th style="width:120px">Bobot (%)</th>
      <th style="width:100px;text-align:center">Aspek</th>
      <th style="width:100px;text-align:center">Indikator</th>
      <th style="width:90px;text-align:center">Urutan</th>
      <th style="width:200px;text-align:right">Aksi</th>
     </tr>
    </thead>
    <tbody>
     @foreach ($domains as $d)
      @php
       $totalIndikator = $d->aspeks->sum('indikators_count');
       $isTerkunci = $terkunciMap[$d->id] ?? false;
      @endphp
      <tr>
       <td><b style="font-size:1.05rem;color:var(--pri)">{{ $d->kode }}</b></td>
       <td>
        <b>{{ $d->nama }}</b>
        @if ($isTerkunci)
         <span class="chip w" title="Sudah memiliki jawaban asesmen">Terkunci</span>
        @endif
       </td>
       <td>
        <div style="font-weight:700">{{ \App\Support\Tampil::bobot($d->bobot) }}%</div>
        <div class="bar" style="width:80px;margin-top:4px"><i style="width:{{ min(100, (float) $d->bobot) }}%"></i></div>
       </td>
       <td style="text-align:center"><span class="chip">{{ $d->aspeks_count }} aspek</span></td>
       <td style="text-align:center"><span class="chip">{{ $totalIndikator }} indikator</span></td>
       <td style="text-align:center">{{ $d->urutan }}</td>
       <td style="text-align:right">
        <div style="display:flex;gap:6px;justify-content:flex-end">
         {{-- Tombol Toggle Edit --}}
         <button class="btn o s" type="button" onclick="document.getElementById('edit-d-{{ $d->id }}').toggleAttribute('hidden')">
          Ubah
         </button>

         {{-- Tombol Hapus --}}
         @if (! $isTerkunci)
          <form method="POST" action="{{ route('domain.destroy', $d) }}" onsubmit="return confirm('Hapus domain {{ $d->kode }} beserta seluruh aspek dan indikatornya?')">
           @csrf @method('DELETE')
           <button class="btn d s" type="submit">Hapus</button>
          </form>
         @else
          <button class="btn s" style="opacity:.5;cursor:not-allowed" disabled title="Tidak bisa dihapus karena sudah ada jawaban asesmen">Hapus</button>
         @endif
        </div>
       </td>
      </tr>

      {{-- Baris Form Edit Tersembunyi --}}
      <tr id="edit-d-{{ $d->id }}" hidden style="background:#f9fbfb">
       <td colspan="7" style="padding:14px">
        <form method="POST" action="{{ route('domain.update', $d) }}" class="fm">
         @csrf @method('PATCH')
         <div style="width:80px">
          <label for="ek_{{ $d->id }}">Kode *</label>
          <input id="ek_{{ $d->id }}" type="text" name="kode" value="{{ old('kode', $d->kode) }}" required maxlength="10" style="width:100%;text-transform:uppercase">
         </div>
         <div style="flex:2">
          <label for="en_{{ $d->id }}">Nama Domain *</label>
          <input id="en_{{ $d->id }}" type="text" name="nama" value="{{ old('nama', $d->nama) }}" required style="width:100%">
         </div>
         <div style="width:110px">
          <label for="eb_{{ $d->id }}">Bobot (%) *</label>
          <input id="eb_{{ $d->id }}" type="number" step="0.01" min="0" max="100" name="bobot" value="{{ $d->bobot }}" required style="width:100%">
         </div>
         <div style="width:80px">
          <label for="eu_{{ $d->id }}">Urutan</label>
          <input id="eu_{{ $d->id }}" type="number" min="1" name="urutan" value="{{ $d->urutan }}" required style="width:100%">
         </div>
         <button class="btn p s" type="submit">Simpan Perubahan</button>
         <button class="btn o s" type="button" onclick="document.getElementById('edit-d-{{ $d->id }}').hidden=true">Batal</button>
        </form>
       </td>
      </tr>
     @endforeach
    </tbody>
   </table>
  </div>
 @endif
</div>

{{-- Formulir Tambah Domain Baru --}}
<div class="card">
 <h2>Tambah Domain Baru</h2>
 <p class="muted" style="margin-top:0">
  Pastikan <b>Kode Domain</b> unik dan tidak duplikat dengan domain lain pada paket ini.
 </p>

 <form method="POST" action="{{ route('domain.store') }}" class="fm">
  @csrf
  <input type="hidden" name="kerangka_id" value="{{ $kerangka->id }}">
  @if ($paket)
   <input type="hidden" name="paket_instrumen_id" value="{{ $paket->id }}">
  @endif

  <div style="width:100px">
   <label for="kode">Kode *</label>
   <input id="kode" type="text" name="kode" value="{{ old('kode') }}" placeholder="Cth: A" required maxlength="10" style="width:100%;text-transform:uppercase">
  </div>

  <div style="flex:2">
   <label for="nama">Nama Domain *</label>
   <input id="nama" type="text" name="nama" value="{{ old('nama') }}" placeholder="Nama domain evaluasi" required style="width:100%">
  </div>

  <div style="width:120px">
   <label for="bobot">Bobot (%) *</label>
   <input id="bobot" type="number" step="0.01" min="0" max="100" name="bobot" value="{{ old('bobot', 20) }}" required style="width:100%">
  </div>

  <div style="width:90px">
   <label for="urutan">Urutan</label>
   <input id="urutan" type="number" min="1" name="urutan" value="{{ old('urutan', $domains->count() + 1) }}" style="width:100%">
  </div>

  <button class="btn p" type="submit" style="margin-bottom:1px">Tambah Domain</button>
 </form>
</div>

@endsection
