@extends('layouts.app')
@section('title', 'Ubah instrumen')
@section('heading', 'Ubah instrumen '.$kerangka->kode)
@section('content')
@php $level = $kerangka->jenis_nilai === 'level'; @endphp
<div class="flash {{ $terkunci ? 'err' : 'ok' }}">
 @if ($terkunci)
  Sebagian indikator sudah memiliki jawaban asesmen. Mengubah bobot akan mengubah cara indeks dihitung, dan indikator yang sudah dijawab tidak bisa dihapus.
 @else
  Belum ada jawaban asesmen untuk kerangka ini, jadi struktur bisa diubah dengan bebas.
 @endif
 Bobot efektif tiap indikator dihitung ulang otomatis setiap kali ada perubahan.
</div>

<div class="card">
 <h2>Pengaturan kerangka</h2>
 <form method="POST" action="{{ route('instrumen.pengaturan', $kerangka) }}">
  @csrf @method('PATCH')
  <div class="fm" style="margin-bottom:10px">
   <div style="flex:1"><label for="nama">Nama</label><input id="nama" type="text" name="nama" value="{{ old('nama', $kerangka->nama) }}" style="width:100%"></div>
   <label class="opt" style="margin:0"><input type="checkbox" name="aktif" value="1" @checked($kerangka->aktif)><span>Aktif (muncul di asesmen dan dashboard)</span></label>
  </div>
  <div><label class="lbl" for="deskripsi">Deskripsi</label><textarea id="deskripsi" name="deskripsi">{{ old('deskripsi', $kerangka->deskripsi) }}</textarea></div>
  <div class="acts"><button class="btn p s" type="submit">Simpan pengaturan</button><a class="btn o s" href="{{ route('kerangka.show', $kerangka) }}">Lihat tampilan instrumen</a></div>
 </form>
</div>

@foreach ($kerangka->domains as $d)
 <div class="card">
  <form method="POST" action="{{ route('instrumen.domain.update', $d) }}" class="fm">
   @csrf @method('PATCH')
   <div style="flex:1"><label for="dn{{ $d->id }}">Domain {{ $d->kode }}</label><input id="dn{{ $d->id }}" type="text" name="nama" value="{{ $d->nama }}" style="width:100%"></div>
   <div><label for="db{{ $d->id }}">Bobot (%)</label><input id="db{{ $d->id }}" type="number" step="0.01" name="bobot" value="{{ \App\Support\Tampil::bobot($d->bobot) }}" style="width:90px"></div>
   <button class="btn s" type="submit">Simpan</button>
  </form>
  <form method="POST" action="{{ route('instrumen.domain.destroy', $d) }}" onsubmit="return confirm('Hapus domain beserta isinya?')" style="margin-top:6px">@csrf @method('DELETE')<button class="btn d s" type="submit">Hapus domain</button></form>

  @foreach ($d->aspeks as $a)
   <div style="margin:14px 0 0;padding:12px;border:1px solid var(--line);border-radius:10px">
    <form method="POST" action="{{ route('instrumen.aspek.update', $a) }}" class="fm">
     @csrf @method('PATCH')
     <div style="flex:1"><label for="an{{ $a->id }}">Aspek {{ $a->kode }}</label><input id="an{{ $a->id }}" type="text" name="nama" value="{{ $a->nama }}" style="width:100%"></div>
     <div><label for="ab{{ $a->id }}">Bobot (%)</label><input id="ab{{ $a->id }}" type="number" step="0.01" name="bobot" value="{{ \App\Support\Tampil::bobot($a->bobot) }}" style="width:90px"></div>
     <button class="btn s" type="submit">Simpan</button>
    </form>
    <form method="POST" action="{{ route('instrumen.aspek.destroy', $a) }}" onsubmit="return confirm('Hapus aspek beserta isinya?')" style="margin:6px 0 10px">@csrf @method('DELETE')<button class="btn d s" type="submit">Hapus aspek</button></form>

    @foreach ($a->indikators as $i)
     <details>
      <summary><b>{{ $i->kode }}</b> {{ \Illuminate\Support\Str::limit($i->nama, 90) }}
       <span class="muted">· bobot {{ \App\Support\Tampil::bobot($i->bobot) }}{{ $level ? '%' : '' }} · efektif {{ rtrim(rtrim(number_format((float) $i->bobot_efektif, 6, ',', ''), '0'), ',') }}</span></summary>
      <div class="bd">
       <form method="POST" action="{{ route('instrumen.indikator.update', $i) }}" class="fm">
        @csrf @method('PATCH')
        <div style="flex:1"><label for="in{{ $i->id }}">Nama indikator</label><textarea id="in{{ $i->id }}" name="nama" style="min-height:50px">{{ $i->nama }}</textarea></div>
        <div><label for="ib{{ $i->id }}">Bobot{{ $level ? ' dalam aspek (%)' : ' mutlak' }}</label><input id="ib{{ $i->id }}" type="number" step="0.01" name="bobot" value="{{ \App\Support\Tampil::bobot($i->bobot) }}" style="width:100px"></div>
        <button class="btn s" type="submit">Simpan</button>
       </form>
       <form method="POST" action="{{ route('instrumen.indikator.destroy', $i) }}" onsubmit="return confirm('Hapus indikator ini?')" style="margin:6px 0">@csrf @method('DELETE')<button class="btn d s" type="submit">Hapus indikator</button></form>

       <h3>{{ $level ? 'Tingkat kematangan' : 'Kriteria' }}</h3>
       @foreach ($i->kriterias as $k)
        <form method="POST" action="{{ route('instrumen.kriteria.update', $k) }}" style="margin-bottom:8px;padding-bottom:8px;border-bottom:1px solid var(--line)">
         @csrf @method('PATCH')
         <label class="lbl" for="kt{{ $k->id }}">{{ $level ? 'Tingkat '.$k->level : 'Kriteria '.$k->urutan }}</label>
         <textarea id="kt{{ $k->id }}" name="teks" style="min-height:50px">{{ $k->teks }}</textarea>
         <div style="margin-top:6px">
          <label class="lbl" for="kb{{ $k->id }}">Bukti dukung yang diminta</label>
          <input id="kb{{ $k->id }}" type="text" name="bukti_dukung" value="{{ $k->bukti_dukung }}" placeholder="Cth: SK, SOP, Tautan, Laporan..." style="width:100%">
         </div>
         @unless ($level)
          <div class="fm" style="margin-top:6px">
           <div><label for="kv{{ $k->id }}">Berlaku untuk</label>
            <select id="kv{{ $k->id }}" name="berlaku_untuk">@foreach (['semua', 'pusat', 'daerah'] as $b)<option value="{{ $b }}" @selected($k->berlaku_untuk === $b)>{{ ucfirst($b) }}</option>@endforeach</select></div>
          </div>
         @else
          <input type="hidden" name="berlaku_untuk" value="semua">
         @endunless
         <div class="acts"><button class="btn s" type="submit">Simpan</button></div>
        </form>
        @unless ($level)
         <form method="POST" action="{{ route('instrumen.kriteria.destroy', $k) }}" onsubmit="return confirm('Hapus kriteria ini?')" style="margin:-4px 0 10px">@csrf @method('DELETE')<button class="btn d s" type="submit">Hapus kriteria {{ $k->urutan }}</button></form>
        @endunless
       @endforeach

       @unless ($level)
        <form method="POST" action="{{ route('instrumen.kriteria.store', $i) }}" class="fm" style="margin-top:10px">
         @csrf
         <div style="flex:1"><label for="nk{{ $i->id }}">Kriteria baru</label><input id="nk{{ $i->id }}" type="text" name="teks" style="width:100%"></div>
         <div style="flex:1"><label for="nb{{ $i->id }}">Bukti dukung</label><input id="nb{{ $i->id }}" type="text" name="bukti_dukung" style="width:100%"></div>
         <div><label for="nv{{ $i->id }}">Berlaku untuk</label><select id="nv{{ $i->id }}" name="berlaku_untuk"><option value="semua">Semua</option><option value="pusat">Pusat</option><option value="daerah">Daerah</option></select></div>
         <button class="btn p s" type="submit">Tambah kriteria</button>
        </form>
       @endunless
      </div>
     </details>
    @endforeach

    <form method="POST" action="{{ route('instrumen.indikator.store', $a) }}" class="fm" style="margin-top:10px">
     @csrf
     <div style="flex:1"><label for="ni{{ $a->id }}">Indikator baru pada aspek ini</label><input id="ni{{ $a->id }}" type="text" name="nama" style="width:100%"></div>
     <div><label for="nbw{{ $a->id }}">Bobot</label><input id="nbw{{ $a->id }}" type="number" step="0.01" name="bobot" value="{{ $level ? 100 : 1 }}" style="width:90px"></div>
     <button class="btn p s" type="submit">Tambah indikator</button>
    </form>
   </div>
  @endforeach

  <form method="POST" action="{{ route('instrumen.aspek.store', $d) }}" class="fm" style="margin-top:12px">
   @csrf
   <div style="flex:1"><label for="na{{ $d->id }}">Aspek baru pada domain ini</label><input id="na{{ $d->id }}" type="text" name="nama" style="width:100%"></div>
   <div><label for="nab{{ $d->id }}">Bobot (%)</label><input id="nab{{ $d->id }}" type="number" step="0.01" name="bobot" value="100" style="width:90px"></div>
   <button class="btn p s" type="submit">Tambah aspek</button>
  </form>
 </div>
@endforeach

<div class="card">
 <form method="POST" action="{{ route('instrumen.domain.store', $kerangka) }}" class="fm">
  @csrf
  <div style="flex:1"><label for="ndn">Domain baru</label><input id="ndn" type="text" name="nama" style="width:100%"></div>
  <div><label for="ndb">Bobot (%)</label><input id="ndb" type="number" step="0.01" name="bobot" value="100" style="width:90px"></div>
  <button class="btn p" type="submit">Tambah domain</button>
 </form>
</div>
@endsection
