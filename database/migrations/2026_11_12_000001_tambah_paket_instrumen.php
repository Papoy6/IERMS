<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel paket_instrumens
        Schema::create('paket_instrumens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kerangka_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->string('nama');
            $table->string('hash', 64)->nullable();          // SHA256 konten domain+aspek+indikator
            $table->enum('status', ['draft', 'aktif'])->default('aktif');
            $table->string('sumber', 20)->default('manual'); // 'manual', 'excel', 'kloning'
            $table->text('catatan_perubahan')->nullable();   // Ringkasan perubahan dibanding tahun lalu
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['kerangka_id', 'tahun']);
        });

        // 2. Modifikasi tabel domains: tambah index kerangka_id, lepas unique lama, lalu tambah paket_instrumen_id
        Schema::table('domains', function (Blueprint $table) {
            // Tambah index pada kerangka_id agar foreign key constraint tetap valid saat unique index dicopot
            $table->index('kerangka_id', 'domains_kerangka_id_index');
        });

        Schema::table('domains', function (Blueprint $table) {
            $table->dropUnique('domains_kerangka_id_kode_unique');
            $table->foreignId('paket_instrumen_id')
                ->nullable()
                ->after('kerangka_id')
                ->constrained('paket_instrumens')
                ->cascadeOnDelete();
        });

        // 3. Modifikasi tabel indikators: lepas unique global kode agar paket tahun berbeda bisa pakai E1, S1, dst
        Schema::table('indikators', function (Blueprint $table) {
            $table->dropUnique('indikators_kode_unique');
        });

        // 4. Modifikasi tabel periodes: tambah paket_instrumen_id
        Schema::table('periodes', function (Blueprint $table) {
            $table->foreignId('paket_instrumen_id')
                ->nullable()
                ->after('kerangka_id')
                ->constrained('paket_instrumens')
                ->nullOnDelete();
        });

        // 5. Migrasi data lama: Buat baseline paket 2026 untuk kerangka yang sudah punya domain
        $kerangkas = DB::table('kerangkas')->get();
        foreach ($kerangkas as $k) {
            $hasDomains = DB::table('domains')->where('kerangka_id', $k->id)->exists();
            if ($hasDomains) {
                $paketId = DB::table('paket_instrumens')->insertGetId([
                    'kerangka_id' => $k->id,
                    'tahun'       => 2026,
                    'nama'        => $k->kode . ' 2026 (Baseline)',
                    'status'      => 'aktif',
                    'sumber'      => 'manual',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);

                // Tautkan domain lama ke paket ini
                DB::table('domains')
                    ->where('kerangka_id', $k->id)
                    ->whereNull('paket_instrumen_id')
                    ->update(['paket_instrumen_id' => $paketId]);

                // Tautkan periode 2026 (dan periode lain jika belum punya paket) ke paket ini
                DB::table('periodes')
                    ->where('kerangka_id', $k->id)
                    ->whereNull('paket_instrumen_id')
                    ->update(['paket_instrumen_id' => $paketId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('periodes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paket_instrumen_id');
        });

        Schema::table('indikators', function (Blueprint $table) {
            $table->unique('kode');
        });

        Schema::table('domains', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paket_instrumen_id');
            $table->unique(['kerangka_id', 'kode']);
            $table->dropIndex('domains_kerangka_id_index');
        });

        Schema::dropIfExists('paket_instrumens');
    }
};
