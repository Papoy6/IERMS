<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\Indikator;
use App\Models\Kerangka;
use App\Models\PaketInstrumen;
use App\Models\Periode;
use Illuminate\Support\Facades\DB;

class PaketInstrumenService
{
    /**
     * Buat atau dapatkan paket instrumen untuk tahun tertentu.
     * Jika konten tidak berubah dari paket terakhir, kembalikan paket lama (tidak buat baru).
     * Jika berubah, kloning paket lama lalu terapkan perubahan baru.
     *
     * @return array{paket: PaketInstrumen, baru: bool}
     */
    public static function buatAtauDapatkan(Kerangka $kerangka, int $tahun, int $userId): array
    {
        // Sudah ada paket untuk tahun ini?
        $existing = PaketInstrumen::where('kerangka_id', $kerangka->id)
            ->where('tahun', $tahun)
            ->first();

        if ($existing) {
            return ['paket' => $existing, 'baru' => false];
        }

        // Ambil paket terakhir yang aktif
        $paketTerakhir = PaketInstrumen::where('kerangka_id', $kerangka->id)
            ->where('status', 'aktif')
            ->orderByDesc('tahun')
            ->first();

        if (! $paketTerakhir) {
            // Belum ada paket sama sekali: buat paket baru kosong
            $paket = PaketInstrumen::create([
                'kerangka_id' => $kerangka->id,
                'tahun'       => $tahun,
                'nama'        => $kerangka->kode . ' ' . $tahun,
                'status'      => 'draft',
                'sumber'      => 'manual',
                'dibuat_oleh' => $userId,
            ]);

            // Migrasikan domain "live" lama (paket_instrumen_id = null) ke paket ini jika ada
            Domain::where('kerangka_id', $kerangka->id)
                ->whereNull('paket_instrumen_id')
                ->update(['paket_instrumen_id' => $paket->id]);

            $paket->hash = $paket->hitungHash();
            $paket->save();

            return ['paket' => $paket, 'baru' => true];
        }

        // Hitung hash domain live saat ini (dari paket terakhir)
        $hashSekarang = $paketTerakhir->hitungHash();

        if ($hashSekarang === $paketTerakhir->hash) {
            // Konten SAMA → buat paket baru yang menunjuk ke domain yang sama
            // Namun karena domain sudah terikat ke paket lama, kita cukup
            // membuat referensi alias (kloning ringan = paket baru dgn hash sama,
            // dan kloning domain-nya agar independen).
            // Dalam implementasi ini: reuse paket lama untuk tahun baru.
            $paket = PaketInstrumen::create([
                'kerangka_id' => $kerangka->id,
                'tahun'       => $tahun,
                'nama'        => $kerangka->kode . ' ' . $tahun . ' (sama dengan ' . $paketTerakhir->tahun . ')',
                'hash'        => $paketTerakhir->hash,
                'status'      => 'aktif',
                'sumber'      => 'kloning',
                'dibuat_oleh' => $userId,
            ]);

            // Kloning domain dari paket lama
            self::kloningDari($paketTerakhir, $paket);

            return ['paket' => $paket, 'baru' => false];
        }

        // Konten BERBEDA → buat paket baru dengan kloning dari paket lama
        $paket = PaketInstrumen::create([
            'kerangka_id' => $kerangka->id,
            'tahun'       => $tahun,
            'nama'        => $kerangka->kode . ' ' . $tahun,
            'status'      => 'draft',
            'sumber'      => 'manual',
            'dibuat_oleh' => $userId,
        ]);

        self::kloningDari($paketTerakhir, $paket);

        $paket->hash = $paket->hitungHash();
        $paket->save();

        return ['paket' => $paket, 'baru' => true];
    }

    /** Kloning seluruh domain → aspek → indikator → kriteria dari paket sumber ke tujuan. */
    public static function kloningDari(PaketInstrumen $dari, PaketInstrumen $ke): void
    {
        $dari->load('domains.aspeks.indikators.kriterias');

        foreach ($dari->domains as $d) {
            $domainBaru = $ke->domains()->create([
                'kerangka_id' => $ke->kerangka_id,
                'kode'        => $d->kode,
                'nama'        => $d->nama,
                'bobot'       => $d->bobot,
                'urutan'      => $d->urutan,
            ]);

            foreach ($d->aspeks as $a) {
                $aspekBaru = $domainBaru->aspeks()->create([
                    'kode'   => $a->kode,
                    'nama'   => $a->nama,
                    'bobot'  => $a->bobot,
                    'urutan' => $a->urutan,
                ]);

                foreach ($a->indikators as $i) {
                    $indBaru = $aspekBaru->indikators()->create([
                        'kode'          => $i->kode,
                        'nomor'         => $i->nomor,
                        'nama'          => $i->nama,
                        'bobot'         => $i->bobot,
                        'bobot_efektif' => $i->bobot_efektif,
                    ]);

                    foreach ($i->kriterias as $k) {
                        $indBaru->kriterias()->create([
                            'urutan'        => $k->urutan,
                            'level'         => $k->level,
                            'bobot'         => $k->bobot,
                            'teks'          => $k->teks,
                            'bukti_dukung'  => $k->bukti_dukung,
                            'berlaku_untuk' => $k->berlaku_untuk,
                        ]);
                    }
                }
            }
        }

        // Hitung ulang bobot efektif setelah kloning
        Instrumen::hitungUlang($ke->kerangka);
    }

    /**
     * Import instrumen dari array baris Excel/CSV.
     * Format baris: ['domain_kode','domain_nama','domain_bobot','aspek_kode','aspek_nama',
     *   'aspek_bobot','indikator_kode','indikator_nama','indikator_bobot', ...kriteria...]
     *
     * @param  array  $baris     Array of associative rows dari Excel
     * @param  PaketInstrumen  $paket   Target paket
     * @param  Kerangka  $kerangka
     * @return array{sukses: int, errors: string[]}
     */
    public static function importDariExcel(array $baris, PaketInstrumen $paket, Kerangka $kerangka): array
    {
        $errors = [];
        $sukses = 0;
        $isLevel = $kerangka->jenis_nilai === 'level';

        if (empty($baris)) {
            return ['sukses' => 0, 'errors' => ['File Excel/CSV tidak memiliki data atau baris kosong.']];
        }

        // Cek keberadaan kolom wajib
        $sample = $baris[0];
        $kolomWajib = ['domain_kode', 'aspek_kode', 'indikator_kode'];
        $kurang = array_filter($kolomWajib, fn ($k) => ! array_key_exists($k, $sample));
        if (! empty($kurang)) {
            $ada = implode(', ', array_keys($sample));
            return [
                'sukses' => 0,
                'errors' => [
                    "Kolom wajib tidak ditemukan: " . implode(', ', $kurang) . ". Kolom yang terdeteksi: [{$ada}]. Pastikan nama kolom sesuai template atau unduh template resmi."
                ]
            ];
        }

        // Bersihkan baris yang kosong indikatornya
        $baris = array_values(array_filter($baris, fn ($b) => ! empty(trim((string) ($b['indikator_kode'] ?? '')))));

        if ($isLevel) {
            // Pada kerangka level (EPSS): 1 baris = 1 indikator. Kode indikator tidak boleh muncul lebih dari 1 kali.
            $kodeList = array_map(fn ($b) => strtoupper(trim((string) $b['indikator_kode'])), $baris);
            $duplikat = array_filter(array_count_values($kodeList), fn ($c) => $c > 1);
            foreach (array_keys($duplikat) as $kode) {
                $errors[] = "Duplikat kode indikator '{$kode}' dalam file Excel.";
            }
        }

        // Validasi duplikat dengan data yang sudah ada di paket ini
        $existingKode = Indikator::whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paket->id))
            ->pluck('kode')
            ->map(fn ($k) => strtoupper($k))
            ->all();

        $seenInFile = [];
        foreach ($baris as $no => $b) {
            $kode = strtoupper(trim((string) ($b['indikator_kode'] ?? '')));
            if ($kode !== '' && in_array($kode, $existingKode, true) && ! in_array($kode, $seenInFile, true)) {
                $errors[] = "Baris " . ($no + 2) . ": Kode indikator '{$kode}' sudah ada di paket ini.";
            }
            $seenInFile[] = $kode;
        }

        if (! empty($errors)) {
            return ['sukses' => 0, 'errors' => $errors];
        }

        // Proses import dalam satu transaksi
        DB::transaction(function () use ($baris, $paket, $kerangka, $isLevel, &$sukses) {
            $domain = $aspek = null;
            $domainKodeSaat = $aspekKodeSaat = null;
            $indikator = null;
            $indikatorKodeSaat = null;
            $di = $paket->domains()->max('urutan') ?? 0;
            $ai = 0;

            foreach ($baris as $b) {
                $domainKode = strtoupper(trim((string) ($b['domain_kode'] ?? '')));
                $aspekKode  = strtoupper(trim((string) ($b['aspek_kode'] ?? '')));
                $indKode    = strtoupper(trim((string) ($b['indikator_kode'] ?? '')));

                if (empty($domainKode) || empty($indKode)) {
                    continue;
                }

                $domainNama  = trim((string) ($b['domain_nama'] ?? "Domain {$domainKode}"));
                $domainBobot = isset($b['domain_bobot']) && is_numeric($b['domain_bobot']) ? (float) $b['domain_bobot'] : 20.0;
                $aspekNama   = trim((string) ($b['aspek_nama'] ?? "Aspek {$aspekKode}"));
                $aspekBobot  = isset($b['aspek_bobot']) && is_numeric($b['aspek_bobot']) ? (float) $b['aspek_bobot'] : 50.0;
                $indNama     = trim((string) ($b['indikator_nama'] ?? "Indikator {$indKode}"));
                $indBobot    = isset($b['indikator_bobot']) && is_numeric($b['indikator_bobot']) ? (float) $b['indikator_bobot'] : ($isLevel ? 100.0 : 5.0);

                // Domain baru?
                if ($domainKodeSaat !== $domainKode) {
                    $di++;
                    $ai = 0;
                    $domainKodeSaat = $domainKode;
                    $aspekKodeSaat = null;
                    $indikatorKodeSaat = null;

                    $domain = $paket->domains()->updateOrCreate(
                        ['kode' => $domainKode],
                        [
                            'kerangka_id' => $kerangka->id,
                            'nama'   => $domainNama,
                            'bobot'  => $domainBobot,
                            'urutan' => $di,
                        ]
                    );
                }

                // Aspek baru?
                if ($aspekKodeSaat !== $aspekKode) {
                    $ai++;
                    $aspekKodeSaat = $aspekKode;
                    $indikatorKodeSaat = null;

                    $aspek = $domain->aspeks()->updateOrCreate(
                        ['kode' => $aspekKode],
                        [
                            'nama'   => $aspekNama,
                            'bobot'  => $aspekBobot,
                            'urutan' => $ai,
                        ]
                    );
                }

                if ($isLevel) {
                    // EPSS: 1 baris = 1 indikator dengan 5 level
                    $nomor = (int) Indikator::whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paket->id))
                        ->max('nomor') + 1;

                    $indikator = $aspek->indikators()->create([
                        'kode'          => $indKode,
                        'nomor'         => $nomor,
                        'nama'          => $indNama,
                        'bobot'         => $indBobot,
                        'bobot_efektif' => 0,
                    ]);

                    $bobotTingkat = round((float) $indikator->bobot / 5, 4);
                    for ($lv = 1; $lv <= 5; $lv++) {
                        $indikator->kriterias()->create([
                            'urutan'        => $lv,
                            'level'         => $lv,
                            'bobot'         => $bobotTingkat,
                            'teks'          => trim((string) ($b['tingkat_' . $lv] ?? "Tingkat {$lv}: (isi deskripsi)")),
                            'berlaku_untuk' => 'semua',
                        ]);
                    }

                    $sukses++;
                } else {
                    // SDI: satu indikator bisa memiliki beberapa baris kriteria
                    if ($indikatorKodeSaat !== $indKode) {
                        $indikatorKodeSaat = $indKode;
                        $nomor = (int) Indikator::whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paket->id))
                            ->max('nomor') + 1;

                        $indikator = $aspek->indikators()->firstOrCreate(
                            ['kode' => $indKode],
                            [
                                'nomor'         => $nomor,
                                'nama'          => $indNama,
                                'bobot'         => $indBobot,
                                'bobot_efektif' => $indBobot,
                            ]
                        );
                        $sukses++;
                    }

                    $urutan = (int) $indikator->kriterias()->max('urutan') + 1;
                    $teks = trim((string) ($b['kriteria'] ?? ''));
                    $bobotKr = isset($b['kriteria_bobot']) && is_numeric($b['kriteria_bobot'])
                        ? (float) $b['kriteria_bobot']
                        : (isset($b['bobot_kriteria']) && is_numeric($b['bobot_kriteria']) ? (float) $b['bobot_kriteria'] : null);

                    if ($teks) {
                        $indikator->kriterias()->create([
                            'urutan'        => $urutan,
                            'bobot'         => $bobotKr,
                            'teks'          => $teks,
                            'bukti_dukung'  => trim((string) ($b['bukti_dukung'] ?? '')) ?: null,
                            'berlaku_untuk' => in_array(strtolower((string) ($b['berlaku_untuk'] ?? '')), ['pusat', 'daerah'])
                                ? strtolower((string) $b['berlaku_untuk'])
                                : 'semua',
                        ]);
                    }
                }
            }
        });

        // Pastikan seluruh kriteria memiliki bobot jika belum diisi dari file
        $paket->load('domains.aspeks.indikators.kriterias');
        foreach ($paket->domains as $d) {
            foreach ($d->aspeks as $a) {
                foreach ($a->indikators as $i) {
                    $krKosong = $i->kriterias->whereNull('bobot');
                    if ($krKosong->isNotEmpty() && $i->kriterias->count() > 0) {
                        $perKr = round((float) $i->bobot / $i->kriterias->count(), 4);
                        foreach ($i->kriterias as $k) {
                            if ($k->bobot === null || (float) $k->bobot <= 0) {
                                $k->bobot = $perKr;
                                $k->saveQuietly();
                            }
                        }
                    }
                }
            }
        }

        // Hitung ulang bobot efektif setelah import
        $kerangka->load('domains');
        Instrumen::hitungUlangPaket($paket);

        // Update hash paket
        $paket->hash = $paket->hitungHash();
        $paket->save();

        return ['sukses' => $sukses, 'errors' => []];
    }

    /** Aktifkan paket (ubah dari draft ke aktif) dan pastikan hanya 1 paket yang aktif per kerangka. */
    public static function aktifkan(PaketInstrumen $paket): void
    {
        DB::transaction(function () use ($paket) {
            PaketInstrumen::where('kerangka_id', $paket->kerangka_id)
                ->where('id', '!=', $paket->id)
                ->where('status', 'aktif')
                ->update(['status' => 'draft']);

            $paket->hash = $paket->hitungHash();
            $paket->status = 'aktif';
            $paket->save();
        });
    }

    /**
     * Dapatkan paket yang tepat untuk sebuah tahun:
     * - Jika ada perubahan (paket tahun ini ada dan berbeda dari tahun lalu) -> gunakan paket tahun baru.
     * - Jika tidak ada perubahan (paket tahun ini sama atau belum ada perubahan) -> gunakan paket tahun lama.
     *
     * @return array{paket: PaketInstrumen, ada_perubahan: bool, keterangan: string}
     */
    public static function resolusiPaketUntukTahun(Kerangka $kerangka, int $tahun): array
    {
        $paketTahunIni = PaketInstrumen::where('kerangka_id', $kerangka->id)
            ->where('tahun', $tahun)
            ->first();

        $paketLama = PaketInstrumen::where('kerangka_id', $kerangka->id)
            ->where('tahun', '<', $tahun)
            ->where('status', 'aktif')
            ->orderByDesc('tahun')
            ->first();

        // Jika belum ada paket sama sekali untuk kerangka ini
        if (! $paketTahunIni && ! $paketLama) {
            // Ambil paket apapun yang ada
            $any = PaketInstrumen::where('kerangka_id', $kerangka->id)->first();
            if ($any) {
                return [
                    'paket' => $any,
                    'ada_perubahan' => false,
                    'keterangan' => 'Menggunakan paket ' . $any->nama,
                ];
            }
            // Buat baseline jika belum ada
            $baru = PaketInstrumen::create([
                'kerangka_id' => $kerangka->id,
                'tahun'       => $tahun,
                'nama'        => $kerangka->kode . ' ' . $tahun,
                'status'      => 'aktif',
                'sumber'      => 'manual',
            ]);
            $baru->hash = $baru->hitungHash();
            $baru->save();
            return [
                'paket' => $baru,
                'ada_perubahan' => true,
                'keterangan' => 'Paket baru dibuat untuk tahun ' . $tahun,
            ];
        }

        // Jika ada paket tahun ini dan ada paket lama, bandingkan hash
        if ($paketTahunIni && $paketLama) {
            $hashIni  = $paketTahunIni->hash ?: $paketTahunIni->hitungHash();
            $hashLama = $paketLama->hash ?: $paketLama->hitungHash();

            if ($hashIni !== $hashLama) {
                return [
                    'paket' => $paketTahunIni,
                    'ada_perubahan' => true,
                    'keterangan' => 'Terdapat perubahan indikator. Menggunakan paket tahun baru (' . $paketTahunIni->tahun . ').',
                ];
            }

            return [
                'paket' => $paketLama,
                'ada_perubahan' => false,
                'keterangan' => 'Tidak ada perubahan indikator dari tahun ' . $paketLama->tahun . '. Menggunakan paket indikator tahun lama (' . $paketLama->tahun . ').',
            ];
        }

        // Jika hanya ada paket tahun ini (misal tahun ini adalah tahun pertama)
        if ($paketTahunIni) {
            return [
                'paket' => $paketTahunIni,
                'ada_perubahan' => true,
                'keterangan' => 'Menggunakan paket ' . $paketTahunIni->nama,
            ];
        }

        // Jika tidak ada paket tahun ini, tapi ada paket lama -> gunakan paket lama
        return [
            'paket' => $paketLama,
            'ada_perubahan' => false,
            'keterangan' => 'Tidak ada paket khusus tahun ' . $tahun . '. Menggunakan paket indikator tahun lama (' . $paketLama->tahun . ').',
        ];
    }
}
