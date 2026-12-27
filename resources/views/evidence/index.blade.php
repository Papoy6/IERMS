@extends('layouts.app')
@section('title', 'Evidence')
@section('heading', 'Evidence (bukti dukung)')
@section('content')
@include('partials.pilih-instansi')
<div class="card">
 <h2>Bukti dukung instansi</h2>
 <p class="muted" style="margin-top:0">Satu bukti dapat ditautkan ke banyak indikator, termasuk lintas kerangka, sehingga tidak perlu diunggah berulang.</p>
 <div class="tw"><table>
  <thead><tr><th>Judul</th><th>Jenis</th><th>Tertaut ke</th><th>Berkas</th><th></th></tr></thead>
  <tbody>
  @forelse ($evidences as $e)
   <tr>
    <td>{{ $e->judul }}@if ($e->keterangan)<span class="bk">{{ $e->keterangan }}</span>@endif</td>
    <td>{{ $e->jenis }}</td>
    <td>{{ $e->indikators->pluck('kode')->sort()->implode(', ') }}</td>
    <td>@if ($e->file_path)<a href="{{ route('evidence.unduh', $e) }}">{{ $e->file_nama }}</a>@else<span class="muted">hanya catatan</span>@endif</td>
    <td>
     <form method="POST" action="{{ route('evidence.destroy', $e) }}" onsubmit="return confirm('Hapus bukti ini?')">@csrf @method('DELETE')
      <button class="btn d s" type="submit">Hapus</button>
     </form>
    </td>
   </tr>
  @empty
   <tr><td colspan="5" class="muted">Belum ada bukti dukung untuk instansi ini.</td></tr>
  @endforelse
  </tbody></table></div>
</div>

<div class="card">
 <h2>Tambah bukti dukung</h2>
 <form method="POST" action="{{ route('evidence.store') }}" enctype="multipart/form-data">
  @csrf
  <input type="hidden" name="instansi_id" value="{{ $instansiId }}">
  <div class="fm">
   <div><label for="judul">Judul</label><input id="judul" type="text" name="judul" value="{{ old('judul') }}" size="34" required></div>
   <div><label for="jenis">Jenis</label>
    <select id="jenis" name="jenis">@foreach ($jenisBukti as $j)<option @selected(old('jenis') === $j)>{{ $j }}</option>@endforeach</select></div>
   <div><label for="berkas">Berkas (opsional, maks. 5 MB)</label><input id="berkas" type="file" name="berkas"></div>
  </div>
  <div style="margin-top:12px"><label class="lbl" for="keterangan">Keterangan</label><textarea id="keterangan" name="keterangan">{{ old('keterangan') }}</textarea></div>
  <div style="margin-top:12px">
   <label class="lbl" for="indikator_ids">Tautkan ke indikator (tahan Ctrl untuk memilih banyak)</label>
   <select id="indikator_ids" name="indikator_ids[]" multiple size="12" style="width:100%;max-width:760px" required>
    @foreach ($kerangkas as $k)
     @foreach ($k->domains as $d)
      @foreach ($d->aspeks as $a)
       <optgroup label="{{ $k->kode }} · {{ $a->nama }}">
        @foreach ($a->indikators as $i)
         <option value="{{ $i->id }}" @selected(in_array($i->id, (array) old('indikator_ids', [])))>{{ $i->kode }} {{ \Illuminate\Support\Str::limit($i->nama, 80) }}</option>
        @endforeach
       </optgroup>
      @endforeach
     @endforeach
    @endforeach
   </select>
  </div>
  <div class="acts"><button class="btn p" type="submit" @disabled(! $instansiId)>Simpan bukti</button></div>
 </form>
</div>
@endsection
