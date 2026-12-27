<?php

namespace Tests\Feature;

use App\Models\Aspek;
use App\Models\Domain;
use App\Models\Indikator;
use App\Models\Kerangka;
use App\Models\Kriteria;
use App\Models\PaketInstrumen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengelolaanHierarkiDataTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Kerangka $epss;
    protected Kerangka $sdi;
    protected PaketInstrumen $paketEpss;
    protected PaketInstrumen $paketSdi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();

        $this->epss = Kerangka::where('kode', 'EPSS')->firstOrFail();
        $this->sdi = Kerangka::where('kode', 'SDI')->firstOrFail();

        $this->paketEpss = PaketInstrumen::where('kerangka_id', $this->epss->id)->firstOrFail();
        $this->paketSdi = PaketInstrumen::where('kerangka_id', $this->sdi->id)->firstOrFail();
    }

    public function test_halaman_kelola_hierarki_bisa_diakses(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('instrumen.paket.edit', [$this->epss, $this->paketEpss]));

        $response->assertOk();
        $response->assertSee('Kelola Hierarki Instrumen');
        $response->assertSee('Total Domain');
        $response->assertSee('Total Aspek');
        $response->assertSee('Total Indikator');
        $response->assertSee('Total Kriteria');
    }

    public function test_aspek_bisa_ditambahkan_ke_domain(): void
    {
        $domain = $this->paketEpss->domains()->first();
        // Beri kapasitas bobot pada domain
        $domain->aspeks()->update(['bobot' => 5]);
        $domain->bobot = 80;
        $domain->save();

        $response = $this->actingAs($this->admin)
            ->post(route('instrumen.aspek.store', $domain), [
                'kode'  => $domain->kode . '99',
                'nama'  => 'Aspek Uji Coba Baru',
                'bobot' => 50,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('aspeks', [
            'domain_id' => $domain->id,
            'kode'      => $domain->kode . '99',
            'nama'      => 'Aspek Uji Coba Baru',
        ]);
    }

    public function test_indikator_bisa_ditambahkan_ke_aspek(): void
    {
        $domain = $this->paketEpss->domains()->first();
        $aspek = $domain->aspeks()->first();
        // Beri kapasitas bobot pada aspek
        $aspek->indikators()->update(['bobot' => 5]);
        $aspek->bobot = 20;
        $aspek->save();

        $response = $this->actingAs($this->admin)
            ->post(route('instrumen.indikator.store', $aspek), [
                'kode'  => 'ETEST1',
                'nama'  => 'Indikator Uji Coba Baru',
                'bobot' => 10,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('indikators', [
            'aspek_id' => $aspek->id,
            'kode'     => 'ETEST1',
            'nama'     => 'Indikator Uji Coba Baru',
        ]);

        // Karena EPSS level, harus auto-generate 5 kriteria level 1-5
        $indikator = Indikator::where('kode', 'ETEST1')->first();
        $this->assertNotNull($indikator);
        $this->assertCount(5, $indikator->kriterias);
    }

    public function test_kriteria_dapat_menyimpan_bukti_dukung_pada_kerangka_level(): void
    {
        $kriteria = Kriteria::whereHas('indikator.aspek.domain', fn ($q) => $q->where('kerangka_id', $this->epss->id))->first();
        $this->assertNotNull($kriteria);

        $hashAwal = $this->paketEpss->fresh()->hash;

        $response = $this->actingAs($this->admin)
            ->patch(route('instrumen.kriteria.update', $kriteria), [
                'teks'         => 'Teks tingkat kematangan yang diperbarui',
                'bukti_dukung' => 'Dokumen SOP Nomor 123/2026 dan Tautan Portal Resmi',
            ]);

        $response->assertRedirect();
        $kriteria->refresh();
        $this->assertEquals('Dokumen SOP Nomor 123/2026 dan Tautan Portal Resmi', $kriteria->bukti_dukung);
        $this->assertEquals('Teks tingkat kematangan yang diperbarui', $kriteria->teks);

        // Hash paket harus terupdate otomatis
        $hashBaru = $this->paketEpss->fresh()->hash;
        $this->assertNotEmpty($hashBaru);
        $this->assertNotEquals($hashAwal, $hashBaru);
    }

    public function test_tambah_dan_kelola_kriteria_pada_kerangka_persen(): void
    {
        $indikator = Indikator::whereHas('aspek.domain', fn ($q) => $q->where('kerangka_id', $this->sdi->id))->first();
        $this->assertNotNull($indikator);

        // Tambah kriteria baru
        $response = $this->actingAs($this->admin)
            ->post(route('instrumen.kriteria.store', $indikator), [
                'teks'          => 'Kriteria baru SDI uji coba',
                'bukti_dukung'  => 'SK Pembentukan Forum Satu Data',
                'berlaku_untuk' => 'pusat',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('kriterias', [
            'indikator_id'  => $indikator->id,
            'teks'          => 'Kriteria baru SDI uji coba',
            'bukti_dukung'  => 'SK Pembentukan Forum Satu Data',
            'berlaku_untuk' => 'pusat',
        ]);
    }
}
