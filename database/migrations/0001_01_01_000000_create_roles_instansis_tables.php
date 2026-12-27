<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();   // super_admin, admin_pusat, produsen_data, walidata, pimpinan
            $table->string('nama', 60);
            $table->timestamps();
        });

        Schema::create('instansis', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->enum('jenis', ['pusat', 'daerah']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instansis');
        Schema::dropIfExists('roles');
    }
};
