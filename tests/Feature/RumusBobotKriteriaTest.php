<?php

namespace Tests\Feature;

use App\Models\Aspek;
use App\Models\Domain;
use App\Models\Indikator;
use App\Models\Kerangka;
use App\Models\Kriteria;
use App\Models\PaketInstrumen;
use App\Models\User;
use App\Services\Instrumen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RumusBobotKriteriaTest extends TestCase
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

    public function test_paket_memenuhi_syarat_jika_semua_kriteria_memiliki_bobot(): void
    {
        $status = Instrumen::cekSyaratBobot($this->paketEpss);

        $this->assertTrue($status['memenuhi_syarat']);
        $this->assertEquals('Memenuhi Syarat', $status['status_label']);
        $this->assertEquals(0, $status['kriteria_tanpa_bobot']);
    }

    public function test_paket_tidak_memenuhi_syarat_jika_ada_kriteria_tanpa_bobot(): void
    {
        // Set satu kriteria bobotnya null
        $kriteria = Kriteria::whereHas('indikator.aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $this->paketEpss->id))->first();
        $kriteria->bobot = null;
        $kriteria->saveQuietly();

        $status = Instrumen::cekSyaratBobot($this->paketEpss);

        $this->assertFalse($status['memenuhi_syarat']);
        $this->assertEquals('Tidak Memenuhi Syarat', $status['status_label']);
        $this->assertGreaterThan(0, $status['kriteria_tanpa_bobot']);
    }

    public function test_terapkan_rumus_bobot_otomatis(): void
    {
        Instrumen::terapkanRumusBobot($this->paketEpss);

        $this->paketEpss->refresh();
        $domains = $this->paketEpss->domains;
        $totalDomain = $domains->count();

        // 1. 100% dibagi beberapa domain
        $expectedDomainBobot = round(100.0 / $totalDomain, 4);
        foreach ($domains as $d) {
            $this->assertEqualsWithDelta($expectedDomainBobot, (float) $d->bobot, 0.05);

            // 2. Bobot domain dibagi ke beberapa aspek
            $nAspek = $d->aspeks->count();
            if ($nAspek > 0) {
                $expectedAspekBobot = round((float) $d->bobot / $nAspek, 4);
                foreach ($d->aspeks as $a) {
                    $this->assertEqualsWithDelta($expectedAspekBobot, (float) $a->bobot, 0.05);

                    // 3. Bobot aspek dibagi ke beberapa indikator
                    $nInd = $a->indikators->count();
                    if ($nInd > 0) {
                        $expectedIndBobot = round((float) $a->bobot / $nInd, 4);
                        foreach ($a->indikators as $i) {
                            $this->assertEqualsWithDelta($expectedIndBobot, (float) $i->bobot, 0.05);

                            // 4. Bobot indikator dihitung dari bobot semua kriteria
                            $totalKriteriaBobot = (float) $i->kriterias->sum('bobot');
                            $this->assertEqualsWithDelta((float) $i->bobot, $totalKriteriaBobot, 0.01);
                        }
                    }
                }
            }
        }

        $cek = Instrumen::cekSyaratBobot($this->paketEpss);
        $this->assertTrue($cek['memenuhi_syarat']);
    }

    public function test_masing_masing_bobot_bisa_berbeda_beda_nilainya(): void
    {
        // Uji coba membuat hierarki dengan bobot yang bervariasi / berbeda-beda
        $domain = $this->paketEpss->domains()->first();
        // Domain bobot 20%
        $aspek = $domain->aspeks()->first();
        // Aspek A1 diset bobot 8.5% (berbeda dengan aspek lain)
        $aspek->bobot = 8.5;
        $aspek->saveQuietly();

        $indikator = $aspek->indikators()->first();
        // Indikator diset bobot 8.5
        $indikator->bobot = 8.5;
        $indikator->saveQuietly();

        // Kriteria-kriteria diisi nilai berbeda-beda: 1.0, 1.5, 2.0, 2.0, 2.0 (total = 8.5)
        $bobots = [1.0, 1.5, 2.0, 2.0, 2.0];
        foreach ($indikator->kriterias as $idx => $k) {
            $k->bobot = $bobots[$idx] ?? 1.0;
            $k->saveQuietly();
        }

        $totalKriteria = (float) $indikator->kriterias()->sum('bobot');
        $this->assertEquals(8.5, $totalKriteria);

        // Kriteria pertama (1.0) berbeda dengan kriteria kedua (1.5)
        $kriterias = $indikator->kriterias()->get();
        $this->assertNotEquals($kriterias[0]->bobot, $kriterias[1]->bobot);
    }

    public function test_mengubah_bobot_kriteria_otomatis_memperbarui_bobot_indikator(): void
    {
        $indikator = Indikator::whereHas('aspek.domain', fn ($q) => $q->where('kerangka_id', $this->sdi->id))->first();
        // Beri kapasitas bobot pada indikator
        $indikator->bobot = 25.0;
        $indikator->saveQuietly();

        $kriteria = $indikator->kriterias()->first();

        $response = $this->actingAs($this->admin)
            ->patch(route('instrumen.kriteria.update', $kriteria), [
                'teks'          => $kriteria->teks,
                'bobot'         => 15.5,
                'bukti_dukung'  => 'Bukti Baru',
                'berlaku_untuk' => 'semua',
            ]);

        $response->assertRedirect();
        $kriteria->refresh();
        $this->assertEquals(15.5, (float) $kriteria->bobot);

        // Bobot indikator harus sama dengan jumlah semua bobot kriterianya
        $indikator->refresh();
        $expectedTotal = (float) $indikator->kriterias()->sum('bobot');
        $this->assertEquals($expectedTotal, (float) $indikator->bobot);
    }

    public function test_error_jika_bobot_kriteria_melebihi_bobot_indikator(): void
    {
        $indikator = Indikator::whereHas('aspek.domain', fn ($q) => $q->where('kerangka_id', $this->sdi->id))->first();
        // Batasi bobot indikator ke 5.0
        $indikator->bobot = 5.0;
        $indikator->saveQuietly();

        $kriteria = $indikator->kriterias()->first();

        // Coba masukkan kriteria dengan bobot 10.0 (melebihi kapasitas 5.0)
        $response = $this->actingAs($this->admin)
            ->patch(route('instrumen.kriteria.update', $kriteria), [
                'teks'          => $kriteria->teks,
                'bobot'         => 10.0,
                'bukti_dukung'  => 'Bukti',
                'berlaku_untuk' => 'semua',
            ]);

        $response->assertSessionHas('galat');
    }

    public function test_error_jika_bobot_indikator_melebihi_bobot_aspek(): void
    {
        $aspek = Aspek::whereHas('domain', fn ($q) => $q->where('kerangka_id', $this->sdi->id))->first();
        $indikator = $aspek->indikators()->first();

        // Coba update indikator dengan bobot melebihi aspek (misal aspek bobot 12.5, input 99.0)
        $response = $this->actingAs($this->admin)
            ->patch(route('instrumen.indikator.update', $indikator), [
                'nama'  => $indikator->nama,
                'bobot' => 99.0,
            ]);

        $response->assertSessionHas('galat');
    }

    public function test_error_jika_bobot_aspek_melebihi_bobot_domain(): void
    {
        $domain = $this->paketEpss->domains()->first();
        $aspek = $domain->aspeks()->first();

        // Coba update aspek dengan bobot melebihi domain (misal domain bobot 20, input 80)
        $response = $this->actingAs($this->admin)
            ->patch(route('instrumen.aspek.update', $aspek), [
                'nama'  => $aspek->nama,
                'bobot' => 80.0,
            ]);

        $response->assertSessionHas('galat');
    }

    public function test_tombol_aksi_terapkan_rumus_bobot_berfungsi(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('instrumen.paket.rumus-bobot', [$this->epss, $this->paketEpss]));

        $response->assertRedirect();
        $response->assertSessionHas('ok');

        $cek = Instrumen::cekSyaratBobot($this->paketEpss->fresh());
        $this->assertTrue($cek['memenuhi_syarat']);
    }
}
