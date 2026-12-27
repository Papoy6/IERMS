<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PilihInstansi;
use App\Models\Asesmen;
use App\Models\AuditLog;
use App\Models\Instansi;
use App\Models\Periode;
use App\Services\Scoring;
use App\Support\Tampil;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    use PilihInstansi;

    public function index(Request $r): View
    {
        [$daftarInstansi, $instansiId] = $this->instansiAktif($r);
        $tahun = $r->integer('tahun') ?: null;

        return view('laporan.index', [
            'daftarInstansi' => $daftarInstansi,
            'instansiId' => $instansiId,
            'tahun' => $tahun,
            'tahunList' => Periode::query()->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun'),
            'baris' => $this->baris($instansiId, $tahun),
        ]);
    }

    public function csv(Request $r)
    {
        [, $instansiId] = $this->instansiAktif($r);
        $baris = $this->baris($instansiId, $r->integer('tahun') ?: null);
        AuditLog::catat('laporan_diekspor', null, ['format' => 'csv', 'instansi_id' => $instansiId]);

        return response()->streamDownload(function () use ($baris) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['kerangka', 'periode', 'indeks', 'predikat', 'terverifikasi', 'total_indikator', 'gap', 'status'], ',', '"', '\\');
            foreach ($baris as $b) {
                fputcsv($out, [$b['kerangka'], $b['periode'], $b['indeks'], $b['predikat'], $b['disetujui'], $b['total'], $b['gap'], $b['status']], ',', '"', '\\');
            }
            fclose($out);
        }, 'laporan-instansi-'.$instansiId.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Berkas .xls berisi tabel HTML. Excel membukanya langsung tanpa paket tambahan. */
    public function xls(Request $r)
    {
        [, $instansiId] = $this->instansiAktif($r);
        $instansi = Instansi::findOrFail($instansiId);
        $html = view('laporan.xls', ['instansi' => $instansi, 'baris' => $this->baris($instansiId, $r->integer('tahun') ?: null)])->render();
        AuditLog::catat('laporan_diekspor', null, ['format' => 'xls', 'instansi_id' => $instansiId]);

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="laporan-instansi-'.$instansiId.'.xls"',
        ]);
    }

    /** Halaman siap cetak. Gunakan Cetak lalu pilih Simpan sebagai PDF di browser. */
    public function cetak(Request $r): View
    {
        [, $instansiId] = $this->instansiAktif($r);
        AuditLog::catat('laporan_diekspor', null, ['format' => 'cetak', 'instansi_id' => $instansiId]);

        return view('laporan.cetak', [
            'instansi' => Instansi::findOrFail($instansiId),
            'baris' => $this->baris($instansiId, $r->integer('tahun') ?: null),
        ]);
    }

    private function baris(int $instansiId, ?int $tahun): array
    {
        return Asesmen::with('periode.kerangka')
            ->where('instansi_id', $instansiId)
            ->when($tahun, fn ($q) => $q->whereHas('periode', fn ($p) => $p->where('tahun', $tahun)))
            ->get()
            ->map(function ($a) {
                $k = $a->periode->kerangka;

                return [
                    'kerangka' => $k->kode,
                    'periode' => $a->periode->nama,
                    'indeks' => $a->nilai_indeks === null ? '' : Tampil::indeks($a->nilai_indeks, $k->jenis_nilai),
                    'predikat' => $a->predikat ?? '',
                    'disetujui' => $a->jawabans()->where('status', 'disetujui')->count(),
                    'total' => Scoring::jumlahIndikator($k->id),
                    'gap' => Scoring::gaps($a)->count(),
                    'status' => $a->status,
                ];
            })->all();
    }
}
