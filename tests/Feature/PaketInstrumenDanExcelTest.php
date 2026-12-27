<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Indikator;
use App\Models\Kerangka;
use App\Models\PaketInstrumen;
use App\Models\Periode;
use App\Models\User;
use App\Services\PaketInstrumenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PaketInstrumenDanExcelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_bisa_membuat_paket_per_tahun(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();

        $response = $this->actingAs($admin)->post(route('instrumen.paket.store', $kerangka), [
            'tahun' => 2028,
            'nama'  => 'EPSS 2028 Eksperimental',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('paket_instrumens', [
            'kerangka_id' => $kerangka->id,
            'tahun'       => 2028,
            'nama'        => 'EPSS 2028 Eksperimental',
        ]);
    }

    public function test_admin_bisa_kloning_paket_dari_tahun_lalu(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paket2026 = PaketInstrumen::where('kerangka_id', $kerangka->id)->where('tahun', 2026)->first();

        $response = $this->actingAs($admin)->post(route('instrumen.paket.store', $kerangka), [
            'tahun'        => 2029,
            'nama'         => 'EPSS 2029 Kloning',
            'kloning_dari' => $paket2026->id,
        ]);

        $response->assertRedirect();
        $paket2029 = PaketInstrumen::where('kerangka_id', $kerangka->id)->where('tahun', 2029)->first();
        $this->assertNotNull($paket2029);
        $this->assertEquals($paket2026->domains()->count(), $paket2029->domains()->count());
    }

    public function test_resolusi_paket_menggunakan_paket_lama_jika_tidak_ada_perubahan(): void
    {
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paket2026 = PaketInstrumen::where('kerangka_id', $kerangka->id)->where('tahun', 2026)->first();
        $paket2026->hash = $paket2026->hitungHash();
        $paket2026->save();

        // Cari resolusi untuk tahun 2030 (belum ada paket 2030)
        $resolusi = PaketInstrumenService::resolusiPaketUntukTahun($kerangka, 2030);

        // Harus menggunakan paket tahun lama (2026) karena tidak ada perubahan
        $this->assertEquals($paket2026->id, $resolusi['paket']->id);
        $this->assertFalse($resolusi['ada_perubahan']);
    }

    public function test_resolusi_paket_menggunakan_paket_baru_jika_ada_perubahan(): void
    {
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paket2026 = PaketInstrumen::where('kerangka_id', $kerangka->id)->where('tahun', 2026)->first();
        $paket2026->hash = $paket2026->hitungHash();
        $paket2026->save();

        // Buat paket tahun 2031 yang berbeda isinya (ada perubahan)
        $paket2031 = PaketInstrumen::create([
            'kerangka_id' => $kerangka->id,
            'tahun'       => 2031,
            'nama'        => 'EPSS 2031 Berubah',
            'status'      => 'aktif',
            'sumber'      => 'manual',
        ]);
        // Tambahkan domain baru sehingga hash berubah
        $paket2031->domains()->create([
            'kerangka_id' => $kerangka->id,
            'kode'        => 'X',
            'nama'        => 'Domain Baru Berbeda',
            'bobot'       => 10,
            'urutan'      => 99,
        ]);
        $paket2031->hash = $paket2031->hitungHash();
        $paket2031->save();

        $this->assertNotEquals($paket2026->hash, $paket2031->hash);

        // Resolusi untuk tahun 2031 harus menggunakan paket tahun baru!
        $resolusi = PaketInstrumenService::resolusiPaketUntukTahun($kerangka, 2031);

        $this->assertEquals($paket2031->id, $resolusi['paket']->id);
        $this->assertTrue($resolusi['ada_perubahan']);
    }

    public function test_import_tolak_jika_ada_kode_indikator_duplikat(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paket = PaketInstrumen::where('kerangka_id', $kerangka->id)->first();

        // Buat CSV dengan kode indikator duplikat 'E1'
        $csvContent = "domain_kode,domain_nama,domain_bobot,aspek_kode,aspek_nama,aspek_bobot,indikator_kode,indikator_nama,indikator_bobot,tingkat_1,tingkat_2,tingkat_3,tingkat_4,tingkat_5\n" .
            "A,Tata Kelola,50,A1,Kebijakan,50,E1,Indikator Satu,100,L1,L2,L3,L4,L5\n" .
            "A,Tata Kelola,50,A1,Kebijakan,50,E1,Indikator Duplikat,100,L1,L2,L3,L4,L5\n";

        $file = UploadedFile::fake()->createWithContent('instrumen_duplikat.csv', $csvContent);

        $response = $this->actingAs($admin)->post(route('instrumen.paket.import.store', [$kerangka, $paket]), [
            'file' => $file,
            'mode' => 'ganti',
        ]);

        $response->assertSessionHas('galat');
        $this->assertTrue(str_contains(session('galat'), 'Duplikat kode indikator'));
    }

    public function test_import_berhasil_dengan_file_valid(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        
        // Buat paket draft baru kosong
        $paket = PaketInstrumen::create([
            'kerangka_id' => $kerangka->id,
            'tahun'       => 2035,
            'nama'        => 'EPSS 2035 Fresh',
            'status'      => 'draft',
            'sumber'      => 'manual',
        ]);

        $csvContent = "domain_kode,domain_nama,domain_bobot,aspek_kode,aspek_nama,aspek_bobot,indikator_kode,indikator_nama,indikator_bobot,tingkat_1,tingkat_2,tingkat_3,tingkat_4,tingkat_5\n" .
            "A,Tata Kelola Data,60,A1,Kebijakan Data,100,EX1,Peraturan Data Sektoral,100,Tk1,Tk2,Tk3,Tk4,Tk5\n" .
            "B,Kelembagaan,40,B1,SDM Data,100,EX2,Kapasitas SDM,100,Tk1,Tk2,Tk3,Tk4,Tk5\n";

        $file = UploadedFile::fake()->createWithContent('instrumen_valid.csv', $csvContent);

        $response = $this->actingAs($admin)->post(route('instrumen.paket.import.store', [$kerangka, $paket]), [
            'file' => $file,
            'mode' => 'ganti',
        ]);

        $response->assertSessionHas('ok');
        $this->assertDatabaseHas('indikators', [
            'kode' => 'EX1',
            'nama' => 'Peraturan Data Sektoral',
        ]);
        $this->assertDatabaseHas('indikators', [
            'kode' => 'EX2',
            'nama' => 'Kapasitas SDM',
        ]);
    }

    public function test_pembuatan_periode_otomatis_memakai_paket_lama_jika_tidak_ada_perubahan(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paket2026 = PaketInstrumen::where('kerangka_id', $kerangka->id)->where('tahun', 2026)->first();

        // Buat periode untuk tahun 2038 tanpa membuat paket baru
        $response = $this->actingAs($admin)->post(route('periode.store'), [
            'kerangka_id'     => $kerangka->id,
            'tahun'           => 2038,
            'tanggal_mulai'   => '2038-01-01',
            'tanggal_selesai' => '2038-12-31',
            'status'          => 'buka',
        ]);

        $response->assertSessionHas('ok');
        $periode = Periode::where('kerangka_id', $kerangka->id)->where('tahun', 2038)->first();
        $this->assertNotNull($periode);
        // Memakai paket lama 2026
        $this->assertEquals($paket2026->id, $periode->paket_instrumen_id);
    }

    public function test_pembuatan_periode_otomatis_memakai_paket_baru_jika_ada_perubahan(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();

        // Buat paket tahun 2039 dengan perubahan isi
        $paket2039 = PaketInstrumen::create([
            'kerangka_id' => $kerangka->id,
            'tahun'       => 2039,
            'nama'        => 'EPSS 2039 Revisi',
            'status'      => 'aktif',
            'sumber'      => 'manual',
        ]);
        $paket2039->domains()->create([
            'kerangka_id' => $kerangka->id,
            'kode'        => 'Y',
            'nama'        => 'Domain Khusus 2039',
            'bobot'       => 20,
            'urutan'      => 10,
        ]);
        $paket2039->hash = $paket2039->hitungHash();
        $paket2039->save();

        // Buat periode 2039
        $response = $this->actingAs($admin)->post(route('periode.store'), [
            'kerangka_id'     => $kerangka->id,
            'tahun'           => 2039,
            'tanggal_mulai'   => '2039-01-01',
            'tanggal_selesai' => '2039-12-31',
            'status'          => 'buka',
        ]);

        $response->assertSessionHas('ok');
        $periode = Periode::where('kerangka_id', $kerangka->id)->where('tahun', 2039)->first();
        $this->assertNotNull($periode);
        // Memakai paket baru 2039!
        $this->assertEquals($paket2039->id, $periode->paket_instrumen_id);
    }

    public function test_import_dengan_semicolon_dan_bom_utf8_berhasil(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'SDI')->first();
        $paket = PaketInstrumen::where('kerangka_id', $kerangka->id)->first();

        // Buat file CSV dengan BOM UTF-8 dan pemisah titik koma (semicolon)
        $bom = pack('H*', 'EFBBBF');
        $csvContent = $bom . "Domain_Kode;Domain_Nama;Domain_Bobot;Aspek_Kode;Aspek_Nama;Aspek_Bobot;Kode_Indikator;Nama_Indikator;Bobot_Indikator;Kriteria;Bukti_Dukung;Berlaku_Untuk\n" .
            "A;Tata Kelola Data SDI;50;A1;Kelembagaan;100;SX1;Regulasi Daerah Satu Data;10;Ada Perda;Salinan SK;semua\n";

        $file = UploadedFile::fake()->createWithContent('sdi_semicolon.csv', $csvContent);

        $response = $this->actingAs($admin)->post(route('instrumen.paket.import.store', [$kerangka, $paket]), [
            'file' => $file,
            'mode' => 'tambah',
        ]);

        $response->assertSessionHas('ok');
        $this->assertDatabaseHas('indikators', [
            'kode' => 'SX1',
            'nama' => 'Regulasi Daerah Satu Data',
        ]);
    }

    public function test_import_dengan_kolom_kurang_menghasilkan_pesan_galat_ramah(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'SDI')->first();
        $paket = PaketInstrumen::where('kerangka_id', $kerangka->id)->first();

        // File dengan header salah / tidak ada domain_kode
        $csvContent = "random_header_1,random_header_2,random_header_3\nval1,val2,val3\n";
        $file = UploadedFile::fake()->createWithContent('invalid_headers.csv', $csvContent);

        $response = $this->actingAs($admin)->post(route('instrumen.paket.import.store', [$kerangka, $paket]), [
            'file' => $file,
            'mode' => 'tambah',
        ]);

        // Tidak boleh throw 500! Harus redirect back dengan flash galat
        $response->assertSessionHas('galat');
        $this->assertTrue(str_contains(session('galat'), 'Kolom wajib tidak ditemukan'));
    }

    public function test_hanya_satu_paket_aktif_per_kerangka(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paketLama = PaketInstrumen::where('kerangka_id', $kerangka->id)->where('status', 'aktif')->firstOrFail();

        $paketBaru = PaketInstrumen::create([
            'kerangka_id' => $kerangka->id,
            'tahun'       => 2032,
            'nama'        => 'EPSS 2032 Baru',
            'status'      => 'draft',
            'sumber'      => 'kloning',
        ]);
        PaketInstrumenService::kloningDari($paketLama, $paketBaru);

        $this->actingAs($admin)
            ->patch(route('instrumen.paket.aktifkan', [$kerangka, $paketBaru]))
            ->assertRedirect();

        $this->assertEquals('draft', $paketLama->fresh()->status);
        $this->assertEquals('aktif', $paketBaru->fresh()->status);
    }

    public function test_batch_update_instrumen_json_tanpa_refresh(): void
    {
        $admin = User::whereHas('role', fn ($r) => $r->where('kode', 'super_admin'))->first();
        $kerangka = Kerangka::where('kode', 'EPSS')->first();
        $paket = PaketInstrumen::where('kerangka_id', $kerangka->id)->firstOrFail();
        $domains = $paket->domains()->with('aspeks')->get();
        $this->assertGreaterThanOrEqual(2, $domains->count());

        $d1 = $domains[0];
        $d2 = $domains[1];

        // Kirim total bobot > 100% -> harus ditolak dengan 422 JSON dan rollback
        $gagal = $this->actingAs($admin)->patchJson(route('instrumen.paket.batch', [$kerangka, $paket]), [
            'domains' => [
                $d1->id => ['kode' => $d1->kode, 'nama' => $d1->nama, 'bobot' => 95],
                $d2->id => ['kode' => $d2->kode, 'nama' => $d2->nama, 'bobot' => 50],
            ],
        ]);
        $gagal->assertStatus(422)->assertJson(['ok' => false]);

        // Kirim perubahan valid (total tetap 100% dan aspek menyesuaikan) -> harus 200 JSON
        $domainPayload = [];
        $aspekPayload  = [];
        foreach ($domains as $idx => $d) {
            $bobotBaru = $idx === 0 ? (float) $d->bobot + 1 : ($idx === 1 ? max(0, (float) $d->bobot - 1) : (float) $d->bobot);
            $domainPayload[$d->id] = ['kode' => $d->kode, 'nama' => $d->nama, 'bobot' => $bobotBaru];
            if ($d->aspeks->isNotEmpty()) {
                $firstAspek = $d->aspeks->first();
                $selisih = $bobotBaru - (float) $d->bobot;
                foreach ($d->aspeks as $aIdx => $a) {
                    $aspekPayload[$a->id] = [
                        'kode'  => $a->kode,
                        'nama'  => $a->nama,
                        'bobot' => $aIdx === 0 ? max(0, (float) $firstAspek->bobot + $selisih) : (float) $a->bobot,
                    ];
                }
            }
        }

        $sukses = $this->actingAs($admin)->patchJson(route('instrumen.paket.batch', [$kerangka, $paket]), [
            'domains' => $domainPayload,
            'aspeks'  => $aspekPayload,
        ]);
        $sukses->assertOk()->assertJson(['ok' => true]);
    }
}
