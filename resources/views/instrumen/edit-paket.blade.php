@extends('layouts.app')
@section('title', 'Kelola Hierarki Instrumen - ' . $paket->nama)
@section('heading', 'Kelola Hierarki Instrumen - ' . $paket->nama)
@section('content')

@php
 $level = $kerangka->jenis_nilai === 'level';
 $totalDomainBobot = (float) $paket->domains->sum('bobot');
 $totalAspek = $paket->domains->sum(fn ($d) => $d->aspeks->count());
 $totalIndikator = $paket->domains->sum(fn ($d) => $d->aspeks->sum(fn ($a) => $a->indikators->count()));
 $totalKriteria = $paket->domains->sum(fn ($d) => $d->aspeks->sum(fn ($a) => $a->indikators->sum(fn ($i) => $i->kriterias->count())));
 $statusSyarat = $statusSyarat ?? \App\Services\Instrumen::cekSyaratBobot($paket);
@endphp

{{-- Header Info Paket --}}
<div class="card" style="margin-bottom:16px">
 <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
  <div>
   <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
    <h2 style="margin:0">{{ $paket->nama }} (Tahun {{ $paket->tahun }})</h2>
    <span class="chip {{ $paket->status === 'aktif' ? '' : 'w' }}">{{ ucfirst($paket->status) }}</span>
   </div>
   <span class="muted">
    Kerangka: <b>{{ $kerangka->nama }} ({{ $kerangka->kode }})</b> · 
    Jenis Penilaian: <b>{{ $level ? 'Skala Tingkat (1–5)' : 'Persentase Kriteria (0–100%)' }}</b>
   </span>
   @if ($paket->hash)
    <div class="bk" style="margin-top:6px;font-size:.75rem">
     <b>SHA-256 Hash:</b> <code>{{ $paket->hash }}</code>
    </div>
   @endif
  </div>
  <div class="acts" style="margin:0">
   <a href="{{ route('instrumen.paket.import', [$kerangka, $paket]) }}" class="btn p s">📥 Import Excel</a>
   <a href="{{ route('domain.index', ['kerangka_id' => $kerangka->id, 'paket_id' => $paket->id]) }}" class="btn o s">📁 Kelola Domain</a>
   <a href="{{ route('instrumen.paket.index', $kerangka) }}" class="btn o s">Daftar Paket</a>
  </div>
 </div>
</div>

{{-- STATUS KELAYAKAN BOBOT INSTRUMEN --}}
<div id="status-kelayakan-card" class="card" style="margin-bottom:16px;border-left:5px solid {{ $statusSyarat['memenuhi_syarat'] ? '#0f6b66' : 'var(--bad)' }}">
 <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px">
  <div style="flex:1">
   <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
    <h3 style="margin:0">Status Kelayakan Bobot:</h3>
    @if ($statusSyarat['memenuhi_syarat'])
     <span class="chip" style="background:#e6f4f1;color:#0f6b66;font-weight:700">✓ Memenuhi Syarat</span>
    @else
     <span class="chip b" style="font-weight:700">⚠️ Tidak Memenuhi Syarat</span>
    @endif
   </div>

   @if ($statusSyarat['memenuhi_syarat'])
    <p style="margin:0;font-size:.9rem;color:#0f6b66">
     Semua kriteria memiliki bobot yang valid (> 0), bobot indikator dihitung dari bobot kriteria, dan total alokasi bobot domain telah mencapai 100%.
    </p>
   @else
    <p style="margin:0;font-size:.9rem;color:var(--bad)">
     <b>Perhatian:</b> Syarat bobot belum terpenuhi! Jika ada kriteria yang tidak memiliki bobot, instrumen tidak memenuhi syarat kelayakan.
    </p>
    <ul style="margin:6px 0 0;padding-left:20px;font-size:.85rem;color:var(--bad)">
     @foreach ($statusSyarat['alasan'] as $a)
      <li>{{ $a }}</li>
     @endforeach
    </ul>
   @endif
   <small class="muted" style="display:block;margin-top:6px">
    <b>Aturan Rumus:</b> 100% dibagi beberapa domain → bobot domain dibagi ke beberapa aspek → bobot aspek dibagi ke beberapa indikator → bobot indikator dihitung dari akumulasi kriteria.
   </small>
  </div>

  <div style="display:flex;gap:8px;flex-wrap:wrap">
   <button type="button" class="btn p s" onclick="simpanSemuaPerubahan(this, 'batch-feedback-top')" style="background:var(--pri)">
    💾 Simpan Semua Perubahan
   </button>
   <form method="POST" action="{{ route('instrumen.paket.rumus-bobot', [$kerangka, $paket]) }}" onsubmit="return confirm('Terapkan rumus bobot otomatis?\n\n100% akan dibagi rata ke domain, aspek, indikator, dan seluruh kriteria secara adil sehingga seluruh kriteria memiliki bobot.')">
    @csrf
    <button class="btn p s" type="submit" style="background:#0f6b66">
     ⚡ Terapkan Rumus Bobot Otomatis
    </button>
   </form>
  </div>
 </div>
 <div id="batch-feedback-top" class="inline-feedback" role="alert" aria-live="polite" hidden style="margin-top:10px;padding:10px 14px;border-radius:8px;font-size:.85rem"></div>
</div>

{{-- Status Asesmen & Toggle --}}
<div class="flash {{ $terkunci ? 'err' : 'ok' }}" style="margin-bottom:16px">
 <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
  <div>
   @if ($terkunci)
    <b>Perhatian:</b> Sebagian indikator dalam paket ini sudah memiliki jawaban asesmen. Indikator dan domain yang sudah terisi jawaban tidak dapat dihapus.
   @else
    <b>Status Bebas:</b> Belum ada jawaban asesmen untuk paket ini. Anda dapat mengedit, menambah, atau menghapus hierarki domain, aspek, indikator, kriteria, dan bobot secara bebas.
   @endif
  </div>
  <div>
   <button type="button" class="btn o s" onclick="toggleAllDetails(true)">Buka Semua</button>
   <button type="button" class="btn o s" onclick="toggleAllDetails(false)">Tutup Semua</button>
  </div>
 </div>
</div>

{{-- Ringkasan Hierarki Data --}}
<div class="grid" style="grid-template-columns:repeat(5, 1fr);gap:12px;margin-bottom:16px">
 <div class="card k">
  <small>Total Domain</small>
  <div class="v">{{ $paket->domains->count() }}</div>
  <span class="muted">100% dibagi domain</span>
 </div>
 <div class="card k">
  <small>Total Aspek</small>
  <div class="v">{{ $totalAspek }}</div>
  <span class="muted">Dibagi dari domain</span>
 </div>
 <div class="card k">
  <small>Total Indikator</small>
  <div class="v">{{ $totalIndikator }}</div>
  <span class="muted">Dibagi dari aspek</span>
 </div>
 <div class="card k">
  <small>Total Kriteria</small>
  <div class="v">{{ $totalKriteria }}</div>
  <span class="muted">{{ $statusSyarat['kriteria_tanpa_bobot'] > 0 ? $statusSyarat['kriteria_tanpa_bobot'].' kriteria belum berbobot' : 'Semua berbobot' }}</span>
 </div>
 <div class="card k">
  <small>Total Bobot Domain</small>
  <div class="v" style="{{ abs($totalDomainBobot - 100) > 0.01 ? 'color:var(--bad)' : 'color:var(--soft-t)' }}">
   {{ number_format($totalDomainBobot, 2, ',', '.') }}%
  </div>
  @if (abs($totalDomainBobot - 100) < 0.01)
   <span class="chip" style="background:#e6f4f1;color:#0f6b66">✓ Pas 100%</span>
  @else
   <span class="chip b">Harus 100%</span>
  @endif
 </div>
</div>

{{-- Pintasan Navigasi Domain --}}
@if ($paket->domains->isNotEmpty())
 <div class="card" style="margin-bottom:16px;padding:10px 16px">
  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
   <span class="muted" style="font-weight:600;font-size:.8rem">Lompat ke Domain:</span>
   @foreach ($paket->domains as $d)
    <a href="#domain-{{ $d->id }}" class="chip" style="text-decoration:none">
     <b>{{ $d->kode }}</b> ({{ \App\Support\Tampil::bobot($d->bobot) }}%)
    </a>
   @endforeach
  </div>
 </div>
@endif

{{-- ================= HIERARKI DATA ================= --}}
@forelse ($paket->domains as $d)
 <div class="card" id="domain-{{ $d->id }}" style="margin-bottom:20px;border-top:3px solid var(--pri)">
  {{-- Header Domain --}}
  <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid var(--line)">
   <div>
    <span class="chip" style="background:var(--pri);color:#fff;font-weight:700;font-size:.9rem">Domain {{ $d->kode }}</span>
    <b style="font-size:1.15rem;margin-left:6px">{{ $d->nama }}</b>
    <div class="muted" style="font-size:.8rem;margin-top:4px">
     Bobot Domain: <b>{{ \App\Support\Tampil::bobot($d->bobot) }}%</b> ·
     Membawahi <b>{{ $d->aspeks->count() }} aspek</b> dan <b>{{ $d->aspeks->sum(fn ($a) => $a->indikators->count()) }} indikator</b>
    </div>
   </div>
   <div style="display:flex;gap:6px">
    <button type="button" class="btn o s" onclick="document.getElementById('form-domain-{{ $d->id }}').toggleAttribute('hidden')">
     ✏️ Ubah Domain
    </button>
    <form method="POST" action="{{ route('instrumen.domain.destroy', $d) }}" onsubmit="return confirm('Hapus Domain {{ $d->kode }} beserta seluruh aspek, indikator, dan kriteria di dalamnya?')">
     @csrf @method('DELETE')
     <button class="btn d s" type="submit">Hapus Domain</button>
    </form>
   </div>
  </div>

  {{-- Form Edit Domain --}}
  <div id="form-domain-{{ $d->id }}" hidden style="background:#f8fafa;padding:12px;border-radius:8px;margin-bottom:14px;border:1px dashed var(--line)">
   <h4 style="margin:0 0 8px">Ubah Domain {{ $d->kode }}</h4>
   <form method="POST" action="{{ route('instrumen.domain.update', $d) }}" class="fm ajax-instrumen-form" data-entity="domain" data-id="{{ $d->id }}">
    @csrf @method('PATCH')
    <div style="width:90px">
     <label for="dk{{ $d->id }}">Kode</label>
     <input id="dk{{ $d->id }}" type="text" name="kode" value="{{ $d->kode }}" maxlength="10" style="width:100%;text-transform:uppercase">
    </div>
    <div style="flex:3">
     <label for="dn{{ $d->id }}">Nama Domain</label>
     <input id="dn{{ $d->id }}" type="text" name="nama" value="{{ $d->nama }}" required style="width:100%">
    </div>
    <div style="width:120px">
     <label for="db{{ $d->id }}">Bobot (%)</label>
     <input id="db{{ $d->id }}" type="number" step="0.0001" min="0" max="100" name="bobot" value="{{ $d->bobot }}" required style="width:100%">
    </div>
    <button class="btn p s" type="submit">Simpan Domain</button>
    <button class="btn o s" type="button" onclick="document.getElementById('form-domain-{{ $d->id }}').hidden=true">Batal</button>
   </form>
   <div class="inline-feedback" role="alert" aria-live="polite" hidden style="margin-top:8px;padding:8px 12px;border-radius:6px;font-size:.85rem"></div>
  </div>

  {{-- DAFTAR ASPEK DALAM DOMAIN --}}
  @forelse ($d->aspeks as $a)
   <div style="margin:14px 0 0;padding:14px;border:1px solid var(--line);border-radius:10px;background:#fafcfc">
    {{-- Header Aspek --}}
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid var(--line)">
     <div>
      <span class="chip" style="background:#0f6b66;color:#fff;font-weight:700">Aspek {{ $a->kode }}</span>
      <b style="font-size:1.02rem;margin-left:4px">{{ $a->nama }}</b>
      <div class="muted" style="font-size:.78rem;margin-top:2px">
       Bobot Aspek: <b>{{ \App\Support\Tampil::bobot($a->bobot) }}%</b> (alokasi dari domain {{ $d->kode }}) ·
       Membawahi <b>{{ $a->indikators->count() }} indikator</b>
      </div>
     </div>
     <div style="display:flex;gap:6px">
      <button type="button" class="btn o s" onclick="document.getElementById('form-aspek-{{ $a->id }}').toggleAttribute('hidden')">
       ✏️ Ubah Aspek
      </button>
      <form method="POST" action="{{ route('instrumen.aspek.destroy', $a) }}" onsubmit="return confirm('Hapus Aspek {{ $a->kode }} beserta indikator dan kriterianya?')">
       @csrf @method('DELETE')
       <button class="btn d s" type="submit">Hapus Aspek</button>
      </form>
     </div>
    </div>

    {{-- Form Edit Aspek --}}
    <div id="form-aspek-{{ $a->id }}" hidden style="background:#fff;padding:10px;border-radius:8px;margin-bottom:12px;border:1px dashed var(--line)">
     <form method="POST" action="{{ route('instrumen.aspek.update', $a) }}" class="fm ajax-instrumen-form" data-entity="aspek" data-id="{{ $a->id }}">
      @csrf @method('PATCH')
      <div style="width:100px">
       <label for="ak{{ $a->id }}">Kode</label>
       <input id="ak{{ $a->id }}" type="text" name="kode" value="{{ $a->kode }}" maxlength="20" style="width:100%;text-transform:uppercase">
      </div>
      <div style="flex:3">
       <label for="an{{ $a->id }}">Nama Aspek</label>
       <input id="an{{ $a->id }}" type="text" name="nama" value="{{ $a->nama }}" required style="width:100%">
      </div>
      <div style="width:120px">
       <label for="ab{{ $a->id }}">Bobot (%)</label>
       <input id="ab{{ $a->id }}" type="number" step="0.0001" min="0" max="100" name="bobot" value="{{ $a->bobot }}" required style="width:100%">
      </div>
      <button class="btn p s" type="submit">Simpan Aspek</button>
      <button class="btn o s" type="button" onclick="document.getElementById('form-aspek-{{ $a->id }}').hidden=true">Batal</button>
     </form>
     <div class="inline-feedback" role="alert" aria-live="polite" hidden style="margin-top:8px;padding:8px 12px;border-radius:6px;font-size:.85rem"></div>
    </div>

    {{-- DAFTAR INDIKATOR DALAM ASPEK --}}
    @forelse ($a->indikators as $i)
     @php
      $kriteriaList = $i->kriterias;
      $totalKriteriaBobot = (float) $kriteriaList->sum('bobot');
      $adaKriteriaTanpaBobot = $kriteriaList->contains(fn ($k) => $k->bobot === null || (float) $k->bobot <= 0);
     @endphp
     <details style="margin:8px 0;background:#fff;border:1px solid {{ $adaKriteriaTanpaBobot ? 'var(--bad)' : 'var(--line)' }};border-radius:8px" class="indikator-detail">
      <summary style="padding:10px 14px;cursor:pointer;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
       <div>
        <b style="color:var(--pri);font-size:.95rem">Indikator {{ $i->kode }}</b>
        <span style="margin-left:4px">{{ \Illuminate\Support\Str::limit($i->nama, 85) }}</span>
       </div>
       <div style="display:flex;align-items:center;gap:6px">
        @if ($adaKriteriaTanpaBobot)
         <span class="chip b" style="font-size:.72rem">⚠️ Kriteria Belum Berbobot</span>
        @else
         <span class="chip" style="font-size:.72rem;background:#e6f4f1;color:#0f6b66">✓ Berbobot</span>
        @endif
        <span class="chip" style="font-size:.75rem">Bobot: {{ \App\Support\Tampil::bobot($i->bobot) }} (dari {{ $kriteriaList->count() }} kriteria)</span>
        <span class="chip" style="font-size:.75rem;background:#eef6f5">Efektif: {{ rtrim(rtrim(number_format((float) $i->bobot_efektif, 4, ',', ''), '0'), ',') }}%</span>
       </div>
      </summary>

      <div class="bd" style="padding:14px;border-top:1px solid var(--line);background:#fcfdfd">
       {{-- Form Ubah Indikator --}}
       <form method="POST" action="{{ route('instrumen.indikator.update', $i) }}" class="fm ajax-instrumen-form" data-entity="indikator" data-id="{{ $i->id }}" style="margin-bottom:10px">
        @csrf @method('PATCH')
        <div style="width:100px">
         <label for="ik{{ $i->id }}">Kode</label>
         <input id="ik{{ $i->id }}" type="text" name="kode" value="{{ $i->kode }}" maxlength="20" style="width:100%;text-transform:uppercase">
        </div>
        <div style="flex:3">
         <label for="in{{ $i->id }}">Nama Indikator</label>
         <textarea id="in{{ $i->id }}" name="nama" rows="2" style="width:100%" required>{{ $i->nama }}</textarea>
        </div>
        <div style="width:120px">
         <label for="ib{{ $i->id }}">Bobot Indikator</label>
         <input id="ib{{ $i->id }}" type="number" step="0.0001" min="0.0001" max="100" name="bobot" value="{{ $i->bobot }}" required style="width:100%">
         <small class="muted" style="font-size:.7rem">Total kriteria: {{ \App\Support\Tampil::bobot($totalKriteriaBobot) }}</small>
        </div>
        <button class="btn s" type="submit">Simpan Indikator</button>
       </form>
       <div class="inline-feedback" role="alert" aria-live="polite" hidden style="margin-bottom:10px;padding:8px 12px;border-radius:6px;font-size:.85rem"></div>

       <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
        <form method="POST" action="{{ route('instrumen.indikator.destroy', $i) }}" onsubmit="return confirm('Hapus Indikator {{ $i->kode }}?')">
         @csrf @method('DELETE')
         <button class="btn d s" type="submit">Hapus Indikator {{ $i->kode }}</button>
        </form>
       </div>

       {{-- TINGKAT 4: KRITERIA DAN BUKTI DUKUNG DENGAN BOBOT --}}
       <div style="background:#fff;border:1px solid var(--line);border-radius:8px;padding:12px;margin-top:10px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px">
         <h4 style="margin:0">
          📋 {{ $level ? 'Kriteria Tingkat Kematangan & Bobot Kriteria' : 'Daftar Kriteria Penilaian & Bobot' }}
         </h4>
         <div class="muted" style="font-size:.78rem">
          Bobot Indikator = Akumulasi Bobot Kriteria. <b>Kriteria wajib memiliki bobot agar memenuhi syarat.</b>
         </div>
        </div>

        @forelse ($kriteriaList as $k)
         @php $kriteriaBerbobot = $k->bobot !== null && (float) $k->bobot > 0; @endphp
         <div style="margin-bottom:12px;padding:12px;border:1px solid {{ $kriteriaBerbobot ? 'var(--line)' : 'var(--bad)' }};border-radius:6px;background:{{ $kriteriaBerbobot ? '#fcfcfc' : '#fff5f5' }}">
          <form method="POST" action="{{ route('instrumen.kriteria.update', $k) }}" class="ajax-instrumen-form" data-entity="kriteria" data-id="{{ $k->id }}">
           @csrf @method('PATCH')

           <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:8px">
            <div style="display:flex;align-items:center;gap:6px">
             <span class="chip" style="font-weight:700;background:var(--soft-t);color:#fff">
              {{ $level ? 'Tingkat ' . $k->level : 'Kriteria ' . $k->urutan }}
             </span>
             @if (! $kriteriaBerbobot)
              <span class="chip b" style="font-size:.72rem">⚠️ Belum Berbobot (Tidak Memenuhi Syarat)</span>
             @endif
            </div>

            <div style="display:flex;align-items:center;gap:10px">
             {{-- Input Bobot Kriteria --}}
             <div style="display:flex;align-items:center;gap:4px">
              <label for="kw{{ $k->id }}" style="margin:0;font-size:.8rem;font-weight:700;color:{{ $kriteriaBerbobot ? '#0f6b66' : 'var(--bad)' }}">
               Bobot Kriteria *:
              </label>
              <input id="kw{{ $k->id }}" type="number" step="0.0001" min="0.0001" max="100" name="bobot" value="{{ $k->bobot }}" required style="width:90px;padding:2px 6px;font-size:.85rem;font-weight:700">
             </div>

             @unless ($level)
              <div style="display:flex;align-items:center;gap:4px">
               <label for="kv{{ $k->id }}" style="margin:0;font-size:.8rem">Berlaku untuk:</label>
               <select id="kv{{ $k->id }}" name="berlaku_untuk" style="padding:2px 6px;font-size:.8rem">
                @foreach (['semua', 'pusat', 'daerah'] as $b)
                 <option value="{{ $b }}" @selected($k->berlaku_untuk === $b)>{{ ucfirst($b) }}</option>
                @endforeach
               </select>
              </div>
             @endunless
            </div>
           </div>

           {{-- Teks Deskripsi Kriteria --}}
           <div style="margin-bottom:8px">
            <label for="kt{{ $k->id }}" style="font-size:.8rem;font-weight:600">Deskripsi Capaian Kriteria:</label>
            <textarea id="kt{{ $k->id }}" name="teks" rows="2" style="width:100%" required>{{ $k->teks }}</textarea>
           </div>

           {{-- Bukti Dukung yang Diminta --}}
           <div style="margin-bottom:8px">
            <label for="kb{{ $k->id }}" style="font-size:.8rem;font-weight:600;color:#0f6b66">
             📎 Bukti Dukung yang Diminta:
            </label>
            <textarea id="kb{{ $k->id }}" name="bukti_dukung" rows="2" placeholder="Contoh: Dokumen SOP, SK Penetapan, Tautan Portal Data, Tangkapan Layar Sistem, Laporan Hasil Evaluasi..." style="width:100%">{{ $k->bukti_dukung }}</textarea>
           </div>

           <div class="acts" style="margin:0;display:flex;justify-content:space-between;align-items:center">
            <button class="btn s" type="submit">Simpan Kriteria & Bobot</button>

            @unless ($level)
             <button type="submit" form="del-kr-{{ $k->id }}" class="btn d s" style="font-size:.75rem">
              Hapus Kriteria
             </button>
            @endunless
           </div>
          </form>
          <div class="inline-feedback" role="alert" aria-live="polite" hidden style="margin-top:8px;padding:8px 12px;border-radius:6px;font-size:.85rem"></div>

          @unless ($level)
           <form id="del-kr-{{ $k->id }}" method="POST" action="{{ route('instrumen.kriteria.destroy', $k) }}" onsubmit="return confirm('Hapus kriteria ini?')">
            @csrf @method('DELETE')
           </form>
          @endunless
         </div>
        @empty
         <p class="muted" style="font-size:.85rem">Belum ada kriteria untuk indikator ini.</p>
        @endforelse

        {{-- Form Tambah Kriteria Baru (untuk jenis non-level) --}}
        @unless ($level)
         <div style="background:#f4f8f8;padding:10px;border-radius:6px;margin-top:10px;border:1px dashed var(--line)">
          <h5 style="margin:0 0 8px;color:var(--pri)">+ Tambah Kriteria, Bobot & Bukti Dukung Baru</h5>
          <form method="POST" action="{{ route('instrumen.kriteria.store', $i) }}">
           @csrf
           <div class="fm" style="margin-bottom:6px">
            <div style="flex:3">
             <label for="nk{{ $i->id }}">Deskripsi Kriteria Baru *</label>
             <input id="nk{{ $i->id }}" type="text" name="teks" placeholder="Tuliskan butir kriteria penilaian..." required style="width:100%">
            </div>
            <div style="width:110px">
             <label for="nkw{{ $i->id }}">Bobot *</label>
             <input id="nkw{{ $i->id }}" type="number" step="0.0001" min="0.0001" max="100" name="bobot" value="1" required style="width:100%">
            </div>
            <div style="width:130px">
             <label for="nv{{ $i->id }}">Berlaku Untuk</label>
             <select id="nv{{ $i->id }}" name="berlaku_untuk" style="width:100%">
              <option value="semua">Semua</option>
              <option value="pusat">Pusat</option>
              <option value="daerah">Daerah</option>
             </select>
            </div>
           </div>
           <div style="margin-bottom:8px">
            <label for="nb{{ $i->id }}">Bukti Dukung yang Diminta (Opsional)</label>
            <input id="nb{{ $i->id }}" type="text" name="bukti_dukung" placeholder="Cth: Dokumen Kebijakan, SK, SOP, Tautan, Laporan..." style="width:100%">
           </div>
           <button class="btn p s" type="submit">Tambah Kriteria</button>
          </form>
         </div>
        @endunless
       </div>
      </div>
     </details>
    @empty
     <p class="muted" style="font-size:.85rem;margin:8px 0">Belum ada indikator pada aspek ini.</p>
    @endforelse

    {{-- Form Tambah Indikator Baru pada Aspek Ini --}}
    <div style="margin-top:12px;padding:8px 12px;background:#fff;border-radius:6px;border:1px dashed var(--line)">
     <form method="POST" action="{{ route('instrumen.indikator.store', $a) }}" class="fm">
      @csrf
      <div style="width:100px">
       <label for="nik_{{ $a->id }}">Kode Indikator</label>
       <input id="nik_{{ $a->id }}" type="text" name="kode" placeholder="Otomatis" style="width:100%;text-transform:uppercase">
      </div>
      <div style="flex:3">
       <label for="nin_{{ $a->id }}">Nama Indikator Baru *</label>
       <input id="nin_{{ $a->id }}" type="text" name="nama" placeholder="Masukkan nama/pertanyaan indikator..." required style="width:100%">
      </div>
      <div style="width:110px">
       <label for="nib_{{ $a->id }}">Bobot Indikator *</label>
       <input id="nib_{{ $a->id }}" type="number" step="0.0001" min="0.0001" max="100" name="bobot" value="{{ $level ? 100 : 1 }}" required style="width:100%">
      </div>
      <button class="btn p s" type="submit" style="margin-bottom:1px">+ Tambah Indikator</button>
     </form>
    </div>
   </div>
  @empty
   <p class="muted" style="margin:10px 0">Belum ada aspek pada domain ini.</p>
  @endforelse

  {{-- Form Tambah Aspek Baru pada Domain Ini --}}
  <div style="margin-top:14px;padding:10px 14px;background:#f4f8f8;border-radius:8px;border:1px dashed var(--line)">
   <h4 style="margin:0 0 8px;font-size:.9rem">+ Tambah Aspek Baru pada Domain {{ $d->kode }}</h4>
   <form method="POST" action="{{ route('instrumen.aspek.store', $d) }}" class="fm">
    @csrf
    <div style="width:100px">
     <label for="nak_{{ $d->id }}">Kode Aspek</label>
     <input id="nak_{{ $d->id }}" type="text" name="kode" placeholder="{{ $d->kode }}{{ $d->aspeks->count() + 1 }}" style="width:100%;text-transform:uppercase">
    </div>
    <div style="flex:3">
     <label for="nan_{{ $d->id }}">Nama Aspek *</label>
     <input id="nan_{{ $d->id }}" type="text" name="nama" placeholder="Masukkan nama aspek..." required style="width:100%">
    </div>
    <div style="width:120px">
     <label for="nab_{{ $d->id }}">Bobot Aspek (%) *</label>
     <input id="nab_{{ $d->id }}" type="number" step="0.0001" min="0" max="100" name="bobot" value="100" required style="width:100%">
    </div>
    <button class="btn p s" type="submit" style="margin-bottom:1px">+ Tambah Aspek</button>
   </form>
  </div>
 </div>
@empty
 <div class="card">
  <div class="flash err" style="margin:0">
   Belum ada domain pada paket ini. Tambahkan domain baru melalui formulir di bawah atau <a href="{{ route('instrumen.paket.import', [$kerangka, $paket]) }}"><b>import file Excel</b></a>.
  </div>
 </div>
@endforelse

{{-- Bar Simpan Semua Perubahan di Bawah --}}
@if ($paket->domains->isNotEmpty())
 <div class="card" style="margin-bottom:16px;background:#f8fafa">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
   <span class="muted" style="font-size:.85rem">Sudah selesai mengubah beberapa instrumen? Simpan semua sekaligus tanpa refresh:</span>
   <button type="button" class="btn p" onclick="simpanSemuaPerubahan(this, 'batch-feedback-bottom')" style="background:var(--pri)">
    💾 Simpan Semua Perubahan
   </button>
  </div>
  <div id="batch-feedback-bottom" class="inline-feedback" role="alert" aria-live="polite" hidden style="margin-top:10px;padding:10px 14px;border-radius:8px;font-size:.85rem"></div>
 </div>
@endif

{{-- Form Tambah Domain Baru di Paket Ini --}}
<div class="card" style="border-top:3px solid var(--soft-t)">
 <h2>+ Tambah Domain Baru pada Paket {{ $paket->nama }}</h2>
 <p class="muted" style="margin-top:0">
  Setiap domain membawahi beberapa aspek. Pastikan kode domain unik dalam paket ini.
 </p>
 <form method="POST" action="{{ route('domain.store') }}" class="fm">
  @csrf
  <input type="hidden" name="kerangka_id" value="{{ $kerangka->id }}">
  <input type="hidden" name="paket_instrumen_id" value="{{ $paket->id }}">
  <div style="width:90px">
   <label for="pnd_k">Kode *</label>
   <input id="pnd_k" type="text" name="kode" required maxlength="10" placeholder="A" style="width:100%;text-transform:uppercase">
  </div>
  <div style="flex:3">
   <label for="pnd_n">Nama Domain *</label>
   <input id="pnd_n" type="text" name="nama" placeholder="Nama domain evaluasi..." required style="width:100%">
  </div>
  <div style="width:120px">
   <label for="pnd_b">Bobot (%) *</label>
   <input id="pnd_b" type="number" step="0.0001" min="0" max="100" name="bobot" value="20" required style="width:100%">
  </div>
  <button class="btn p" type="submit" style="margin-bottom:1px">+ Tambah Domain</button>
 </form>
</div>

<script>
const CSRF_TOKEN = @json(csrf_token());
const BATCH_URL  = @json(route('instrumen.paket.batch', [$kerangka, $paket]));

function toggleAllDetails(open) {
  document.querySelectorAll('details.indikator-detail').forEach(d => {
    d.open = open;
  });
}

function tampilkanPesanDi(box, ok, pesan, errors = []) {
  if (!box) return;

  box.hidden = false;
  box.style.background = ok ? '#e6f4f1' : '#fff5f5';
  box.style.color = ok ? '#0f6b66' : 'var(--bad)';
  box.style.border = ok ? '1px solid #0f6b66' : '1px solid var(--bad)';

  let html = `<b>${ok ? '✓ Berhasil:' : '⚠️ Gagal:'}</b> ${escapeHtml(pesan)}`;
  if (Array.isArray(errors) && errors.length > 0) {
    html += '<ul style="margin:6px 0 0;padding-left:20px;font-size:.85rem">';
    errors.forEach(err => {
      html += `<li>${escapeHtml(err)}</li>`;
    });
    html += '</ul>';
  }
  html += ' <button type="button" onclick="this.parentElement.hidden=true" style="float:right;background:none;border:none;cursor:pointer;font-weight:700;color:inherit">✕</button>';
  box.innerHTML = html;
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = String(str ?? '');
  return div.innerHTML;
}

function perbaruiStatusKelayakan(statusSyarat) {
  if (!statusSyarat) return;
  const card = document.getElementById('status-kelayakan-card');
  if (!card) return;

  const ok = !!statusSyarat.memenuhi_syarat;
  card.style.borderLeftColor = ok ? '#0f6b66' : 'var(--bad)';

  const badge = card.querySelector('.chip');
  if (badge) {
    badge.className = ok ? 'chip' : 'chip b';
    badge.style.background = ok ? '#e6f4f1' : '';
    badge.style.color = ok ? '#0f6b66' : '';
    badge.textContent = ok ? '✓ Memenuhi Syarat' : '⚠️ Tidak Memenuhi Syarat';
  }
}

// Intercept form ubah satuan agar error langsung muncul di bawah form tanpa refresh / scroll ke atas
document.querySelectorAll('form.ajax-instrumen-form').forEach(form => {
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    const feedbackBox = form.nextElementSibling && form.nextElementSibling.classList.contains('inline-feedback')
      ? form.nextElementSibling
      : null;
    const oldText = btn ? btn.textContent : '';
    if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }

    try {
      const fd = new FormData(form);
      const res = await fetch(form.action, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
        body: fd,
      });

      const data = await res.json().catch(() => ({}));
      if (res.ok && data.ok) {
        tampilkanPesanDi(feedbackBox, true, data.message || 'Perubahan disimpan.');
        perbaruiStatusKelayakan(data.statusSyarat);
      } else {
        const errs = data.errors ? (Array.isArray(data.errors) ? data.errors : Object.values(data.errors).flat()) : [];
        tampilkanPesanDi(feedbackBox, false, data.message || 'Terjadi kesalahan validasi.', errs);
      }
    } catch (err) {
      tampilkanPesanDi(feedbackBox, false, 'Gagal menghubungi server: ' + err.message);
    } finally {
      if (btn) { btn.disabled = false; btn.textContent = oldText; }
    }
  });
});

// Simpan semua perubahan sekaligus (Domain, Aspek, Indikator, Kriteria)
async function simpanSemuaPerubahan(btn, feedbackId = 'batch-feedback-top') {
  const feedbackBox = document.getElementById(feedbackId);
  const payload = { domains: {}, aspeks: {}, indikators: {}, kriterias: {} };

  document.querySelectorAll('form.ajax-instrumen-form').forEach(form => {
    const entity = form.dataset.entity;
    const id = form.dataset.id;
    if (!entity || !id) return;

    const item = {};
    new FormData(form).forEach((val, key) => {
      if (key !== '_token' && key !== '_method') {
        item[key] = val;
      }
    });

    if (entity === 'domain') payload.domains[id] = item;
    if (entity === 'aspek') payload.aspeks[id] = item;
    if (entity === 'indikator') payload.indikators[id] = item;
    if (entity === 'kriteria') payload.kriterias[id] = item;
  });

  const oldText = btn ? btn.textContent : '';
  if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan Semua...'; }

  try {
    const res = await fetch(BATCH_URL, {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': CSRF_TOKEN,
      },
      body: JSON.stringify(payload),
    });

    const data = await res.json().catch(() => ({}));
    if (res.ok && data.ok) {
      tampilkanPesanDi(feedbackBox, true, data.message || 'Semua perubahan disetujui dan disimpan.');
      perbaruiStatusKelayakan(data.statusSyarat);
    } else {
      const errs = data.errors ? (Array.isArray(data.errors) ? data.errors : Object.values(data.errors).flat()) : [];
      tampilkanPesanDi(feedbackBox, false, data.message || 'Perubahan ditolak karena belum memenuhi syarat.', errs);
      perbaruiStatusKelayakan(data.statusSyarat);
    }
  } catch (err) {
    tampilkanPesanDi(feedbackBox, false, 'Gagal menghubungi server: ' + err.message);
  } finally {
    if (btn) { btn.disabled = false; btn.textContent = oldText; }
  }
}
</script>

@endsection
