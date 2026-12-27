<?php

namespace App\Support;

/** Pemformat tampilan angka agar konsisten di semua halaman. */
class Tampil
{
    /** EPSS dan kerangka berskala 1-5 tampil 3,25. SDI (persen) tampil 84,6%. Kosong tampil strip. */
    public static function indeks($nilai, string $jenis): string
    {
        if ($nilai === null || $nilai === '') {
            return '–';
        }

        return $jenis === 'persen'
            ? number_format((float) $nilai, 1, ',', '.').'%'
            : number_format((float) $nilai, 2, ',', '.');
    }

    public static function bobot($x): string
    {
        return rtrim(rtrim(number_format((float) $x, 2, ',', '.'), '0'), ',');
    }
}
