<?php

namespace Database\Seeders;

use App\Models\Kerangka;
use Illuminate\Database\Seeder;

/**
 * Memuat instrumen dari database/data/instrumen.json (hasil olahan berkas CSV EPSS dan SDI):
 * domain -> aspek -> indikator -> kriteria, lengkap dengan bobot dan bukti dukung.
 * Bhumandala dan PEMDI dibuat sebagai kerangka kosong sampai instrumennya tersedia.
 */
class KerangkaSeeder extends Seeder
{
    public function run(): void
    {
        $kerangkas = [
            ['EPSS', 'Evaluasi Penyelenggaraan Statistik Sektoral', 'level', 5, true],
            ['SDI', 'Satu Data Indonesia', 'persen', 100, true],
            ['BHUMANDALA', 'Tata Kelola Informasi Geospasial', 'level', 5, false],
            ['PEMDI', 'Indeks Pemerintah Digital', 'level', 5, false],
        ];

        foreach ($kerangkas as [$kode, $nama, $jenis, $skala, $aktif]) {
            Kerangka::updateOrCreate(['kode' => $kode], [
                'nama' => $nama, 'jenis_nilai' => $jenis, 'skala_maks' => $skala, 'aktif' => $aktif,
            ]);
        }

        $this->predikat('EPSS', [
            ['Memuaskan', 4.2, true], ['Sangat Baik', 3.5, true], ['Baik', 2.6, true], ['Cukup', 1.8, true], ['Kurang', null, true],
        ]);
        $this->predikat('SDI', [
            ['Sangat Baik', 90, false], ['Baik', 70, false], ['Cukup', 50, false], ['Kurang', 30, false], ['Sangat Kurang', null, true],
        ]);

        $items = collect(json_decode(
            file_get_contents(database_path('data/instrumen.json')), true, 512, JSON_THROW_ON_ERROR
        ));

        foreach (['EPSS', 'SDI'] as $kode) {
            $this->muat(Kerangka::where('kode', $kode)->firstOrFail(), $items->where('fw', $kode)->values()->all());
        }
    }

    private function predikat(string $kode, array $rows): void
    {
        $kerangka = Kerangka::where('kode', $kode)->firstOrFail();
        $kerangka->predikats()->delete();
        foreach ($rows as $i => [$label, $batas, $inklusif]) {
            $kerangka->predikats()->create([
                'label' => $label, 'batas_bawah' => $batas, 'inklusif' => $inklusif, 'urutan' => $i + 1,
            ]);
        }
    }

    private function muat(Kerangka $kerangka, array $items): void
    {
        $kerangka->domains()->delete();   // aman dijalankan ulang, anak-anaknya ikut terhapus (cascade)

        $paket = \App\Models\PaketInstrumen::updateOrCreate(
            ['kerangka_id' => $kerangka->id, 'tahun' => 2026],
            ['nama' => $kerangka->kode . ' 2026 (Baseline)', 'status' => 'aktif', 'sumber' => 'manual']
        );

        $domain = $aspek = null;
        $di = -1;
        $ai = 0;

        foreach ($items as $it) {
            if (! $domain || $domain->nama !== $it['d']) {
                $di++;
                $ai = 0;
                $aspek = null;
                $domain = $kerangka->domains()->create([
                    'paket_instrumen_id' => $paket->id,
                    'kode' => chr(65 + $di), 'nama' => $it['d'], 'bobot' => $it['dw'], 'urutan' => $di + 1,
                ]);
            }
            if (! $aspek || $aspek->nama !== $it['a']) {
                $ai++;
                $aspek = $domain->aspeks()->create([
                    'kode' => $domain->kode.$ai, 'nama' => $it['a'], 'bobot' => $it['aw'], 'urutan' => $ai,
                ]);
            }

            $indikator = $aspek->indikators()->create([
                'kode' => $it['id'], 'nomor' => $it['no'], 'nama' => $it['n'],
                'bobot' => $it['w'], 'bobot_efektif' => $it['e'],
            ]);

            $nKr = count($it['kr']);
            foreach ($it['kr'] as $j => $kr) {
                if ($it['k'] === 'level') {
                    $indikator->kriterias()->create([
                        'urutan'        => $j + 1,
                        'level'         => $j + 1,
                        'bobot'         => round((float) $it['w'] / 5, 4),
                        'teks'          => $kr,
                        'berlaku_untuk' => 'semua',
                    ]);
                } else {
                    $indikator->kriterias()->create([
                        'urutan'        => $j + 1,
                        'bobot'         => round((float) $it['w'] / max(1, $nKr), 4),
                        'teks'          => $kr['t'],
                        'bukti_dukung'  => $kr['b'] ?: null,
                        'berlaku_untuk' => $kr['g'] ? strtolower($kr['g']) : 'semua',
                    ]);
                }
            }
        }

        \App\Services\Instrumen::hitungUlangPaket($paket);
        $paket->hash = $paket->hitungHash();
        $paket->save();
    }
}
