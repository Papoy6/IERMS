<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Dashboard') · IERMS</title>
<style>
:root{--bg:#eef3f6;--card:#fff;--ink:#12303d;--mute:#5f7783;--line:#dce6ea;--pri:#0f6b66;--soft:#dff1ee;--soft-t:#0f5c4a;--num:#124559;--warn:#fdeccd;--warn-t:#7a4d00;--bad:#b42318}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:14px/1.5 "Segoe UI",system-ui,-apple-system,Roboto,sans-serif}
a{color:var(--pri)}
.app{display:grid;grid-template-columns:240px minmax(0,1fr);height:100vh;overflow:hidden}
aside{background:linear-gradient(180deg,#0f4c5c,#16354e);color:#e6f0f3;padding:18px 14px;display:flex;flex-direction:column;height:100vh;overflow-y:auto;overscroll-behavior:contain}
.brand{display:flex;gap:12px;align-items:center;padding:4px 8px 20px}
.logo{width:34px;height:34px;border-radius:9px;background:#3cc9b0;color:#0b3a35;font-weight:700;display:grid;place-items:center;font-size:.85rem}
.brand b{font-size:1.15rem;display:block;line-height:1.1}.brand span{font-size:.72rem;opacity:.8}
nav a{display:block;padding:10px 12px;border-radius:8px;color:inherit;text-decoration:none;border-left:3px solid transparent}
nav a:hover{background:rgba(255,255,255,.08)}
nav a.on{background:#1f6f7a;border-left-color:#7ce3d0}
nav .sep{font-size:.68rem;letter-spacing:.12em;opacity:.55;padding:12px 12px 4px;text-transform:uppercase}
.sbf{margin-top:auto;padding:14px 8px 0;border-top:1px solid rgba(255,255,255,.15);font-size:.75rem}
.sbf b{display:block;font-size:.85rem}
.sbf button{margin-top:10px;background:rgba(255,255,255,.12);color:#fff;border:0;border-radius:7px;padding:8px 12px;cursor:pointer;font:inherit;width:100%}
.main{min-width:0;height:100vh;overflow-y:auto;overscroll-behavior:contain}
.top{background:var(--card);border-bottom:1px solid var(--line);padding:16px 28px}
.top h1{margin:0;font-size:1.5rem;line-height:1.25}
.content{padding:22px 28px 32px;max-width:1400px}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:18px;margin-bottom:16px}
.grid{display:grid;gap:16px;grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:16px}
.grid .card{margin:0}
.k small{display:block;color:var(--mute);font-weight:600}.k .v{font-size:2rem;font-weight:700;color:var(--num);line-height:1.3}
.chip{display:inline-block;background:var(--soft);color:var(--soft-t);padding:2px 10px;border-radius:999px;font-size:.72rem;font-weight:600;text-decoration:none}
.chip.w{background:var(--warn);color:var(--warn-t)}.chip.b{background:#fde7e4;color:var(--bad)}
table{border-collapse:collapse;width:100%}th,td{padding:9px 10px;text-align:left;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:.76rem;color:var(--mute)}td.r,th.r{text-align:right}
.tw{overflow-x:auto}
details{border:1px solid var(--line);border-radius:9px;margin-bottom:8px}
summary{cursor:pointer;padding:10px 12px}
.bd{padding:6px 14px 14px;border-top:1px solid var(--line)}
.bk{display:block;color:var(--mute);font-size:.78rem}
h2{margin:0 0 10px;font-size:1.1rem}h3{margin:16px 0 8px;font-size:.95rem;color:var(--num)}
.muted{color:var(--mute)}
.btn{display:inline-block;background:var(--soft);color:var(--soft-t);border:0;border-radius:7px;padding:8px 14px;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
.btn.p{background:var(--pri);color:#fff}.btn.o{background:#fff;border:1px solid var(--line);color:var(--pri)}.btn.s{padding:5px 10px;font-size:.78rem}
.btn.d{background:#fde7e4;color:var(--bad)}
input[type=text],input[type=number],input[type=date],select,textarea{border:1px solid #cdd9de;border-radius:7px;padding:8px 10px;font:inherit;background:#fff;color:var(--ink)}
textarea{width:100%;min-height:70px}
.fm{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end}
.fm label,.lbl{display:block;font-size:.76rem;font-weight:600;color:var(--mute);margin-bottom:3px}
.opt{display:flex;gap:10px;align-items:flex-start;padding:6px 0}.opt input{margin-top:4px}
.flash{border-radius:8px;padding:10px 14px;margin-bottom:14px}
.flash.ok{background:#e6f4f1;border:1px solid #bfe3dc}.flash.err{background:#fde7e4;border:1px solid #f5c2bb;color:var(--bad)}
.flash ul{margin:0;padding-left:18px}
.acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
.bar{height:8px;background:var(--line);border-radius:4px;overflow:hidden}.bar i{display:block;height:100%;background:var(--pri)}
@media (max-width:900px){.app{grid-template-columns:1fr;height:auto;overflow:visible}aside,.main{height:auto;overflow-y:visible}.grid{grid-template-columns:1fr 1fr}.top,.content{padding-left:14px;padding-right:14px}}
@media (max-width:520px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
@php
 $u = auth()->user();
 $grup = [
  'Utama' => [
   ['dashboard', 'Dashboard', 'dashboard', []],
   ['nasional.index', 'Dashboard Nasional', 'nasional.*', ['super_admin', 'admin_pusat', 'pimpinan']],
   ['profilinstansi.index', 'Profil Instansi', 'profilinstansi.*', ['super_admin', 'admin_pusat', 'walidata', 'pimpinan']],
  ],
  'Penilaian' => [
   ['kerangka.index', 'Kerangka', 'kerangka.*', []],
   ['domain.index', 'Kelola Domain', 'domain.*', ['super_admin', 'admin_pusat']],
   ['asesmen.index', 'Asesmen', 'asesmen.*', ['super_admin', 'produsen_data', 'walidata']],
   ['evidence.index', 'Evidence', 'evidence.*', ['super_admin', 'produsen_data', 'walidata']],
   ['review.index', 'Review dan Scoring', 'review.*', ['super_admin', 'walidata']],
   ['gap.index', 'Gap dan Tindakan', 'gap.*', []],
   ['laporan.index', 'Laporan', 'laporan.*', ['super_admin', 'admin_pusat', 'walidata', 'pimpinan']],
  ],
  'Komunikasi' => [
   ['notifikasi.index', 'Notifikasi', 'notifikasi.*', []],
   ['forum.index', 'Forum dan Helpdesk', 'forum.*', []],
   ['artikel.index', 'Pusat Pengetahuan', 'artikel.*', []],
  ],
  'Administrasi' => [
   ['pengguna.index', 'Pengguna dan Peran', 'pengguna.*', ['super_admin']],
   ['instansi.index', 'Instansi', 'instansi.*', ['super_admin']],
   ['periode.index', 'Periode Evaluasi', 'periode.*', ['super_admin']],
   ['audit.index', 'Audit Trail', 'audit.*', ['super_admin']],
  ],
 ];
 $baru = $u->jumlahNotifikasiBaru();
@endphp
<div class="app">
<aside>
 <div class="brand"><div class="logo">IE</div><div><b>IERMS</b><span>Ruang kerja pendampingan</span></div></div>
 <nav>
  @foreach ($grup as $judulGrup => $items)
   @php $tampil = array_filter($items, fn ($m) => empty($m[3]) || $u->punyaPeran(...$m[3])); @endphp
   @if (count($tampil) > 0)
    <div class="sep">{{ $judulGrup }}</div>
    @foreach ($tampil as [$rute, $label, $pola, $peran])
     <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'on' : '' }}">{{ $label }}@if ($rute === 'notifikasi.index' && $baru > 0) <span class="chip w">{{ $baru }}</span>@endif</a>
    @endforeach
   @endif
  @endforeach
 </nav>
 <div class="sbf">
  <b>{{ $u->name }}</b>
  {{ $u->role->nama }}@if ($u->instansi) · {{ $u->instansi->nama }}@endif
  <div style="margin-top:8px"><a href="{{ route('profil.edit') }}" style="color:#bfe3dc">Profil saya</a></div>
  <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form>
 </div>
</aside>
<div class="main">
 <div class="top"><h1>@yield('heading')</h1></div>
 <div class="content">
  @if (session('ok'))<div class="flash ok" role="status">{{ session('ok') }}</div>@endif
  @if (session('galat'))<div class="flash err" role="alert">{{ session('galat') }}</div>@endif
  @if ($errors->any())
   <div class="flash err" role="alert"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  @endif
  @yield('content')
 </div>
</div>
</div>
</body>
</html>
