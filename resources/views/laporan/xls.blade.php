<html>
<head><meta charset="UTF-8"></head>
<body>
<table border="1">
 <tr><td colspan="7"><b>Rapor evaluasi {{ $instansi->nama }}</b></td></tr>
 <tr><th>Kerangka</th><th>Periode</th><th>Indeks</th><th>Predikat</th><th>Terverifikasi</th><th>Total indikator</th><th>Gap</th></tr>
 @foreach ($baris as $b)
  <tr><td>{{ $b['kerangka'] }}</td><td>{{ $b['periode'] }}</td><td>{{ $b['indeks'] === '' ? '–' : $b['indeks'] }}</td><td>{{ $b['predikat'] }}</td><td>{{ $b['disetujui'] }}</td><td>{{ $b['total'] }}</td><td>{{ $b['gap'] }}</td></tr>
 @endforeach
</table>
</body>
</html>
