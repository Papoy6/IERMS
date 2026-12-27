@if (auth()->user()->adalahAdmin())
 <form method="GET" class="card fm" style="margin-bottom:16px">
  <div><label for="instansi">Instansi</label>
   <select id="instansi" name="instansi" onchange="this.form.submit()">
    @foreach ($daftarInstansi as $i)
     <option value="{{ $i->id }}" @selected($i->id === $instansiId)>{{ $i->nama }}</option>
    @endforeach
   </select></div>
  <noscript><button class="btn" type="submit">Tampilkan</button></noscript>
 </form>
@elseif ($daftarInstansi->isEmpty())
 <div class="flash err">Akun Anda belum terhubung ke instansi. Hubungi Super Admin.</div>
@endif
