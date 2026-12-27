<?php

namespace App\Services;

use App\Models\Indikator;
use App\Models\Kerangka;
use App\Models\Kriteria;
use App\Models\PaketInstrumen;

class Instrumen
{
    /**
     * Hitung ulang bobot efektif semua indikator pada satu kerangka (domain live / paket_id=null).
     * Berskala 1-5 (level): bobot domain x aspek x indikator. Persentase: bobot mutlak indikator.
     */
    public static function hitungUlang(Kerangka $kerangka): void
    {
        $kerangka->load('domains.aspeks.indikators.kriterias');

        foreach ($kerangka->domains as $d) {
            foreach ($d->aspeks as $a) {
                foreach ($a->indikators as $i) {
                    $totalKriteriaBobot = (float) $i->kriterias->sum('bobot');
                    if ($i->kriterias->isNotEmpty() && $totalKriteriaBobot > 0) {
                        $i->bobot = $totalKriteriaBobot;
                    }

                    $i->bobot_efektif = $kerangka->jenis_nilai === 'level'
                        ? ((float) $d->bobot * (float) $a->bobot * (float) $i->bobot) / 1000000
                        : (float) $i->bobot;
                    $i->saveQuietly();
                }
            }
        }
    }

    /** Hitung ulang bobot efektif untuk semua indikator dalam sebuah paket. */
    public static function hitungUlangPaket(PaketInstrumen $paket): void
    {
        $paket->load('kerangka', 'domains.aspeks.indikators.kriterias');
        $kerangka = $paket->kerangka;

        foreach ($paket->domains as $d) {
            foreach ($d->aspeks as $a) {
                foreach ($a->indikators as $i) {
                    $totalKriteriaBobot = (float) $i->kriterias->sum('bobot');
                    if ($i->kriterias->isNotEmpty() && $totalKriteriaBobot > 0) {
                        $i->bobot = $totalKriteriaBobot;
                    }

                    $i->bobot_efektif = $kerangka->jenis_nilai === 'level'
                        ? ((float) $d->bobot * (float) $a->bobot * (float) $i->bobot) / 1000000
                        : (float) $i->bobot;
                    $i->saveQuietly();
                }
            }
        }
    }

    /**
     * Terapkan Rumus Distribusi Bobot Hierarkis:
     * - 100% dibagi rata ke seluruh Domain.
     * - Bobot Domain dibagi rata ke seluruh Aspek di dalamnya.
     * - Bobot Aspek dibagi rata ke seluruh Indikator di dalamnya.
     * - Bobot Indikator dihitung dari bobot semua Kriteria di dalamnya (dibagi rata ke kriteria).
     * Setiap kriteria akan memiliki bobot > 0 sehingga memenuhi syarat.
     */
    public static function terapkanRumusBobot(PaketInstrumen $paket): void
    {
        $paket->load('domains.aspeks.indikators.kriterias');
        $domains = $paket->domains;
        $nDomain = $domains->count();

        if ($nDomain === 0) {
            return;
        }

        // 1. 100% dibagi beberapa domain
        $bobotPerDomain = round(100.0 / $nDomain, 4);
        foreach ($domains as $d) {
            $d->bobot = $bobotPerDomain;
            $d->saveQuietly();

            // 2. Bobot domain dibagi lagi dengan beberapa aspek
            $aspeks = $d->aspeks;
            $nAspek = $aspeks->count();
            if ($nAspek > 0) {
                $bobotPerAspek = round((float) $d->bobot / $nAspek, 4);
                foreach ($aspeks as $a) {
                    $a->bobot = $bobotPerAspek;
                    $a->saveQuietly();

                    // 3. Bobot aspek dibagi lagi dengan beberapa indikator
                    $indikators = $a->indikators;
                    $nIndikator = $indikators->count();
                    if ($nIndikator > 0) {
                        $bobotPerIndikator = round((float) $a->bobot / $nIndikator, 4);
                        foreach ($indikators as $i) {
                            $kriterias = $i->kriterias;
                            $nKriteria = $kriterias->count();

                            // 4. Bobot indikator dihitung dari bobot semua kriteria
                            if ($nKriteria > 0) {
                                $bobotPerKriteria = round((float) $bobotPerIndikator / $nKriteria, 4);
                                foreach ($kriterias as $k) {
                                    $k->bobot = $bobotPerKriteria;
                                    $k->saveQuietly();
                                }
                                $i->bobot = (float) $kriterias->sum('bobot');
                            } else {
                                $i->bobot = $bobotPerIndikator;
                            }
                            $i->saveQuietly();
                        }
                    }
                }
            }
        }

        // Hitung ulang bobot efektif dan hash
        self::hitungUlangPaket($paket);
        $paket->hash = $paket->hitungHash();
        $paket->saveQuietly();
    }

    /**
     * Cek apakah paket instrumen memenuhi syarat bobot:
     * - Total bobot domain harus pas 100%.
     * - Total bobot aspek di dalam masing-masing domain harus pas dengan bobot domain.
     * - Total bobot indikator di dalam masing-masing aspek harus pas dengan bobot aspek.
     * - Total bobot kriteria di dalam masing-masing indikator harus pas dengan bobot indikator.
     * - Seluruh kriteria wajib memiliki bobot (> 0).
     * Jika ada yang kurang, sistem mencatat lokasi persis instrumen yang kurang.
     */
    public static function cekSyaratBobot(PaketInstrumen $paket): array
    {
        $paket->loadMissing('domains.aspeks.indikators.kriterias');
        $domains = $paket->domains;

        $kriterias = Kriteria::whereHas('indikator.aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paket->id))->get();
        $totalKriteria = $kriterias->count();
        $kriteriaTanpaBobot = $kriterias->filter(fn ($k) => $k->bobot === null || (float) $k->bobot <= 0)->count();

        $totalBobotDomain = (float) $domains->sum('bobot');
        $domainPas100 = abs($totalBobotDomain - 100.0) < 0.05;

        $alasan = [];
        $kekuranganDomain = [];
        $kekuranganAspek = [];
        $kekuranganIndikator = [];
        $kekuranganKriteria = [];

        // 1. Audit Bobot Domain vs 100%
        if ($domains->isEmpty()) {
            $alasan[] = "Belum ada domain yang terdaftar dalam paket ini (dibutuhkan total 100%).";
            $kekuranganDomain[] = "Paket belum memiliki domain sama sekali.";
        } elseif ($totalBobotDomain < 99.95) {
            $kurang = round(100.0 - $totalBobotDomain, 4);
            $msg = "Total bobot domain masih kurang {$kurang}% (baru mencapai " . round($totalBobotDomain, 2) . "% dari 100%).";
            $alasan[] = $msg;
            $kekuranganDomain[] = $msg;
        } elseif ($totalBobotDomain > 100.05) {
            $lebih = round($totalBobotDomain - 100.0, 4);
            $msg = "Total bobot domain melebihi 100% (saat ini mencapai " . round($totalBobotDomain, 2) . "%).";
            $alasan[] = $msg;
            $kekuranganDomain[] = $msg;
        }

        // 2. Audit Bobot Aspek dalam Domain
        foreach ($domains as $d) {
            $targetDomain = (float) $d->bobot;
            $totalAspek = (float) $d->aspeks->sum('bobot');

            if ($d->aspeks->isEmpty()) {
                $msg = "Domain {$d->kode} ({$d->nama}): Belum memiliki aspek sama sekali (dibutuhkan alokasi bobot {$targetDomain}%).";
                $alasan[] = $msg;
                $kekuranganAspek[] = $msg;
            } elseif ($totalAspek < $targetDomain - 0.05) {
                $kurang = round($targetDomain - $totalAspek, 4);
                $msg = "Domain {$d->kode} ({$d->nama}): Jumlah bobot aspek masih kurang {$kurang}% (baru mencapai " . round($totalAspek, 2) . "% dari target domain {$targetDomain}%).";
                $alasan[] = $msg;
                $kekuranganAspek[] = $msg;
            } elseif ($totalAspek > $targetDomain + 0.05) {
                $lebih = round($totalAspek - $targetDomain, 4);
                $msg = "Domain {$d->kode} ({$d->nama}): Total bobot aspek melebihi bobot domain sebesar {$lebih}%.";
                $alasan[] = $msg;
                $kekuranganAspek[] = $msg;
            }

            // 3. Audit Bobot Indikator dalam Aspek
            foreach ($d->aspeks as $a) {
                $targetAspek = (float) $a->bobot;
                $totalIndikator = (float) $a->indikators->sum('bobot');

                if ($a->indikators->isEmpty()) {
                    $msg = "Aspek {$a->kode} ({$a->nama}) pada Domain {$d->kode}: Belum memiliki indikator sama sekali (dibutuhkan bobot {$targetAspek}).";
                    $alasan[] = $msg;
                    $kekuranganIndikator[] = $msg;
                } elseif ($totalIndikator < $targetAspek - 0.05) {
                    $kurang = round($targetAspek - $totalIndikator, 4);
                    $msg = "Aspek {$a->kode} ({$a->nama}) pada Domain {$d->kode}: Jumlah bobot indikator masih kurang {$kurang} (baru mencapai " . round($totalIndikator, 2) . " dari target aspek {$targetAspek}).";
                    $alasan[] = $msg;
                    $kekuranganIndikator[] = $msg;
                } elseif ($totalIndikator > $targetAspek + 0.05) {
                    $lebih = round($totalIndikator - $targetAspek, 4);
                    $msg = "Aspek {$a->kode} ({$a->nama}) pada Domain {$d->kode}: Total bobot indikator melebihi target aspek sebesar {$lebih}.";
                    $alasan[] = $msg;
                    $kekuranganIndikator[] = $msg;
                }

                // 4. Audit Bobot Kriteria dalam Indikator
                foreach ($a->indikators as $i) {
                    $targetIndikator = (float) $i->bobot;
                    $totalKriteriaInd = (float) $i->kriterias->sum('bobot');

                    if ($i->kriterias->isEmpty()) {
                        $msg = "Indikator {$i->kode} ({$i->nama}) pada Aspek {$a->kode}: Belum memiliki kriteria sama sekali (dibutuhkan bobot {$targetIndikator}).";
                        $alasan[] = $msg;
                        $kekuranganKriteria[] = $msg;
                    } elseif ($totalKriteriaInd < $targetIndikator - 0.05) {
                        $kurang = round($targetIndikator - $totalKriteriaInd, 4);
                        $msg = "Indikator {$i->kode} ({$i->nama}) pada Aspek {$a->kode}: Jumlah bobot kriteria masih kurang {$kurang} (baru mencapai " . round($totalKriteriaInd, 2) . " dari target indikator {$targetIndikator}).";
                        $alasan[] = $msg;
                        $kekuranganKriteria[] = $msg;
                    } elseif ($totalKriteriaInd > $targetIndikator + 0.05) {
                        $lebih = round($totalKriteriaInd - $targetIndikator, 4);
                        $msg = "Indikator {$i->kode} ({$i->nama}) pada Aspek {$a->kode}: Total bobot kriteria melebihi target indikator sebesar {$lebih}.";
                        $alasan[] = $msg;
                        $kekuranganKriteria[] = $msg;
                    }

                    // Kriteria spesifik yang tanpa bobot
                    foreach ($i->kriterias as $k) {
                        if ($k->bobot === null || (float) $k->bobot <= 0) {
                            $labelK = $k->level ? "Tingkat {$k->level}" : "Kriteria urutan {$k->urutan}";
                            $alasan[] = "Indikator {$i->kode} (Aspek {$a->kode}): {$labelK} belum memiliki bobot.";
                        }
                    }
                }
            }
        }

        $memenuhi = empty($alasan);

        return [
            'memenuhi_syarat'      => $memenuhi,
            'status_label'         => $memenuhi ? 'Memenuhi Syarat' : 'Tidak Memenuhi Syarat',
            'total_kriteria'       => $totalKriteria,
            'kriteria_tanpa_bobot' => $kriteriaTanpaBobot,
            'total_bobot_domain'   => $totalBobotDomain,
            'total_kekurangan'     => count($alasan),
            'kekurangan_domain'    => $kekuranganDomain,
            'kekurangan_aspek'     => $kekuranganAspek,
            'kekurangan_indikator' => $kekuranganIndikator,
            'kekurangan_kriteria'  => $kekuranganKriteria,
            'alasan'               => $alasan,
        ];
    }

    /** Apakah ada jawaban asesmen yang sudah memakai indikator pada kerangka ini (domain live). */
    public static function adaJawaban(Kerangka $kerangka): bool
    {
        return Indikator::whereHas('aspek.domain', fn ($q) => $q->where('kerangka_id', $kerangka->id))
            ->whereHas('jawabans')->exists();
    }

    /** Apakah ada jawaban asesmen yang sudah memakai indikator pada paket ini. */
    public static function adaJawabanPaket(PaketInstrumen $paket): bool
    {
        return Indikator::whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paket->id))
            ->whereHas('jawabans')->exists();
    }
}
