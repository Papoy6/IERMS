<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instansis', function (Blueprint $table) {
            $table->string('alamat')->nullable();
            $table->string('kontak_walidata_nama')->nullable();
            $table->string('kontak_walidata_email')->nullable();
            $table->string('kontak_walidata_telepon', 40)->nullable();
        });

        Schema::table('jawabans', function (Blueprint $table) {
            $table->text('penjelasan')->nullable();     // penjelasan Produsen Data untuk jawabannya
        });

        Schema::create('unit_kerjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instansi_id')->constrained('instansis')->cascadeOnDelete();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('notifikasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul');
            $table->text('pesan');
            $table->string('url')->nullable();
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'dibaca_at']);
        });

        Schema::create('forum_topiks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul');
            $table->text('isi');
            $table->enum('kategori', ['tanya', 'pengumuman', 'bantuan'])->default('tanya');
            $table->enum('status', ['terbuka', 'selesai'])->default('terbuka');
            $table->timestamps();
        });

        Schema::create('forum_balasans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forum_topik_id')->constrained('forum_topiks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('isi');
            $table->timestamps();
        });

        Schema::create('artikels', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->enum('kategori', ['pedoman', 'regulasi', 'pelatihan', 'faq'])->default('pedoman');
            $table->text('ringkasan')->nullable();
            $table->text('isi');
            $table->string('tautan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['artikels', 'forum_balasans', 'forum_topiks', 'notifikasis', 'unit_kerjas'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('jawabans', fn (Blueprint $table) => $table->dropColumn('penjelasan'));
        Schema::table('instansis', fn (Blueprint $table) => $table->dropColumn(['alamat', 'kontak_walidata_nama', 'kontak_walidata_email', 'kontak_walidata_telepon']));
    }
};
