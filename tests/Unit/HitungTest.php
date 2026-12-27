<?php

namespace Tests\Unit;

use App\Support\Hitung;
use App\Support\Tampil;
use PHPUnit\Framework\TestCase;

class HitungTest extends TestCase
{
    public function test_persen_kriteria_terpenuhi(): void
    {
        $this->assertSame(84.62, Hitung::persen(range(1, 13), range(1, 11)));
        $this->assertSame(100.0, Hitung::persen([1, 2], [1, 2, 99]));
        $this->assertSame(0.0, Hitung::persen([1, 2], []));
    }

    public function test_persen_tanpa_kriteria_berlaku_bernilai_nol(): void
    {
        $this->assertSame(0.0, Hitung::persen([], [1]));
    }

    public function test_indeks_epss_semua_tingkat_tiga(): void
    {
        $items = array_map(fn () => [1 / 38, 3], range(1, 38));
        $this->assertSame(3.0, Hitung::indeks($items));
    }

    public function test_indeks_berbobot(): void
    {
        // bobot 3 nilai 100, bobot 1 nilai 60 => (300 + 60) / 4 = 90
        $this->assertSame(90.0, Hitung::indeks([[3, 100], [1, 60]]));
    }

    public function test_indeks_kosong_adalah_null(): void
    {
        $this->assertNull(Hitung::indeks([]));
    }

    public function test_tampilan_angka(): void
    {
        $this->assertSame('3,25', Tampil::indeks(3.25, 'level'));
        $this->assertSame('84,6%', Tampil::indeks(84.62, 'persen'));
        $this->assertSame('–', Tampil::indeks(null, 'level'));
        $this->assertSame('28', Tampil::bobot(28.00));
        $this->assertSame('4,5', Tampil::bobot(4.5));
    }
}
