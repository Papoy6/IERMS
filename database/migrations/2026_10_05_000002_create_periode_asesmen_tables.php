<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kerangka_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->string('nama');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['draft', 'buka', 'tutup'])->default('draft');
            $table->timestamps();
            $table->unique(['kerangka_id', 'tahun']);
        });

        // Satu asesmen = satu instansi pada satu periode (periode sudah terikat ke kerangka)
        Schema::create('asesmens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instansi_id')->constrained();
            $table->enum('status', ['draft', 'diajukan', 'diverifikasi', 'selesai'])->default('draft');
            $table->timestamp('diajukan_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->decimal('nilai_indeks', 8, 2)->nullable();
            $table->string('predikat', 40)->nullable();
            $table->timestamps();
            $table->unique(['periode_id', 'instansi_id']);
        });

        Schema::create('jawabans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asesmen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('indikator_id')->constrained();
            $table->unsignedTinyInteger('nilai_mandiri')->nullable();       // level 1-5 (EPSS)
            $table->unsignedTinyInteger('nilai_verifikasi')->nullable();
            $table->decimal('persen_mandiri', 5, 2)->nullable();            // % kriteria terpenuhi (SDI)
            $table->decimal('persen_verifikasi', 5, 2)->nullable();
            $table->enum('status', ['draft', 'diajukan', 'disetujui', 'perbaikan'])->default('draft');
            $table->text('catatan')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();
            $table->unique(['asesmen_id', 'indikator_id']);
        });

        Schema::create('jawaban_kriterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jawaban_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kriteria_id')->constrained();
            $table->boolean('terpenuhi_mandiri')->default(false);
            $table->boolean('terpenuhi_verifikasi')->nullable();
            $table->unique(['jawaban_id', 'kriteria_id']);
        });
    }

    public function down(): void
    {
        foreach (['jawaban_kriterias', 'jawabans', 'asesmens', 'periodes'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
