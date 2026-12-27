<?php

namespace Database\Seeders;

use App\Models\Instansi;
use Illuminate\Database\Seeder;

class InstansiSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['KEM-A', 'Kementerian Contoh A', 'pusat'],
            ['PROV-1', 'Provinsi Contoh 1', 'daerah'],
            ['KAB-1', 'Kabupaten Contoh 1', 'daerah'],
        ] as [$kode, $nama, $jenis]) {
            Instansi::updateOrCreate(['kode' => $kode], ['nama' => $nama, 'jenis' => $jenis]);
        }
    }
}
