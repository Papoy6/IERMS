<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            InstansiSeeder::class,
            UserSeeder::class,
            KerangkaSeeder::class,
            PeriodeSeeder::class,
            ArtikelSeeder::class,
        ]);
    }
}
