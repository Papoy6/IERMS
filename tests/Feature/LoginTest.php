<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_berhasil_dengan_akun_demo(): void
    {
        $this->post('/login', ['email' => 'walidata@ierms.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertNotNull(User::where('email', 'walidata@ierms.test')->value('last_login_at'));
    }

    public function test_kata_sandi_salah_ditolak(): void
    {
        $this->from('/login')->post('/login', ['email' => 'walidata@ierms.test', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        User::where('email', 'pimpinan@ierms.test')->update(['is_active' => false]);

        $this->from('/login')->post('/login', ['email' => 'pimpinan@ierms.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_dikunci_setelah_lima_kali_gagal(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'walidata@ierms.test', 'password' => 'salah']);
        }

        // Percobaan keenam ditolak walau kata sandinya benar
        $this->post('/login', ['email' => 'walidata@ierms.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $this->post('/login', ['email' => 'walidata@ierms.test', 'password' => 'password']);
        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_dan_logout_tercatat_di_audit_trail(): void
    {
        $this->post('/login', ['email' => 'walidata@ierms.test', 'password' => 'password']);
        $this->post('/logout');

        $this->assertDatabaseHas('audit_logs', ['aksi' => 'login']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'logout']);
    }
}
