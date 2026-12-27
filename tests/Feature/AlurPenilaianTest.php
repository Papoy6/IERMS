<?php

namespace Tests\Feature;

use App\Models\Asesmen;
use App\Models\Evidence;
use App\Models\Indikator;
use App\Models\Jawaban;
use App\Models\Notifikasi;
use App\Models\Periode;
use App\Models\User;
use App\Services\Scoring;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlurPenilaianTest extends TestCase
{
    use RefreshDatabase;

    private User $produsen;

    private User $walidata;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->produsen = User::where('email', 'produsen@ierms.test')->firstOrFail();
        $this->walidata = User::where('email', 'walidata@ierms.test')->firstOrFail();
    }

    private function mulaiAsesmen(string $kerangka): Asesmen
    {
        $periode = Periode::where('tahun', 2026)->whereHas('kerangka', fn ($q) => $q->where('kode', $kerangka))->firstOrFail();
        $this->actingAs($this->produsen)->post(route('asesmen.store'), ['periode_id' => $periode->id])->assertRedirect();

        return Asesmen::where('periode_id', $periode->id)->where('instansi_id', $this->produsen->instansi_id)->firstOrFail();
    }

    private function tautkanBukti(Indikator $ind): void
    {
        $ev = Evidence::create(['instansi_id' => $this->produsen->instansi_id, 'judul' => 'SK uji', 'jenis' => 'SK', 'diunggah_oleh' => $this->produsen->id]);
        $ev->indikators()->sync([$ind->id]);
    }

    public function test_alur_epss_dari_pengisian_sampai_indeks(): void
    {
        $asesmen = $this->mulaiAsesmen('EPSS');
        $e1 = Indikator::where('kode', 'E1')->firstOrFail();

        $this->actingAs($this->produsen)->post(route('asesmen.simpan', [$asesmen, $e1]), ['nilai' => 3, 'penjelasan' => 'SK sudah terbit'])
            ->assertSessionHas('ok');
        $this->assertDatabaseHas('jawabans', ['asesmen_id' => $asesmen->id, 'indikator_id' => $e1->id, 'nilai_mandiri' => 3, 'status' => 'draft']);

        $this->actingAs($this->produsen)->post(route('asesmen.ajukan', $asesmen))->assertSessionHas('ok');
        $jawaban = Jawaban::where('asesmen_id', $asesmen->id)->where('indikator_id', $e1->id)->firstOrFail();
        $this->assertSame('diajukan', $jawaban->status);

        // Walidata menerima notifikasi pengajuan
        $this->assertTrue(Notifikasi::where('user_id', $this->walidata->id)->where('judul', 'Pengajuan baru')->exists());

        // Tanpa bukti dukung, persetujuan ditolak
        $this->actingAs($this->walidata)->post(route('review.setujui', [$asesmen, $jawaban]), ['nilai' => 3])->assertSessionHas('galat');
        $this->assertSame('diajukan', $jawaban->fresh()->status);

        // Dengan bukti dukung, persetujuan berhasil dan indeks dihitung
        $this->tautkanBukti($e1);
        $this->actingAs($this->walidata)->post(route('review.setujui', [$asesmen, $jawaban]), ['nilai' => 3])->assertSessionHas('ok');

        $asesmen->refresh();
        $this->assertSame('disetujui', $jawaban->fresh()->status);
        $this->assertEquals(3.0, (float) $asesmen->nilai_indeks);
        $this->assertSame('Baik', $asesmen->predikat);
    }

    public function test_pengembalian_butuh_catatan_dan_membuat_jawaban_bisa_diperbaiki(): void
    {
        $asesmen = $this->mulaiAsesmen('EPSS');
        $e2 = Indikator::where('kode', 'E2')->firstOrFail();
        $this->actingAs($this->produsen)->post(route('asesmen.simpan', [$asesmen, $e2]), ['nilai' => 4]);
        $this->actingAs($this->produsen)->post(route('asesmen.ajukan', $asesmen));
        $jawaban = Jawaban::where('asesmen_id', $asesmen->id)->where('indikator_id', $e2->id)->firstOrFail();

        $this->actingAs($this->walidata)->post(route('review.kembalikan', [$asesmen, $jawaban]), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($this->walidata)->post(route('review.kembalikan', [$asesmen, $jawaban]), ['catatan' => 'Lampirkan SK'])
            ->assertSessionHas('ok');
        $this->assertSame('perbaikan', $jawaban->fresh()->status);

        // Produsen dapat mengubah lagi, status kembali draft
        $this->actingAs($this->produsen)->post(route('asesmen.simpan', [$asesmen, $e2]), ['nilai' => 3])->assertSessionHas('ok');
        $this->assertSame('draft', $jawaban->fresh()->status);
    }

    public function test_jawaban_yang_diajukan_tidak_bisa_diubah_kecuali_ditarik(): void
    {
        $asesmen = $this->mulaiAsesmen('EPSS');
        $e1 = Indikator::where('kode', 'E1')->firstOrFail();
        $this->actingAs($this->produsen)->post(route('asesmen.simpan', [$asesmen, $e1]), ['nilai' => 2]);
        $this->actingAs($this->produsen)->post(route('asesmen.ajukan', $asesmen));

        $this->actingAs($this->produsen)->post(route('asesmen.simpan', [$asesmen, $e1]), ['nilai' => 5])->assertSessionHas('galat');
        $this->assertDatabaseHas('jawabans', ['indikator_id' => $e1->id, 'nilai_mandiri' => 2]);

        $this->actingAs($this->produsen)->post(route('asesmen.tarik', [$asesmen, $e1]))->assertSessionHas('ok');
        $this->actingAs($this->produsen)->post(route('asesmen.simpan', [$asesmen, $e1]), ['nilai' => 5])->assertSessionHas('ok');
        $this->assertDatabaseHas('jawabans', ['indikator_id' => $e1->id, 'nilai_mandiri' => 5]);
    }

    public function test_alur_sdi_menghitung_persentase_kriteria(): void
    {
        $asesmen = $this->mulaiAsesmen('SDI');
        $s1 = Indikator::where('kode', 'S1')->with('kriterias')->firstOrFail();
        $berlaku = Scoring::berlaku($s1, $this->produsen->instansi);
        $dipilih = $berlaku->pluck('id')->take(11)->all();
        $harapan = round(count($dipilih) / $berlaku->count() * 100, 2);

        $this->actingAs($this->produsen)->post(route('asesmen.simpan', [$asesmen, $s1]), ['kriteria' => $dipilih])->assertSessionHas('ok');
        $this->assertDatabaseHas('jawabans', ['indikator_id' => $s1->id, 'persen_mandiri' => $harapan]);

        $this->actingAs($this->produsen)->post(route('asesmen.ajukan', $asesmen));
        $this->tautkanBukti($s1);
        $jawaban = Jawaban::where('asesmen_id', $asesmen->id)->where('indikator_id', $s1->id)->firstOrFail();

        $this->actingAs($this->walidata)->post(route('review.setujui', [$asesmen, $jawaban]), ['kriteria' => $dipilih])->assertSessionHas('ok');

        $asesmen->refresh();
        $this->assertEquals($harapan, (float) $asesmen->nilai_indeks);
        $this->assertNotNull($asesmen->predikat);
    }

    public function test_gap_dan_tindakan_dari_indikator_di_bawah_target(): void
    {
        $asesmen = $this->mulaiAsesmen('EPSS');
        $e1 = Indikator::where('kode', 'E1')->firstOrFail();
        $this->actingAs($this->produsen)->post(route('asesmen.simpan', [$asesmen, $e1]), ['nilai' => 2]);
        $this->actingAs($this->produsen)->post(route('asesmen.ajukan', $asesmen));
        $this->tautkanBukti($e1);
        $jawaban = Jawaban::where('asesmen_id', $asesmen->id)->where('indikator_id', $e1->id)->firstOrFail();
        $this->actingAs($this->walidata)->post(route('review.setujui', [$asesmen, $jawaban]), ['nilai' => 2]);

        $gaps = Scoring::gaps($asesmen->fresh());
        $this->assertCount(1, $gaps);
        $this->assertStringContainsString('Menuju tingkat 3', $gaps->first()['rekomendasi']);

        $this->actingAs($this->walidata)->post(route('tindakan.store'), ['asesmen_id' => $asesmen->id, 'indikator_id' => $e1->id])->assertSessionHas('ok');
        $this->assertDatabaseHas('tindakans', ['asesmen_id' => $asesmen->id, 'indikator_id' => $e1->id, 'status' => 'terbuka']);
        $this->assertTrue(Notifikasi::where('user_id', $this->produsen->id)->where('judul', 'Tindakan baru')->exists());
    }

    public function test_persetujuan_dapat_dibatalkan_dan_indeks_dihitung_ulang(): void
    {
        $asesmen = $this->mulaiAsesmen('EPSS');
        $e1 = Indikator::where('kode', 'E1')->firstOrFail();
        $this->actingAs($this->produsen)->post(route('asesmen.simpan', [$asesmen, $e1]), ['nilai' => 4]);
        $this->actingAs($this->produsen)->post(route('asesmen.ajukan', $asesmen));
        $this->tautkanBukti($e1);
        $jawaban = Jawaban::where('asesmen_id', $asesmen->id)->where('indikator_id', $e1->id)->firstOrFail();
        $this->actingAs($this->walidata)->post(route('review.setujui', [$asesmen, $jawaban]), ['nilai' => 4]);
        $this->assertEquals(4.0, (float) $asesmen->fresh()->nilai_indeks);

        $this->actingAs($this->walidata)->post(route('review.bukakembali', [$asesmen, $jawaban]))->assertSessionHas('ok');
        $this->assertNull($asesmen->fresh()->nilai_indeks);
        $this->assertSame('diajukan', $jawaban->fresh()->status);
    }

    public function test_laporan_csv_dan_cetak_dapat_dibuka_walidata(): void
    {
        $this->mulaiAsesmen('EPSS');

        $this->actingAs($this->walidata)->get(route('laporan.csv'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($this->walidata)->get(route('laporan.xls'))->assertOk();
        $this->actingAs($this->walidata)->get(route('laporan.cetak'))->assertOk()->assertSee('Rapor evaluasi');
    }
}
