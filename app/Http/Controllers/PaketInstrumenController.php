<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Domain;
use App\Models\Kerangka;
use App\Models\PaketInstrumen;
use App\Services\Instrumen;
use App\Services\PaketInstrumenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;

class PaketInstrumenController extends Controller
{
    // ═══════════════════════════════════════════════
    // DAFTAR PAKET PER KERANGKA
    // ═══════════════════════════════════════════════

    public function index(Kerangka $kerangka): View
    {
        $pakets = PaketInstrumen::where('kerangka_id', $kerangka->id)
            ->withCount([
                'domains',
                'periodes',
            ])
            ->orderByDesc('tahun')
            ->get()
            ->map(function ($p) {
                $p->jumlah_indikator = $p->jumlahIndikator();
                return $p;
            });

        return view('instrumen.paket', compact('kerangka', 'pakets'));
    }

    // ═══════════════════════════════════════════════
    // BUAT PAKET BARU (MANUAL / KLONING)
    // ═══════════════════════════════════════════════

    public function store(Request $r, Kerangka $kerangka): RedirectResponse
    {
        $data = $r->validate([
            'tahun'  => ['required', 'integer', 'between:2020,2100'],
            'nama'   => ['nullable', 'string', 'max:100'],
            'kloning_dari' => ['nullable', 'exists:paket_instrumens,id'],
        ], [
            'tahun.unique' => 'Paket untuk tahun ini sudah ada.',
        ]);

        // Cek unik tahun
        if (PaketInstrumen::where('kerangka_id', $kerangka->id)->where('tahun', $data['tahun'])->exists()) {
            return back()->with('galat', "Paket tahun {$data['tahun']} untuk kerangka {$kerangka->kode} sudah ada.");
        }

        $paket = PaketInstrumen::create([
            'kerangka_id' => $kerangka->id,
            'tahun'       => $data['tahun'],
            'nama'        => $data['nama'] ?: ($kerangka->kode . ' ' . $data['tahun']),
            'status'      => 'draft',
            'sumber'      => 'manual',
            'dibuat_oleh' => $r->user()->id,
        ]);

        // Kloning dari paket lain?
        if (! empty($data['kloning_dari'])) {
            $sumber = PaketInstrumen::findOrFail($data['kloning_dari']);
            abort_unless($sumber->kerangka_id == $kerangka->id, 422, 'Paket sumber bukan untuk kerangka ini.');
            PaketInstrumenService::kloningDari($sumber, $paket);
        }

        $paket->hash = $paket->hitungHash();
        $paket->save();

        AuditLog::catat('paket_instrumen_dibuat', $paket, ['tahun' => $data['tahun']]);

        return redirect()->route('instrumen.paket.edit', [$kerangka, $paket])
            ->with('ok', "Paket {$paket->nama} dibuat.");
    }

    // ═══════════════════════════════════════════════
    // EDIT PAKET (KELOLA DOMAIN dalam konteks paket)
    // ═══════════════════════════════════════════════

    public function edit(Kerangka $kerangka, PaketInstrumen $paket): View
    {
        abort_unless($paket->kerangka_id == $kerangka->id, 404);
        $paket->load('domains.aspeks.indikators.kriterias');
        $terkunci = Instrumen::adaJawabanPaket($paket);
        $statusSyarat = Instrumen::cekSyaratBobot($paket);

        return view('instrumen.edit-paket', compact('kerangka', 'paket', 'terkunci', 'statusSyarat'));
    }

    // ═══════════════════════════════════════════════
    // AKTIFKAN PAKET
    // ═══════════════════════════════════════════════

    public function aktifkan(Request $r, Kerangka $kerangka, PaketInstrumen $paket): RedirectResponse
    {
        abort_unless($paket->kerangka_id == $kerangka->id, 404);

        $cek = Instrumen::cekSyaratBobot($paket);
        if (! $cek['memenuhi_syarat']) {
            $rincian = implode("\n• ", $cek['alasan']);
            return back()->with('galat', "Paket {$paket->nama} tidak dapat diaktifkan karena jumlah bobot masih kurang dari nilai yang dibutuhkan:\n• {$rincian}");
        }

        PaketInstrumenService::aktifkan($paket);
        AuditLog::catat('paket_instrumen_diaktifkan', $paket);

        return back()->with('ok', "Paket {$paket->nama} diaktifkan.");
    }

    // ═══════════════════════════════════════════════
    // HAPUS PAKET
    // ═══════════════════════════════════════════════

    public function destroy(Kerangka $kerangka, PaketInstrumen $paket): RedirectResponse
    {
        abort_unless($paket->kerangka_id == $kerangka->id, 404);

        if (Instrumen::adaJawabanPaket($paket)) {
            return back()->with('galat', 'Paket tidak dapat dihapus karena sudah dipakai pada asesmen.');
        }
        if ($paket->periodes()->exists()) {
            return back()->with('galat', 'Paket tidak dapat dihapus karena terikat pada periode aktif.');
        }

        AuditLog::catat('paket_instrumen_dihapus', $paket, ['nama' => $paket->nama]);
        $paket->delete();

        return redirect()->route('instrumen.paket.index', $kerangka)->with('ok', 'Paket dihapus.');
    }

    // ═══════════════════════════════════════════════
    // IMPORT DARI EXCEL
    // ═══════════════════════════════════════════════

    public function importForm(Kerangka $kerangka, PaketInstrumen $paket): View
    {
        abort_unless($paket->kerangka_id == $kerangka->id, 404);
        return view('instrumen.import', compact('kerangka', 'paket'));
    }

    public function import(Request $r, Kerangka $kerangka, PaketInstrumen $paket): RedirectResponse
    {
        abort_unless($paket->kerangka_id == $kerangka->id, 404);

        $r->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'mode' => ['required', 'in:tambah,ganti'],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes'    => 'File harus berformat .xlsx, .xls, atau .csv.',
        ]);

        $file = $r->file('file');
        $ext  = strtolower($file->getClientOriginalExtension());

        try {
            if ($ext === 'csv') {
                $baris = $this->bacaCsv($file->getRealPath());
            } else {
                $baris = $this->bacaExcel($file->getRealPath());
            }
        } catch (\Throwable $e) {
            return back()->with('galat', 'Gagal membaca file: ' . $e->getMessage());
        }

        if (empty($baris)) {
            return back()->with('galat', 'File kosong atau format tidak dikenali.');
        }

        // Mode ganti: bersihkan domain lama yang belum dipakai asesmen
        if ($r->input('mode') === 'ganti') {
            if (Instrumen::adaJawabanPaket($paket)) {
                return back()->with('galat', 'Mode "ganti" tidak bisa dipakai karena paket ini sudah ada jawaban asesmen. Gunakan mode "tambah".');
            }
            // Hapus semua domain paket ini (cascade ke aspek → indikator → kriteria)
            Domain::where('paket_instrumen_id', $paket->id)->delete();
        }

        $hasil = PaketInstrumenService::importDariExcel($baris, $paket, $kerangka);

        if (! empty($hasil['errors'])) {
            $pesan = implode('; ', array_slice($hasil['errors'], 0, 5));
            if (count($hasil['errors']) > 5) {
                $pesan .= ' ... dan ' . (count($hasil['errors']) - 5) . ' error lainnya.';
            }
            return back()->with('galat', $pesan);
        }

        AuditLog::catat('paket_instrumen_diimport', $paket, [
            'sukses' => $hasil['sukses'],
            'mode'   => $r->input('mode'),
        ]);

        return redirect()->route('instrumen.paket.edit', [$kerangka, $paket])
            ->with('ok', "{$hasil['sukses']} baris berhasil diimport ke paket {$paket->nama}.");
    }

    // ═══════════════════════════════════════════════
    // UNDUH TEMPLATE EXCEL
    // ═══════════════════════════════════════════════

    public function template(Request $r, Kerangka $kerangka)
    {
        $kode = strtolower($kerangka->kode);
        $format = $r->query('format', 'xlsx');

        $fileXlsx = public_path("instrumen-{$kode}.xlsx");
        $fileCsv  = public_path("instrumen-{$kode}.csv");

        if ($format === 'xlsx' && file_exists($fileXlsx)) {
            return response()->download($fileXlsx, "instrumen-{$kerangka->kode}.xlsx");
        }

        if ($format === 'csv' && file_exists($fileCsv)) {
            return response()->download($fileCsv, "instrumen-{$kerangka->kode}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        if (file_exists($fileXlsx)) {
            return response()->download($fileXlsx, "instrumen-{$kerangka->kode}.xlsx");
        }

        $isLevel = $kerangka->jenis_nilai === 'level';

        $headers = $isLevel
            ? ['domain_kode','domain_nama','domain_bobot','aspek_kode','aspek_nama','aspek_bobot',
               'indikator_kode','indikator_nama','indikator_bobot',
               'tingkat_1','tingkat_2','tingkat_3','tingkat_4','tingkat_5']
            : ['domain_kode','domain_nama','domain_bobot','aspek_kode','aspek_nama','aspek_bobot',
               'indikator_kode','indikator_nama','indikator_bobot',
               'kriteria','bukti_dukung','berlaku_untuk'];

        $contoh = $isLevel
            ? ['A','Tata Kelola Data','30','A1','Kebijakan','50','E1','Kebijakan data sektoral','100',
               'Belum ada kebijakan','Ada kebijakan tapi tidak operasional','Kebijakan operasional',
               'Kebijakan terimplementasi','Kebijakan terevaluasi']
            : ['A','Tata Kelola Data','30','A1','Kebijakan','50','S1','Kebijakan data sektoral','5',
               'Sudah ada peraturan terkait satu data','Perda/SK Kepala Daerah','semua'];

        return response()->streamDownload(function () use ($headers, $contoh) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, $contoh);
            fclose($out);
        }, 'template-instrumen-' . $kerangka->kode . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ═══════════════════════════════════════════════
    // HELPER: Parsing file
    // ═══════════════════════════════════════════════

    private function normalisasiHeader(array $rawHeader): array
    {
        $map = [
            'domain_kode'      => ['domain_kode', 'kode_domain', 'domain_kd', 'kd_domain', 'kodedomain', 'domain_code', 'domain_id'],
            'domain_nama'      => ['domain_nama', 'nama_domain', 'domain_name', 'namadomain', 'domain_deskripsi', 'deskripsi_domain'],
            'domain_bobot'     => ['domain_bobot', 'bobot_domain', 'bobotdomain', 'domain_weight', 'bobot_d'],
            'aspek_kode'       => ['aspek_kode', 'kode_aspek', 'aspek_kd', 'kd_aspek', 'kodeaspek', 'aspek_code', 'aspek_id'],
            'aspek_nama'       => ['aspek_nama', 'nama_aspek', 'aspek_name', 'namaaspek', 'deskripsi_aspek'],
            'aspek_bobot'      => ['aspek_bobot', 'bobot_aspek', 'bobotaspek', 'aspek_weight', 'bobot_a'],
            'indikator_kode'   => ['indikator_kode', 'kode_indikator', 'id_indikator', 'indikator_kd', 'kd_indikator', 'id', 'kode', 'no_indikator'],
            'indikator_nama'   => ['indikator_nama', 'nama_indikator', 'namaindikator', 'indikator', 'nama', 'indikator_deskripsi'],
            'indikator_bobot'  => ['indikator_bobot', 'bobot_indikator', 'bobotindikator', 'bobot', 'weight', 'bobot_i'],
            'tingkat_1'        => ['tingkat_1', 'tingkat1', 'level_1', 'level1', 't1', 'tk_1', 'level_1_deskripsi'],
            'tingkat_2'        => ['tingkat_2', 'tingkat2', 'level_2', 'level2', 't2', 'tk_2', 'level_2_deskripsi'],
            'tingkat_3'        => ['tingkat_3', 'tingkat3', 'level_3', 'level3', 't3', 'tk_3', 'level_3_deskripsi'],
            'tingkat_4'        => ['tingkat_4', 'tingkat4', 'level_4', 'level4', 't4', 'tk_4', 'level_4_deskripsi'],
            'tingkat_5'        => ['tingkat_5', 'tingkat5', 'level_5', 'level5', 't5', 'tk_5', 'level_5_deskripsi'],
            'kriteria'         => ['kriteria', 'kriteria_penilaian', 'kriteria_teks', 'deskripsi_kriteria', 'teks', 'pertanyaan'],
            'bukti_dukung'     => ['bukti_dukung', 'bukti', 'bukti_dukung_diminta', 'dokumen_bukti', 'buktidukung', 'evidence'],
            'berlaku_untuk'    => ['berlaku_untuk', 'berlaku', 'cakupan', 'berlakuuntuk', 'lingkup', 'target'],
        ];

        $aliasLookup = [];
        foreach ($map as $standard => $aliases) {
            foreach ($aliases as $alias) {
                $aliasLookup[$alias] = $standard;
            }
        }

        $normalized = [];
        foreach ($rawHeader as $idx => $col) {
            if ($col === null) {
                $normalized[$idx] = 'col_' . $idx;
                continue;
            }
            // Bersihkan karakter non-ASCII, UTF-8 BOM, dan spasi berlebih
            $colStr = preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/', '', (string) $col);
            $clean = strtolower(trim($colStr));
            $clean = str_replace([' ', '-', '.'], '_', $clean);
            $clean = preg_replace('/_+/', '_', $clean);

            $normalized[$idx] = $aliasLookup[$clean] ?? $clean;
        }

        return $normalized;
    }

    private function bacaExcel(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows  = $sheet->toArray(null, true, true, false);

        if (empty($rows)) {
            return [];
        }

        // Cari baris header: periksa baris 0 s/d 5
        $headerRowIdx = 0;
        foreach (array_slice($rows, 0, 5, true) as $rIdx => $r) {
            $joined = strtolower(implode(' ', array_filter(array_map('strval', $r))));
            if (str_contains($joined, 'domain') || str_contains($joined, 'indikator') || str_contains($joined, 'aspek')) {
                $headerRowIdx = $rIdx;
                break;
            }
        }

        $header = $this->normalisasiHeader($rows[$headerRowIdx]);
        $result = [];

        for ($i = $headerRowIdx + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            // Skip baris kosong
            if (empty(array_filter($row, fn ($v) => $v !== null && trim((string)$v) !== ''))) {
                continue;
            }
            $result[] = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
        }

        return $result;
    }

    private function bacaCsv(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            return [];
        }

        // Hapus UTF-8 BOM jika ada
        $bom = pack('H*', 'EFBBBF');
        $content = preg_replace("/^$bom/", '', $content);

        // Deteksi delimiter
        $lines = explode("\n", str_replace("\r\n", "\n", $content));
        $firstLine = trim($lines[0] ?? '');
        $delimiters = [',', ';', "\t", '|'];
        $counts = [];
        foreach ($delimiters as $d) {
            $counts[$d] = substr_count($firstLine, $d);
        }
        arsort($counts);
        $delimiter = key($counts) ?: ',';

        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $header = null;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (empty(array_filter($row, fn ($v) => $v !== null && trim((string)$v) !== ''))) {
                continue;
            }
            $joined = strtolower(implode(' ', array_filter(array_map('strval', $row))));
            if (str_contains($joined, 'domain') || str_contains($joined, 'indikator') || str_contains($joined, 'aspek') || $header === null) {
                $header = $this->normalisasiHeader($row);
                break;
            }
        }

        if (! $header) {
            fclose($handle);
            return [];
        }

        $result = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (empty(array_filter($row, fn ($v) => $v !== null && trim((string)$v) !== ''))) {
                continue;
            }
            $result[] = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
        }

        fclose($handle);
        return $result;
    }
}
