<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Kerangka;
use App\Models\PaketInstrumen;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelolaDomainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_bisa_mengakses_halaman_kelola_domain(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();

        $response = $this->actingAs($admin)->get(route('domain.index'));
        $response->assertStatus(200);
        $response->assertSee('Kelola Domain');
    }

    public function test_bisa_tambah_domain_baru(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paket = PaketInstrumen::where('kerangka_id', $kerangka->id)->first();

        // Beri ruang bobot agar total tidak melebihi 100%
        $domainPertama = Domain::where('paket_instrumen_id', $paket?->id)->first();
        if ($domainPertama) {
            $domainPertama->bobot = 4.0;
            $domainPertama->save();
        }

        $response = $this->actingAs($admin)->post(route('domain.store'), [
            'kerangka_id'        => $kerangka->id,
            'paket_instrumen_id' => $paket?->id,
            'kode'               => 'Z',
            'nama'               => 'Domain Uji Coba Baru',
            'bobot'              => 15.5,
            'urutan'             => 99,
        ]);

        $response->assertSessionHas('ok');
        $this->assertDatabaseHas('domains', [
            'kode' => 'Z',
            'nama' => 'Domain Uji Coba Baru',
        ]);
    }

    public function test_tambah_domain_error_jika_melebihi_bobot_100(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paket = PaketInstrumen::where('kerangka_id', $kerangka->id)->first();

        $response = $this->actingAs($admin)->post(route('domain.store'), [
            'kerangka_id'        => $kerangka->id,
            'paket_instrumen_id' => $paket?->id,
            'kode'               => 'X',
            'nama'               => 'Domain Melebihi Bobot',
            'bobot'              => 50.0,
        ]);

        $response->assertSessionHas('galat');
        $this->assertDatabaseMissing('domains', ['kode' => 'X']);
    }

    public function test_kode_domain_tidak_boleh_duplikat(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paket = PaketInstrumen::where('kerangka_id', $kerangka->id)->first();

        // Ambil domain pertama yang sudah ada (misal A)
        $domainAda = Domain::where('kerangka_id', $kerangka->id)->first();
        $this->assertNotNull($domainAda);

        // Coba tambahkan domain dengan kode yang sama
        $response = $this->actingAs($admin)->post(route('domain.store'), [
            'kerangka_id'        => $kerangka->id,
            'paket_instrumen_id' => $paket?->id,
            'kode'               => $domainAda->kode,
            'nama'               => 'Duplikat Domain',
            'bobot'              => 10,
        ]);

        $response->assertSessionHas('galat');
        $this->assertTrue(str_contains(session('galat'), 'tidak boleh duplikat'));
    }

    public function test_bisa_ubah_domain(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $domain = Domain::first();

        $response = $this->actingAs($admin)->patch(route('domain.update', $domain), [
            'kode'   => $domain->kode,
            'nama'   => 'Nama Domain Baru Diedit',
            'bobot'  => 25.0,
            'urutan' => $domain->urutan,
        ]);

        $response->assertSessionHas('ok');
        $this->assertDatabaseHas('domains', [
            'id'   => $domain->id,
            'nama' => 'Nama Domain Baru Diedit',
        ]);
    }
}
