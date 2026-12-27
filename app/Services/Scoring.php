<?php

namespace App\Services;

use App\Models\Asesmen;
use App\Models\Indikator;
use App\Models\Instansi;
use App\Support\Hitung;
use Illuminate\Support\Collection;

class Scoring
{
    /** Kriteria yang berlaku untuk jenis instansi (pusat atau daerah). Kriteria berlaku_untuk = semua selalu berlaku. */
    public static function berlaku(Indikator $indikator, Instansi $instansi): Collection
    {
        return $indikator->kriterias
            ->filter(fn ($k) => $k->berlaku_untuk === 'semua' || $k->berlaku_untuk === $instansi->jenis)
            ->values();
    }

    public static function jumlahIndikator(int $kerangkaId, ?int $paketId = null): int
    {
        if ($paketId) {
            return Indikator::whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paketId))->count();
        }
        return Indikator::whereHas('aspek.domain', fn ($q) => $q->where('kerangka_id', $kerangkaId))->count();
    }

    /** Hitung ulang indeks dan predikat dari jawaban yang sudah disetujui, lalu simpan ke asesmen. */
    public static function hitung(Asesmen $a): void
    {
        $a->loadMissing('periode.kerangka.predikats');
        $kerangka = $a->periode->kerangka;
        $paketId  = $a->periode->paket_instrumen_id;

        $items = $a->jawabans()->where('status', 'disetujui')->with('indikator')->get()
            ->map(fn ($j) => [
                (float) $j->indikator->bobot_efektif,
                (float) ($kerangka->jenis_nilai === 'level' ? $j->nilai_verifikasi : $j->persen_verifikasi),
            ])->all();

        $nilai = Hitung::indeks($items);
        $a->nilai_indeks = $nilai;
        $a->predikat = $nilai !== null ? $kerangka->predikatUntuk($nilai) : null;

        $total     = self::jumlahIndikator($kerangka->id, $paketId);
        $disetujui = $a->jawabans()->where('status', 'disetujui')->count();
        if ($a->status !== 'draft' && $total > 0 && $disetujui >= $total) {
            $a->status    = 'diverifikasi';
            $a->selesai_at = now();
        }

        $a->save();
    }

    /** Daftar gap dari jawaban yang sudah disetujui, lengkap dengan rekomendasi. */
    public static function gaps(Asesmen $a): Collection
    {
        $a->loadMissing('periode.kerangka', 'instansi');
        $kerangka = $a->periode->kerangka;
        $target = (int) config('ierms.target_level');
        $out = collect();

        $jawabans = $a->jawabans()->where('status', 'disetujui')->with(['indikator.kriterias', 'kriterias'])->get();

        foreach ($jawabans as $j) {
            $ind = $j->indikator;

            if ($kerangka->jenis_nilai === 'level') {
                $v = (int) $j->nilai_verifikasi;
                if ($v >= $target) {
                    continue;
                }
                $next = $ind->kriterias->firstWhere('level', $v + 1);
                $out->push([
                    'indikator' => $ind,
                    'tampil' => 'Tingkat '.$v,
                    'gap' => $target - $v,
                    'rekomendasi' => 'Menuju tingkat '.($v + 1).': '.($next->teks ?? '-'),
                ]);
            } else {
                $terpenuhi = $j->kriterias->where('terpenuhi_verifikasi', true)->pluck('kriteria_id')->map(fn ($v) => (int) $v)->all();
                $belum = self::berlaku($ind, $a->instansi)->filter(fn ($kr) => ! in_array((int) $kr->id, $terpenuhi, true));
                if ($belum->isEmpty()) {
                    continue;
                }
                $p = (float) $j->persen_verifikasi;
                $contoh = $belum->take(2)
                    ->map(fn ($kr) => $kr->teks.($kr->bukti_dukung ? ' (bukti: '.$kr->bukti_dukung.')' : ''))
                    ->implode('; ');
                $out->push([
                    'indikator' => $ind,
                    'tampil' => round($p, 1).'%',
                    'gap' => 100 - $p,
                    'rekomendasi' => 'Penuhi '.$belum->count().' kriteria: '.$contoh
                        .($belum->count() > 2 ? '; dan '.($belum->count() - 2).' lainnya.' : '.'),
                ]);
            }
        }

        return $out;
    }
}
