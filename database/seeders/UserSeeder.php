<?php

namespace Database\Seeders;

use App\Models\Instansi;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Akun demo. Semua berkata sandi "password". Ganti sebelum dipakai di luar lokal. */
    public function run(): void
    {
        $instansi = Instansi::where('kode', 'KEM-A')->value('id');

        foreach ([
            ['super_admin', 'Super Admin', 'superadmin@ierms.test', null],
            ['admin_pusat', 'Admin Pusat', 'adminpusat@ierms.test', null],
            ['produsen_data', 'Produsen Data Contoh', 'produsen@ierms.test', $instansi],
            ['walidata', 'Walidata Contoh', 'walidata@ierms.test', $instansi],
            ['pimpinan', 'Pimpinan Contoh', 'pimpinan@ierms.test', $instansi],
        ] as [$role, $nama, $email, $inst]) {
            User::updateOrCreate(['email' => $email], [
                'role_id' => Role::where('kode', $role)->value('id'),
                'instansi_id' => $inst,
                'name' => $nama,
                'password' => 'password',   // di-hash otomatis oleh cast 'hashed' pada model User
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }
    }
}
