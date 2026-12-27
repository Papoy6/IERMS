<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\ForumTopik;
use App\Models\Kerangka;
use App\Models\Notifikasi;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class KomunikasiTest extends TestCase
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

    public function test_forum_tanya_jawab_dan_penutupan_topik(): void
    {
        $produsen = $this->akun('produsen@ierms.test');
        $walidata = $this->akun('walidata@ierms.test');

        $this->actingAs($produsen)->post(route('forum.store'), ['judul' => 'Cara tautkan bukti', 'isi' => 'Bagaimana caranya?', 'kategori' => 'tanya'])->assertRedirect();
        $topik = ForumTopik::firstOrFail();

        $this->actingAs($walidata)->post(route('forum.balas', $topik), ['isi' => 'Lewat menu Evidence.'])->assertSessionHas('ok');
        $this->assertTrue(Notifikasi::where('user_id', $produsen->id)->where('judul', 'Balasan baru')->exists());

        $this->actingAs($produsen)->patch(route('forum.tutup', $topik))->assertSessionHas('ok');
        $this->actingAs($walidata)->post(route('forum.balas', $topik), ['isi' => 'Tambahan'])->assertSessionHas('galat');
        $this->assertSame(1, $topik->balasans()->count());
    }

    public function test_pengumuman_hanya_untuk_admin(): void
    {
        $this->actingAs($this->akun('produsen@ierms.test'))
            ->post(route('forum.store'), ['judul' => 'Palsu', 'isi' => 'x', 'kategori' => 'pengumuman'])->assertForbidden();

        $this->actingAs($this->akun('superadmin@ierms.test'))
            ->post(route('forum.store'), ['judul' => 'Jadwal evaluasi', 'isi' => 'Periode dibuka.', 'kategori' => 'pengumuman'])->assertRedirect();

        $produsen = $this->akun('produsen@ierms.test');
        $this->assertTrue(Notifikasi::where('user_id', $produsen->id)->where('judul', 'Pengumuman baru')->exists());
    }

    public function test_notifikasi_hanya_bisa_dibaca_pemiliknya(): void
    {
        $walidata = $this->akun('walidata@ierms.test');
        $n = Notifikasi::create(['user_id' => $walidata->id, 'judul' => 'Uji', 'pesan' => 'Pesan', 'url' => '/review']);

        $this->actingAs($this->akun('produsen@ierms.test'))->post(route('notifikasi.baca', $n))->assertForbidden();

        $this->actingAs($walidata)->post(route('notifikasi.baca', $n))->assertRedirect('/review');
        $this->assertNotNull($n->fresh()->dibaca_at);
        $this->assertSame(0, $walidata->jumlahNotifikasiBaru());
    }

    public function test_pusat_pengetahuan_berisi_artikel_awal_dan_dikelola_admin(): void
    {
        $this->assertGreaterThan(5, Artikel::count());
        $this->actingAs($this->akun('produsen@ierms.test'))->get(route('artikel.index'))->assertOk()->assertSee('Pusat pengetahuan');
        $this->actingAs($this->akun('produsen@ierms.test'))->get(route('artikel.create'))->assertForbidden();

        $this->actingAs($this->akun('adminpusat@ierms.test'))
            ->post(route('artikel.store'), ['judul' => 'Panduan uji', 'kategori' => 'faq', 'isi' => 'Isi panduan'])->assertRedirect();
        $this->assertDatabaseHas('artikels', ['judul' => 'Panduan uji']);
    }

    public function test_lupa_dan_atur_ulang_kata_sandi(): void
    {
        Notification::fake();
        $user = $this->akun('walidata@ierms.test');

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('ok');
        Notification::assertSentTo($user, ResetPassword::class);

        // Email yang tidak terdaftar mendapat jawaban yang sama
        $this->post(route('password.email'), ['email' => 'tidakada@ierms.test'])->assertSessionHas('ok');

        $token = Password::createToken($user);
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('sandibaru123', $user->fresh()->password));
    }

    public function test_ganti_kata_sandi_di_profil_butuh_kata_sandi_saat_ini(): void
    {
        $user = $this->akun('produsen@ierms.test');

        $this->actingAs($user)->put(route('profil.update'), ['name' => $user->name, 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('profil.update'), ['name' => 'Nama Baru', 'current_password' => 'password', 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])
            ->assertSessionHas('ok');
        $this->assertTrue(Hash::check('sandibaru123', $user->fresh()->password));
        $this->assertSame('Nama Baru', $user->fresh()->name);
    }

    public function test_perintah_tutup_periode_menutup_periode_yang_lewat(): void
    {
        $epss = Kerangka::where('kode', 'EPSS')->firstOrFail();
        $p = Periode::create(['kerangka_id' => $epss->id, 'tahun' => 2020, 'nama' => 'EPSS 2020', 'tanggal_mulai' => '2020-01-01', 'tanggal_selesai' => '2020-03-31', 'status' => 'buka']);

        $this->artisan('ierms:tutup-periode')->assertSuccessful();

        $this->assertSame('tutup', $p->fresh()->status);
    }

    public function test_perintah_pengingat_memberi_tahu_produsen_yang_belum_mengajukan(): void
    {
        $epss = Kerangka::where('kode', 'EPSS')->firstOrFail();
        Periode::create(['kerangka_id' => $epss->id, 'tahun' => 2031, 'nama' => 'EPSS 2031', 'tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->addDays(3)->toDateString(), 'status' => 'buka']);

        $this->artisan('ierms:pengingat')->assertSuccessful();
        $produsen = $this->akun('produsen@ierms.test');
        $this->assertTrue(Notifikasi::where('user_id', $produsen->id)->where('judul', 'Pengingat tenggat EPSS 2031')->exists());

        // Dijalankan ulang pada hari yang sama tidak menggandakan pengingat
        $this->artisan('ierms:pengingat')->assertSuccessful();
        $this->assertSame(1, Notifikasi::where('user_id', $produsen->id)->where('judul', 'Pengingat tenggat EPSS 2031')->count());
    }

    public function test_dashboard_nasional_memuat_kerangka_aktif(): void
    {
        $this->actingAs($this->akun('pimpinan@ierms.test'))->get(route('nasional.index'))
            ->assertOk()->assertSee('EPSS')->assertSee('SDI');
    }
}
