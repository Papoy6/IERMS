<?php

namespace Tests\Feature;

use App\Models\Asesmen;
use App\Models\Indikator;
use App\Models\Instansi;
use App\Models\Jawaban;
use App\Models\Kerangka;
use App\Models\Notifikasi;
use App\Models\Periode;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdministrasiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('email', 'superadmin@ierms.test')->firstOrFail();
    }

    public function test_super_admin_membuat_pengguna_baru(): void
    {
        $data = [
            'name' => 'Walidata Baru', 'email' => 'baru@ierms.test',
            'role_id' => Role::where('kode', 'walidata')->value('id'),
            'instansi_id' => Instansi::where('kode', 'PROV-1')->value('id'),
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'is_active' => 1,
        ];

        $this->actingAs($this->admin)->post(route('pengguna.store'), $data)->assertRedirect(route('pengguna.index'));

        $user = User::where('email', 'baru@ierms.test')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertTrue($user->is_active);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'user_dibuat']);
    }

    public function test_peran_selain_admin_wajib_punya_instansi(): void
    {
        $this->actingAs($this->admin)->post(route('pengguna.store'), [
            'name' => 'Tanpa Instansi', 'email' => 'x@ierms.test',
            'role_id' => Role::where('kode', 'produsen_data')->value('id'),
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('instansi_id');

        $this->assertDatabaseMissing('users', ['email' => 'x@ierms.test']);
    }

    public function test_email_pengguna_harus_unik(): void
    {
        $this->actingAs($this->admin)->post(route('pengguna.store'), [
            'name' => 'Ganda', 'email' => 'walidata@ierms.test',
            'role_id' => Role::where('kode', 'super_admin')->value('id'),
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');
    }

    public function test_tidak_bisa_menonaktifkan_akun_sendiri(): void
    {
        $this->actingAs($this->admin)->patch(route('pengguna.aktif', $this->admin))->assertSessionHas('galat');
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_menonaktifkan_dan_mereset_kata_sandi_pengguna_lain(): void
    {
        $u = User::where('email', 'pimpinan@ierms.test')->firstOrFail();

        $this->actingAs($this->admin)->patch(route('pengguna.aktif', $u))->assertSessionHas('ok');
        $this->assertFalse($u->fresh()->is_active);

        $this->actingAs($this->admin)->post(route('pengguna.reset', $u))->assertSessionHas('ok');
        $this->assertFalse(Hash::check('password', $u->fresh()->password));
    }

    public function test_instansi_yang_punya_pengguna_tidak_bisa_dihapus(): void
    {
        $dipakai = Instansi::where('kode', 'KEM-A')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('instansi.destroy', $dipakai))->assertSessionHas('galat');
        $this->assertDatabaseHas('instansis', ['id' => $dipakai->id]);

        $this->actingAs($this->admin)->post(route('instansi.store'), ['kode' => 'BARU-1', 'nama' => 'Instansi Baru', 'jenis' => 'daerah'])->assertRedirect();
        $baru = Instansi::where('kode', 'BARU-1')->firstOrFail();
        $this->actingAs($this->admin)->post(route('instansi.unit.store', $baru), ['nama' => 'Bagian Data'])->assertSessionHas('ok');
        $this->assertDatabaseHas('unit_kerjas', ['instansi_id' => $baru->id, 'nama' => 'Bagian Data']);
        $this->actingAs($this->admin)->delete(route('instansi.destroy', $baru))->assertRedirect(route('instansi.index'));
        $this->assertDatabaseMissing('instansis', ['id' => $baru->id]);
    }

    public function test_periode_baru_dibuka_memberi_tahu_produsen_data(): void
    {
        $epss = Kerangka::where('kode', 'EPSS')->firstOrFail();

        $this->actingAs($this->admin)->post(route('periode.store'), [
            'kerangka_id' => $epss->id, 'tahun' => 2027, 'tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2027-03-31', 'status' => 'buka',
        ])->assertSessionHas('ok');

        $this->assertDatabaseHas('periodes', ['kerangka_id' => $epss->id, 'tahun' => 2027, 'status' => 'buka']);
        $produsen = User::where('email', 'produsen@ierms.test')->firstOrFail();
        $this->assertTrue(Notifikasi::where('user_id', $produsen->id)->where('judul', 'Periode dibuka')->exists());

        // Periode ganda ditolak
        $this->actingAs($this->admin)->post(route('periode.store'), [
            'kerangka_id' => $epss->id, 'tahun' => 2027, 'tanggal_mulai' => '2027-01-01', 'tanggal_selesai' => '2027-03-31', 'status' => 'draft',
        ])->assertSessionHasErrors('tahun');

        $p = Periode::where('kerangka_id', $epss->id)->where('tahun', 2027)->firstOrFail();
        $this->actingAs($this->admin)->patch(route('periode.update', $p), ['status' => 'tutup'])->assertSessionHas('ok');
        $this->assertSame('tutup', $p->fresh()->status);
    }

    public function test_asesmen_tidak_bisa_dimulai_pada_periode_yang_tutup(): void
    {
        $produsen = User::where('email', 'produsen@ierms.test')->firstOrFail();
        $p = Periode::whereHas('kerangka', fn ($q) => $q->where('kode', 'EPSS'))->where('tahun', 2026)->firstOrFail();
        $p->update(['status' => 'tutup']);

        $this->actingAs($produsen)->post(route('asesmen.store'), ['periode_id' => $p->id])->assertStatus(422);
        $this->assertSame(0, Asesmen::count());
    }

    public function test_formulir_dinamis_menambah_indikator_pada_kerangka_baru(): void
    {
        $adminPusat = User::where('email', 'adminpusat@ierms.test')->firstOrFail();
        $pemdi = Kerangka::where('kode', 'PEMDI')->firstOrFail();

        $this->actingAs($adminPusat)->post(route('instrumen.domain.store', $pemdi), ['nama' => 'Domain uji', 'bobot' => 100])->assertSessionHas('ok');
        $domain = $pemdi->domains()->firstOrFail();
        $this->actingAs($adminPusat)->post(route('instrumen.aspek.store', $domain), ['nama' => 'Aspek uji', 'bobot' => 100])->assertSessionHas('ok');
        $aspek = $domain->aspeks()->firstOrFail();
        $this->actingAs($adminPusat)->post(route('instrumen.indikator.store', $aspek), ['nama' => 'Indikator uji', 'bobot' => 100])->assertSessionHas('ok');

        $indikator = Indikator::where('aspek_id', $aspek->id)->firstOrFail();
        $this->assertSame('P1', $indikator->kode);
        $this->assertCount(5, $indikator->kriterias);                 // lima tingkat dibuat otomatis
        $this->assertEquals(1.0, (float) $indikator->bobot_efektif);  // 100 x 100 x 100 / 1.000.000

        // Mengubah bobot domain menghitung ulang bobot efektif
        $this->actingAs($adminPusat)->patch(route('instrumen.domain.update', $domain), ['nama' => 'Domain uji', 'bobot' => 50])->assertSessionHas('ok');
        $this->assertEquals(0.5, (float) $indikator->fresh()->bobot_efektif);
    }

    public function test_indikator_yang_sudah_dijawab_tidak_bisa_dihapus(): void
    {
        $adminPusat = User::where('email', 'adminpusat@ierms.test')->firstOrFail();
        $e1 = Indikator::where('kode', 'E1')->firstOrFail();
        $periode = Periode::whereHas('kerangka', fn ($q) => $q->where('kode', 'EPSS'))->firstOrFail();
        $asesmen = Asesmen::create(['periode_id' => $periode->id, 'instansi_id' => Instansi::value('id'), 'status' => 'draft']);
        Jawaban::create(['asesmen_id' => $asesmen->id, 'indikator_id' => $e1->id, 'nilai_mandiri' => 3, 'status' => 'draft']);

        $this->actingAs($adminPusat)->delete(route('instrumen.indikator.destroy', $e1))->assertSessionHas('galat');
        $this->assertDatabaseHas('indikators', ['id' => $e1->id]);
    }

    public function test_kriteria_sdi_dapat_ditambah_tetapi_tingkat_epss_tetap_lima(): void
    {
        $adminPusat = User::where('email', 'adminpusat@ierms.test')->firstOrFail();
        $s1 = Indikator::where('kode', 'S1')->firstOrFail();
        $e1 = Indikator::where('kode', 'E1')->firstOrFail();
        $sebelum = $s1->kriterias()->count();

        $this->actingAs($adminPusat)->post(route('instrumen.kriteria.store', $s1), ['teks' => 'Kriteria baru', 'bukti_dukung' => 'Dokumen uji', 'berlaku_untuk' => 'semua'])->assertSessionHas('ok');
        $this->assertSame($sebelum + 1, $s1->kriterias()->count());

        $this->actingAs($adminPusat)->post(route('instrumen.kriteria.store', $e1), ['teks' => 'Tambahan', 'berlaku_untuk' => 'semua'])->assertStatus(422);
    }
}
