<?php

namespace Database\Seeders;

use App\Models\Kerangka;
use App\Models\Periode;
use Illuminate\Database\Seeder;

class PeriodeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Kerangka::all() as $k) {
            $paket = \App\Models\PaketInstrumen::where('kerangka_id', $k->id)->where('tahun', 2026)->first();

            Periode::updateOrCreate(['kerangka_id' => $k->id, 'tahun' => 2026], [
                'nama' => "{$k->kode} 2026",
                'paket_instrumen_id' => $paket?->id,
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2026-11-30',
                'status' => $k->aktif ? 'buka' : 'draft',
            ]);
        }
    }
}
