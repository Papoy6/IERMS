<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris per kerangka evaluasi: EPSS, SDI, BHUMANDALA, PEMDI
        Schema::create('kerangkas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->enum('jenis_nilai', ['level', 'persen']);   // level 1-5 (EPSS) atau % kriteria terpenuhi (SDI)
            $table->unsignedSmallInteger('skala_maks');          // 5 atau 100
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kerangka_id')->constrained()->cascadeOnDelete();
            $table->string('kode', 10);
            $table->string('nama');
            $table->decimal('bobot', 6, 2);
            $table->unsignedSmallInteger('urutan');
            $table->unique(['kerangka_id', 'kode']);
        });

        Schema::create('aspeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained()->cascadeOnDelete();
            $table->string('kode', 10);
            $table->string('nama');
            $table->decimal('bobot', 6, 2);
            $table->unsignedSmallInteger('urutan');
            $table->unique(['domain_id', 'kode']);
        });

        Schema::create('indikators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aspek_id')->constrained()->cascadeOnDelete();
            $table->string('kode', 20)->unique();                 // E1..E38, S1..S6
            $table->unsignedSmallInteger('nomor');
            $table->text('nama');
            $table->decimal('bobot', 6, 2);                       // bobot dalam aspek (EPSS) atau bobot mutlak (SDI)
            $table->decimal('bobot_efektif', 10, 6);              // bobot domain x aspek x indikator, dipakai untuk agregasi indeks
        });

        // EPSS: 5 baris per indikator (level 1-5). SDI: satu baris per kriteria beserta bukti dukungnya.
        Schema::create('kriterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indikator_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan');
            $table->unsignedTinyInteger('level')->nullable();
            $table->text('teks');
            $table->text('bukti_dukung')->nullable();
            $table->enum('berlaku_untuk', ['semua', 'pusat', 'daerah'])->default('semua');
        });

        Schema::create('predikats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kerangka_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40);
            $table->decimal('batas_bawah', 6, 2)->nullable();    // null = predikat terendah (berlaku bila tidak ada yang cocok)
            $table->boolean('inklusif')->default(true);          // true: nilai >= batas, false: nilai > batas
            $table->unsignedSmallInteger('urutan');
        });
    }

    public function down(): void
    {
        foreach (['predikats', 'kriterias', 'indikators', 'aspeks', 'domains', 'kerangkas'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
