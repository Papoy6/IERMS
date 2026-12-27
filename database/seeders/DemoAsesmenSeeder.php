<?php

namespace Database\Seeders;

use App\Models\Asesmen;
use App\Models\Evidence;
use App\Models\Indikator;
use App\Models\Instansi;
use App\Models\Jawaban;
use App\Models\JawabanKriteria;
use App\Models\Periode;
use App\Models\User;
use App\Services\Scoring;
use App\Support\Hitung;
use Illuminate\Database\Seeder;

/**
 * Data contoh agar dashboard dan laporan tidak kosong.
 * Jalankan: php artisan db:seed --class=DemoAsesmenSeeder
 */
class DemoAsesmenSeeder extends Seeder
{
    public function run(): void
    {
        $inst = Instansi::where('kode', 'KEM-A')->firstOrFail();
        $produsen = User::where('email', 'produsen@ierms.test')->first();
        $walidata = User::where('email', 'walidata@ierms.test')->first();

        // Bukti dukung yang ditautkan ke beberapa indikator lintas kerangka
        $ev = Evidence::firstOrCreate(
            ['instansi_id' => $inst->id, 'judul' => 'SK Tim Statistik Sektoral'],
            ['jenis' => 'SK', 'diunggah_oleh' => $produsen?->id]
        );
        $ev->indikators()->syncWithoutDetaching(
            Indikator::whereIn('kode', ['E1', 'E2', 'E3', 'S1', 'S3'])->pluck('id')->all()
        );

        // EPSS: E1 dan E2 sudah disetujui, E3 menunggu verifikasi
        $epss = Periode::where('tahun', 2026)->whereHas('kerangka', fn ($q) => $q->where('kode', 'EPSS'))->firstOrFail();
        $a = Asesmen::firstOrCreate(
            ['periode_id' => $epss->id, 'instansi_id' => $inst->id],
            ['status' => 'diajukan', 'diajukan_at' => now()]
        );
        foreach ([['E1', 4, 'disetujui', 4], ['E2', 3, 'disetujui', 2], ['E3', 3, 'diajukan', null]] as [$kode, $mandiri, $status, $verif]) {
            $ind = Indikator::where('kode', $kode)->firstOrFail();
            Jawaban::updateOrCreate(
                ['asesmen_id' => $a->id, 'indikator_id' => $ind->id],
                [
                    'nilai_mandiri' => $mandiri,
                    'nilai_verifikasi' => $verif,
                    'status' => $status,
                    'diverifikasi_oleh' => $verif ? $walidata?->id : null,
                    'diverifikasi_at' => $verif ? now() : null,
                ]
            );
        }
        Scoring::hitung($a);

        // SDI: indikator 1 terpenuhi 11 kriteria dan sudah disetujui
        $sdi = Periode::where('tahun', 2026)->whereHas('kerangka', fn ($q) => $q->where('kode', 'SDI'))->firstOrFail();
        $b = Asesmen::firstOrCreate(
            ['periode_id' => $sdi->id, 'instansi_id' => $inst->id],
            ['status' => 'diajukan', 'diajukan_at' => now()]
        );
        $s1 = Indikator::where('kode', 'S1')->with('kriterias')->firstOrFail();
        $berlaku = Scoring::berlaku($s1, $inst)->pluck('id')->map(fn ($v) => (int) $v)->values()->all();
        $terpenuhi = array_slice($berlaku, 0, 11);
        $persen = Hitung::persen($berlaku, $terpenuhi);

        $j = Jawaban::updateOrCreate(
            ['asesmen_id' => $b->id, 'indikator_id' => $s1->id],
            [
                'persen_mandiri' => $persen,
                'persen_verifikasi' => $persen,
                'status' => 'disetujui',
                'diverifikasi_oleh' => $walidata?->id,
                'diverifikasi_at' => now(),
            ]
        );
        foreach ($berlaku as $kid) {
            JawabanKriteria::updateOrCreate(
                ['jawaban_id' => $j->id, 'kriteria_id' => $kid],
                ['terpenuhi_mandiri' => in_array($kid, $terpenuhi, true), 'terpenuhi_verifikasi' => in_array($kid, $terpenuhi, true)]
            );
        }
        Scoring::hitung($b);
    }
}
