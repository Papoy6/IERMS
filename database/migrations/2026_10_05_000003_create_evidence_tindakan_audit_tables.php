<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bukti dukung milik instansi, bisa dipakai ulang lintas indikator, kerangka, dan periode
        Schema::create('evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instansi_id')->constrained();
            $table->string('judul');
            $table->enum('jenis', ['SK', 'SOP', 'Perkada', 'Notulensi', 'Dokumen', 'Lainnya'])->default('Dokumen');
            $table->text('keterangan')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_nama')->nullable();
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('evidence_indikator', function (Blueprint $table) {
            $table->id();
            // 'evidence' tak punya bentuk jamak di Laravel, jadi nama tabelnya harus disebut eksplisit
            $table->foreignId('evidence_id')->constrained('evidences')->cascadeOnDelete();
            $table->foreignId('indikator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kriteria_id')->nullable()->constrained()->nullOnDelete();
            $table->unique(['evidence_id', 'indikator_id', 'kriteria_id'], 'evidence_indikator_unik');
        });

        Schema::create('tindakans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asesmen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('indikator_id')->constrained();
            $table->string('judul');
            $table->text('rekomendasi')->nullable();
            $table->enum('status', ['terbuka', 'berjalan', 'selesai'])->default('terbuka');
            $table->date('tenggat')->nullable();
            $table->foreignId('penanggung_jawab_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 60);
            $table->string('subjek_tipe')->nullable();
            $table->unsignedBigInteger('subjek_id')->nullable();
            $table->json('data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subjek_tipe', 'subjek_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'tindakans', 'evidence_indikator', 'evidences'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
