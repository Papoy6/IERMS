<?php

namespace App\Support;

/** Rumus perhitungan murni (tanpa database) supaya mudah diuji. */
class Hitung
{
    /** Persentase kriteria terpenuhi. $berlaku: id kriteria yang berlaku, $terpenuhi: id yang dicentang. */
    public static function persen(array $berlaku, array $terpenuhi): float
    {
        if (count($berlaku) === 0) {
            return 0.0;
        }

        $n = count(array_intersect($berlaku, $terpenuhi));

        return round($n / count($berlaku) * 100, 2);
    }

    /** Indeks berbobot: jumlah(bobot x nilai) / jumlah(bobot). $items = [[bobot, nilai], ...]. */
    public static function indeks(array $items): ?float
    {
        $w = 0.0;
        $s = 0.0;
        foreach ($items as [$bobot, $nilai]) {
            $w += $bobot;
            $s += $bobot * $nilai;
        }

        return $w > 0 ? round($s / $w, 2) : null;
    }
}
