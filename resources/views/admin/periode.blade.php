@extends('layouts.app')
@section('title', 'Periode Evaluasi')
@section('heading', 'Periode evaluasi')
@section('content')

{{-- Info Otomasi Paket Instrumen --}}
<div class="flash ok" style="margin-bottom:16px">
 <b>Aturan Paket Instrumen per Tahun:</b>
 <ul style="margin:4px 0 0;padding-left:18px;font-size:.85rem">
  <li>Setiap periode penilaian terikat pada <b>Paket Indikator</b>.</li>
  <li><b>Otomatis:</b> Jika ada perubahan instrumen pada tahun berjalan, sistem otomatis menggunakan <b>paket indikator tahun baru</b>.</li>
  <li>Jika <b>tidak ada perubahan</b>, sistem otomatis menggunakan <b>paket indikator tahun lama</b>.</li>
 </ul>
</div>

<div class="card">
 <p class="muted" style="margin-top:0">Periode berlaku untuk semua instansi pada satu kerangka dan tahun. Asesmen hanya bisa diisi saat periodenya berstatus <b>buka</b>.</p>
 <div class="tw">
  <table>
   <thead>
    <tr>
     <th>Periode</th>
     <th>Kerangka</th>
     <th>Jadwal</th>
     <th>Paket Indikator Digunakan</th>
     <th class="r">Asesmen</th>
     <th>Status</th>
    </tr>
   </thead>
   <tbody>
   @foreach ($periodes as $p)
    <tr>
     <td><b>{{ $p->nama }}</b></td>
     <td><span class="chip">{{ $p->kerangka->kode }}</span></td>
     <td>{{ $p->tanggal_mulai->format('d M Y') }} s/d {{ $p->tanggal_selesai->format('d M Y') }}</td>
     <td>
      @if ($p->paketInstrumen)
       @if ($p->paketInstrumen->tahun == $p->tahun)
        <span class="chip" style="background:#e6f4f1;color:#0f6b66" title="Instrumen tahun ini memiliki perubahan/baru">
         ✓ Paket Baru ({{ $p->paketInstrumen->tahun }})
        </span>
       @else
        <span class="chip" style="background:#fdeccd;color:#7a4d00" title="Tidak ada perubahan indikator dari tahun sebelumnya">
         ↻ Paket Lama ({{ $p->paketInstrumen->tahun }}) - Tetap
        </span>
       @endif
       <div class="bk" style="font-size:.75rem">{{ $p->paketInstrumen->nama }}</div>
      @else
       <span class="chip b">Baseline / Standar</span>
      @endif
     </td>
     <td class="r">{{ $p->asesmens_count }}</td>
     <td>
      <form method="POST" action="{{ route('periode.update', $p) }}" class="fm">
       @csrf @method('PATCH')
       <select name="status" onchange="this.form.submit()" style="padding:4px 8px">
        @foreach (['draft', 'buka', 'tutup'] as $s)
         <option value="{{ $s }}" @selected($p->status === $s)>{{ ucfirst($s) }}</option>
        @endforeach
       </select>
      </form>
     </td>
    </tr>
   @endforeach
   </tbody>
  </table>
 </div>
</div>

<div class="card">
 <h2>Buat Periode Baru</h2>
 <form method="POST" action="{{ route('periode.store') }}" class="fm">
  @csrf
  <div>
   <label for="kerangka_id">Kerangka *</label>
   <select id="kerangka_id" name="kerangka_id">
    @foreach ($kerangkas as $k)
     <option value="{{ $k->id }}" @selected(old('kerangka_id') == $k->id)>{{ $k->kode }} - {{ $k->nama }}</option>
    @endforeach
   </select>
  </div>

  <div>
   <label for="tahun">Tahun *</label>
   <input id="tahun" type="number" name="tahun" value="{{ old('tahun', date('Y') + 1) }}" style="width:100px" required>
  </div>

  <div>
   <label for="tanggal_mulai">Mulai *</label>
   <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', date('Y-m-01')) }}" required>
  </div>

  <div>
   <label for="tanggal_selesai">Selesai *</label>
   <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', date('Y-12-31')) }}" required>
  </div>

  <div>
   <label for="status">Status Awal *</label>
   <select id="status" name="status">
    @foreach (['draft', 'buka', 'tutup'] as $s)
     <option value="{{ $s }}" @selected(old('status', 'draft') === $s)>{{ ucfirst($s) }}</option>
    @endforeach
   </select>
  </div>

  <div style="flex:1;min-width:240px">
   <label for="paket_instrumen_id">Pilihan Paket Indikator</label>
   <select id="paket_instrumen_id" name="paket_instrumen_id" style="width:100%">
    <option value="">-- Otomatis: Baru jika Berubah, Lama jika Tetap (Direkomendasikan) --</option>
    @foreach ($kerangkas as $k)
     <optgroup label="Paket {{ $k->kode }}">
      @foreach ($k->paketInstrumens as $pk)
       <option value="{{ $pk->id }}" @selected(old('paket_instrumen_id') == $pk->id)>
        {{ $pk->nama }} (Tahun {{ $pk->tahun }}) - {{ $pk->status }}
       </option>
      @endforeach
     </optgroup>
    @endforeach
   </select>
  </div>

  <button class="btn p" type="submit" style="margin-bottom:1px">Buat Periode</button>
 </form>
</div>

@endsection
