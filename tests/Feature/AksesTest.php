<?php

namespace Tests\Feature;

use App\Models\Asesmen;
use App\Models\Instansi;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function akun(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach (['/asesmen', '/evidence', '/review', '/laporan', '/forum', '/nasional'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_produsen_data_tidak_bisa_membuka_halaman_walidata_dan_admin(): void
    {
        $u = $this->akun('produsen@ierms.test');

        foreach (['/review', '/admin/audit', '/admin/pengguna', '/admin/periode', '/nasional', '/laporan', '/instrumen/EPSS'] as $url) {
            $this->actingAs($u)->get($url)->assertForbidden();
        }
        $this->actingAs($u)->get('/asesmen')->assertOk();
        $this->actingAs($u)->get('/evidence')->assertOk();
    }

    public function test_walidata_dapat_review_tetapi_tidak_mengisi(): void
    {
        $u = $this->akun('walidata@ierms.test');

        $this->actingAs($u)->get('/review')->assertOk();
        $this->actingAs($u)->get('/asesmen')->assertOk();
        $this->actingAs($u)->post('/asesmen', ['periode_id' => Periode::value('id')])->assertForbidden();
    }

    public function test_pimpinan_melihat_nasional_dan_laporan_tetapi_tidak_asesmen(): void
    {
        $u = $this->akun('pimpinan@ierms.test');

        $this->actingAs($u)->get('/nasional')->assertOk();
        $this->actingAs($u)->get('/laporan')->assertOk();
        $this->actingAs($u)->get('/asesmen')->assertForbidden();
    }

    public function test_super_admin_membuka_halaman_administrasi(): void
    {
        $u = $this->akun('superadmin@ierms.test');

        foreach (['/admin/audit', '/admin/pengguna', '/admin/instansi', '/admin/periode', '/instrumen/EPSS', '/nasional', '/pengetahuan'] as $url) {
            $this->actingAs($u)->get($url)->assertOk();
        }
    }

    public function test_admin_pusat_mengelola_instrumen_tetapi_bukan_pengguna(): void
    {
        $u = $this->akun('adminpusat@ierms.test');

        $this->actingAs($u)->get('/instrumen/SDI')->assertOk();
        $this->actingAs($u)->get('/admin/pengguna')->assertForbidden();
    }

    public function test_data_instansi_lain_tidak_bisa_dibuka(): void
    {
        $produsen = $this->akun('produsen@ierms.test');
        $lain = Instansi::where('kode', 'PROV-1')->firstOrFail();
        $periode = Periode::whereHas('kerangka', fn ($q) => $q->where('kode', 'EPSS'))->firstOrFail();
        $asesmen = Asesmen::create(['periode_id' => $periode->id, 'instansi_id' => $lain->id, 'status' => 'draft']);

        $this->actingAs($produsen)->get(route('asesmen.show', $asesmen))->assertForbidden();
        $this->actingAs($produsen)->get(route('profilinstansi.show', $lain))->assertForbidden();
    }
}
