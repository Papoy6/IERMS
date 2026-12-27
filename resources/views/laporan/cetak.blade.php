<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan {{ $instansi->nama }}</title>
<style>
body{font:13px/1.5 "Segoe UI",Arial,sans-serif;color:#111;margin:30px}
h1{font-size:20px;margin:0 0 4px}.sub{color:#555;margin:0 0 18px}
table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:6px 8px;text-align:left}th{background:#e9eef2}
td.r,th.r{text-align:right}
.catatan{color:#555;font-size:12px;margin-top:14px}
button{margin-bottom:16px;padding:8px 14px;font:inherit;cursor:pointer}
@media print{button{display:none}body{margin:10mm}}
</style>
</head>
<body>
<button onclick="window.print()">Cetak atau simpan sebagai PDF</button>
<h1>Rapor evaluasi {{ $instansi->nama }}</h1>
<p class="sub">Dicetak {{ now()->format('d M Y H:i') }} · {{ ucfirst($instansi->jenis) }}</p>
<table>
 <thead><tr><th>Kerangka</th><th>Periode</th><th class="r">Indeks</th><th>Predikat</th><th class="r">Terverifikasi</th><th class="r">Gap</th><th>Status</th></tr></thead>
 <tbody>
 @forelse ($baris as $b)
  <tr><td>{{ $b['kerangka'] }}</td><td>{{ $b['periode'] }}</td><td class="r">{{ $b['indeks'] === '' ? '–' : $b['indeks'] }}</td><td>{{ $b['predikat'] ?: '–' }}</td><td class="r">{{ $b['disetujui'] }} / {{ $b['total'] }}</td><td class="r">{{ $b['gap'] }}</td><td>{{ $b['status'] }}</td></tr>
 @empty
  <tr><td colspan="7">Belum ada asesmen.</td></tr>
 @endforelse
 </tbody>
</table>
<p class="catatan">Indeks dihitung dari indikator yang disetujui Walidata di sistem pendampingan ini dan bukan nilai resmi hasil evaluasi.</p>
</body>
</html>
