@extends('layouts.app')
@section('title', 'Paket Instrumen ' . $kerangka->kode)
@section('heading', 'Paket Instrumen ' . $kerangka->kode)
@section('content')

<div class="card" style="margin-bottom:16px">
 <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
  <div>
   <h2 style="margin:0">{{ $kerangka->nama }} ({{ $kerangka->kode }})</h2>
   <span class="muted">Jenis penilaian: <b>{{ $kerangka->jenis_nilai === 'level' ? 'Skala Tingkat (1-5)' : 'Persentase Kriteria (0-100%)' }}</b></span>
  </div>
  <div class="acts" style="margin:0">
   <a href="{{ route('domain.index', ['kerangka_id' => $kerangka->id]) }}" class="btn o s">📁 Kelola Domain</a>
   <a href="{{ route('instrumen.template', $kerangka) }}" class="btn o s">📄 Unduh Template Excel</a>
   <a href="{{ route('kerangka.show', $kerangka) }}" class="btn o s">👁️ Tampilan Publik</a>
  </div>
 </div>
</div>

{{-- Penjelasan Aturan Paket Per Tahun --}}
<div class="flash ok" style="margin-bottom:16px">
 <b>Ketentuan Paket Instrumen Per Tahun:</b>
 <ul style="margin:6px 0 0;padding-left:20px;font-size:.85rem">
  <li>Paket instrumen dikelompokkan <b>per tahun</b> untuk menjaga riwayat penilaian tahun-tahun sebelumnya.</li>
  <li><b>Hanya 1 Paket Aktif:</b> Setiap kerangka hanya dapat menggunakan <b>1 paket aktif</b> pada satu waktu. Mengaktifkan paket baru otomatis mengubah paket aktif sebelumnya menjadi Draft.</li>
  <li><b>Otomasi Perubahan:</b> Jika instrumen tahun baru <b>sama persis (tidak ada perubahan)</b> dengan tahun sebelumnya, sistem secara otomatis akan menggunakan paket tahun lama.</li>
  <li>Jika ada <b>perubahan</b> (penambahan indikator, perubahan bobot, atau import file Excel baru), maka sistem otomatis menggunakan paket tahun yang baru.</li>
 </ul>
</div>

{{-- Tabel Paket per Tahun --}}
<div class="card">
 <h2>Daftar Paket per Tahun</h2>
 <div class="tw">
  <table>
   <thead>
    <tr>
     <th style="width:80px">Tahun</th>
     <th>Nama Paket</th>
     <th style="width:100px;text-align:center">Domain</th>
     <th style="width:100px;text-align:center">Indikator</th>
     <th style="width:120px">Sumber</th>
     <th style="width:100px">Status</th>
     <th style="width:120px;text-align:center">Periode Terkait</th>
     <th style="width:260px;text-align:right">Aksi</th>
    </tr>
   </thead>
   <tbody>
    @forelse ($pakets as $p)
     <tr>
      <td><b style="font-size:1.1rem;color:var(--num)">{{ $p->tahun }}</b></td>
      <td>
       <b>{{ $p->nama }}</b>
       @if ($p->hash)
        <div class="bk" style="font-size:.72rem">Hash: {{ substr($p->hash, 0, 16) }}...</div>
       @endif
      </td>
      <td style="text-align:center"><span class="chip">{{ $p->domains_count }} domain</span></td>
      <td style="text-align:center"><span class="chip">{{ $p->jumlah_indikator }} indikator</span></td>
      <td><span class="chip">{{ ucfirst($p->sumber) }}</span></td>
      <td>
       @if ($p->status === 'aktif')
        <span class="chip" style="background:#e6f4f1;color:#0f6b66">Aktif</span>
       @else
        <span class="chip w">Draft</span>
       @endif
      </td>
      <td style="text-align:center">{{ $p->periodes_count }} periode</td>
      <td style="text-align:right">
       <div style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap">
        <a href="{{ route('instrumen.paket.import', [$kerangka, $p]) }}" class="btn p s">Import Excel</a>
        <a href="{{ route('instrumen.paket.edit', [$kerangka, $p]) }}" class="btn o s">Kelola</a>

        @if ($p->status === 'draft')
         <form method="POST" action="{{ route('instrumen.paket.aktifkan', [$kerangka, $p]) }}" style="display:inline">
          @csrf @method('PATCH')
          <button class="btn s" style="background:#e6f4f1;color:#0f6b66" type="submit">Aktifkan</button>
         </form>
        @endif

        @if ($p->periodes_count === 0 && ! \App\Services\Instrumen::adaJawabanPaket($p))
         <form method="POST" action="{{ route('instrumen.paket.destroy', [$kerangka, $p]) }}" onsubmit="return confirm('Hapus paket {{ $p->nama }}?')" style="display:inline">
          @csrf @method('DELETE')
          <button class="btn d s" type="submit">Hapus</button>
         </form>
        @endif
       </div>
      </td>
     </tr>
    @empty
     <tr>
      <td colspan="8" style="text-align:center;padding:20px" class="muted">
       Belum ada paket instrumen. Buat paket baru di bawah.
      </td>
     </tr>
    @endforelse
   </tbody>
  </table>
 </div>
</div>

{{-- Form Buat Paket Baru --}}
<div class="card">
 <h2>Buat Paket Instrumen Tahun Baru</h2>
 <p class="muted" style="margin-top:0">
  Anda dapat membuat paket baru dari awal atau mengkloning dari paket tahun sebelumnya agar tidak perlu mengisi ulang.
 </p>

 <form method="POST" action="{{ route('instrumen.paket.store', $kerangka) }}" class="fm">
  @csrf
  <div style="width:110px">
   <label for="tahun">Tahun *</label>
   <input id="tahun" type="number" name="tahun" value="{{ old('tahun', date('Y') + 1) }}" min="2020" max="2100" required style="width:100%">
  </div>

  <div style="flex:2">
   <label for="nama">Nama Paket (Opsional)</label>
   <input id="nama" type="text" name="nama" value="{{ old('nama') }}" placeholder="Cth: {{ $kerangka->kode }} {{ date('Y') + 1 }}" style="width:100%">
  </div>

  <div style="flex:2">
   <label for="kloning_dari">Kloning dari Paket Sebelumnya</label>
   <select id="kloning_dari" name="kloning_dari" style="width:100%">
    <option value="">-- Mulai dari Kosong (Tanpa Kloning) --</option>
    @foreach ($pakets as $sp)
     <option value="{{ $sp->id }}" @selected(old('kloning_dari') == $sp->id)>
      {{ $sp->nama }} (Tahun {{ $sp->tahun }}) - {{ $sp->jumlah_indikator }} Indikator
     </option>
    @endforeach
   </select>
  </div>

  <button class="btn p" type="submit" style="margin-bottom:1px">Buat Paket</button>
 </form>
</div>

@endsection
