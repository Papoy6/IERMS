<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'super_admin' => 'Super Admin',
            'admin_pusat' => 'Admin Pusat',
            'produsen_data' => 'Produsen Data',
            'walidata' => 'Walidata',
            'pimpinan' => 'Pimpinan',
        ] as $kode => $nama) {
            Role::updateOrCreate(['kode' => $kode], ['nama' => $nama]);
        }
    }
}
