@extends('layouts.app')
@section('title', 'Import Instrumen ' . $kerangka->kode)
@section('heading', 'Import Instrumen ' . $kerangka->kode)
@section('content')

@php $isLevel = $kerangka->jenis_nilai === 'level'; @endphp

<div class="card" style="margin-bottom:16px">
 <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
  <div>
   <h2 style="margin:0">Target: {{ $paket->nama }} (Tahun {{ $paket->tahun }})</h2>
   <span class="muted">Kerangka: <b>{{ $kerangka->nama }} ({{ $kerangka->kode }})</b></span>
  </div>
  <div class="acts" style="margin:0">
   <a href="{{ route('instrumen.template', $kerangka) }}" class="btn p s">📥 Unduh Template File (.csv)</a>
   <a href="{{ route('instrumen.paket.edit', [$kerangka, $paket]) }}" class="btn o s">Batal / Kembali</a>
  </div>
 </div>
</div>

{{-- Panduan Format File Excel / CSV --}}
<div class="card">
 <h2>Petunjuk Format File Excel / CSV</h2>
 <p class="muted" style="margin-top:0">
  File yang diunggah harus memiliki baris pertama sebagai nama kolom (header) seperti format berikut:
 </p>

 <div style="background:#f4f8fa;border:1px solid var(--line);border-radius:8px;padding:12px;font-family:monospace;font-size:.82rem;overflow-x:auto;margin-bottom:12px">
  @if ($isLevel)
   <b>domain_kode, domain_nama, domain_bobot, aspek_kode, aspek_nama, aspek_bobot, indikator_kode, indikator_nama, indikator_bobot, tingkat_1, tingkat_2, tingkat_3, tingkat_4, tingkat_5</b>
  @else
   <b>domain_kode, domain_nama, domain_bobot, aspek_kode, aspek_nama, aspek_bobot, indikator_kode, indikator_nama, indikator_bobot, kriteria, bukti_dukung, berlaku_untuk</b>
  @endif
 </div>

 <div class="flash ok" style="margin:0">
  <b>Aturan Validasi & Anti-Duplikat:</b>
  <ul style="margin:6px 0 0;padding-left:20px;font-size:.85rem">
   <li><b>Tidak boleh duplikat:</b> Kode indikator (misal <code>E1</code>, <code>S1</code>) dalam file Excel harus unik dan tidak boleh muncul lebih dari satu kali.</li>
   <li>Jika memilih mode <b>Tambah</b>, kode indikator juga tidak boleh duplikat dengan indikator yang sudah ada di paket ini.</li>
   <li>Format yang didukung: <b>.xlsx</b>, <b>.xls</b>, dan <b>.csv</b>. Ukuran maksimal: 5 MB.</li>
   <li>Jika terjadi perubahan setelah import, paket tahun {{ $paket->tahun }} ini akan otomatis memiliki hash baru dan menjadi paket aktif yang digunakan untuk periode evaluasi.</li>
  </ul>
 </div>
</div>

{{-- Formulir Upload --}}
<div class="card">
 <h2>Unggah File Instrumen</h2>

 <form method="POST" action="{{ route('instrumen.paket.import.store', [$kerangka, $paket]) }}" enctype="multipart/form-data">
  @csrf

  <div style="margin-bottom:16px">
   <label class="lbl" for="file">Pilih Berkas (.xlsx, .xls, atau .csv) *</label>
   <input id="file" type="file" name="file" accept=".xlsx,.xls,.csv" required style="padding:10px;border:1px solid var(--line);border-radius:8px;width:100%;max-width:500px">
  </div>

  <div style="margin-bottom:18px">
   <label class="lbl">Mode Import *</label>
   <div style="display:flex;flex-direction:column;gap:8px;margin-top:6px">
    <label class="opt">
     <input type="radio" name="mode" value="tambah" checked>
     <div>
      <b>Tambah / Perbarui (Append)</b>
      <div class="muted" style="font-size:.8rem">Menambahkan indikator baru ke dalam paket tanpa menghapus data domain yang sudah ada. Akan menolak jika ada kode indikator yang duplikat.</div>
     </div>
    </label>

    <label class="opt">
     <input type="radio" name="mode" value="ganti">
     <div>
      <b>Ganti Seluruh Instrumen Paket Ini (Replace)</b>
      <div class="muted" style="font-size:.8rem">Mengosongkan domain dan indikator lama pada paket tahun ini, lalu mengisi ulang seluruhnya sesuai berkas Excel. (Hanya diizinkan jika paket belum digunakan pada penilaian aktif).</div>
     </div>
    </label>
   </div>
  </div>

  <div class="acts">
   <button class="btn p" type="submit">Mulai Import Instrumen</button>
   <a href="{{ route('instrumen.paket.edit', [$kerangka, $paket]) }}" class="btn o">Kembali</a>
  </div>
 </form>
</div>

@endsection
