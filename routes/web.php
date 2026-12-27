<?php

use App\Http\Controllers\ArtikelController;
use App\Http\Controllers\AsesmenController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\GapController;
use App\Http\Controllers\InstansiController;
use App\Http\Controllers\InstrumenController;
use App\Http\Controllers\KerangkaController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\NasionalController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PeriodeController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProfilInstansiController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'lupa'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'kirim'])->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [PasswordResetController::class, 'formReset'])->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Akun sendiri
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

    // Instrumen (lihat: semua peran)
    Route::get('/kerangka', [KerangkaController::class, 'index'])->name('kerangka.index');
    Route::get('/kerangka/{kerangka:kode}', [KerangkaController::class, 'show'])->name('kerangka.show');

    // Asesmen dan evidence: Produsen Data mengisi, Walidata dan Super Admin dapat melihat
    Route::middleware('role:super_admin,produsen_data,walidata')->group(function () {
        Route::get('/asesmen', [AsesmenController::class, 'index'])->name('asesmen.index');
        Route::get('/asesmen/{asesmen}', [AsesmenController::class, 'show'])->name('asesmen.show');

        Route::get('/evidence', [EvidenceController::class, 'index'])->name('evidence.index');
        Route::post('/evidence', [EvidenceController::class, 'store'])->name('evidence.store');
        Route::get('/evidence/{evidence}/unduh', [EvidenceController::class, 'unduh'])->name('evidence.unduh');
        Route::delete('/evidence/{evidence}', [EvidenceController::class, 'destroy'])->name('evidence.destroy');
    });
    Route::middleware('role:super_admin,produsen_data')->group(function () {
        Route::post('/asesmen', [AsesmenController::class, 'store'])->name('asesmen.store');
        Route::post('/asesmen/{asesmen}/jawaban/{indikator}', [AsesmenController::class, 'simpan'])->name('asesmen.simpan');
        Route::post('/asesmen/{asesmen}/jawaban/{indikator}/tarik', [AsesmenController::class, 'tarik'])->name('asesmen.tarik');
        Route::post('/asesmen/{asesmen}/ajukan', [AsesmenController::class, 'ajukan'])->name('asesmen.ajukan');
    });

    // Review dan scoring: Walidata
    Route::middleware('role:super_admin,walidata')->group(function () {
        Route::get('/review', [ReviewController::class, 'index'])->name('review.index');
        Route::get('/review/{asesmen}', [ReviewController::class, 'show'])->name('review.show');
        Route::post('/review/{asesmen}/jawaban/{jawaban}/setujui', [ReviewController::class, 'setujui'])->name('review.setujui');
        Route::post('/review/{asesmen}/jawaban/{jawaban}/kembalikan', [ReviewController::class, 'kembalikan'])->name('review.kembalikan');
        Route::post('/review/{asesmen}/jawaban/{jawaban}/buka-kembali', [ReviewController::class, 'bukaKembali'])->name('review.bukakembali');
    });

    // Gap dan tindakan (semua peran, dibatasi di dalam controller)
    Route::get('/gap', [GapController::class, 'index'])->name('gap.index');
    Route::post('/gap/tindakan', [GapController::class, 'store'])->name('tindakan.store');
    Route::patch('/tindakan/{tindakan}', [GapController::class, 'update'])->name('tindakan.update');

    // Laporan
    Route::middleware('role:super_admin,admin_pusat,walidata,pimpinan')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/csv', [LaporanController::class, 'csv'])->name('laporan.csv');
        Route::get('/laporan/excel', [LaporanController::class, 'xls'])->name('laporan.xls');
        Route::get('/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');

        Route::get('/profil-instansi', [ProfilInstansiController::class, 'index'])->name('profilinstansi.index');
        Route::get('/profil-instansi/{instansi}', [ProfilInstansiController::class, 'show'])->name('profilinstansi.show');
    });
    Route::get('/nasional', [NasionalController::class, 'index'])->middleware('role:super_admin,admin_pusat,pimpinan')->name('nasional.index');

    // Notifikasi
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.semua');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');

    // Forum dan helpdesk
    Route::get('/forum', [ForumController::class, 'index'])->name('forum.index');
    Route::post('/forum', [ForumController::class, 'store'])->name('forum.store');
    Route::get('/forum/{topik}', [ForumController::class, 'show'])->name('forum.show');
    Route::post('/forum/{topik}/balas', [ForumController::class, 'balas'])->name('forum.balas');
    Route::patch('/forum/{topik}/tutup', [ForumController::class, 'tutup'])->name('forum.tutup');

    // Pusat pengetahuan: semua membaca, admin mengelola
    Route::middleware('role:super_admin,admin_pusat')->group(function () {
        Route::get('/pengetahuan/baru', [ArtikelController::class, 'create'])->name('artikel.create');
        Route::post('/pengetahuan', [ArtikelController::class, 'store'])->name('artikel.store');
        Route::get('/pengetahuan/{artikel}/ubah', [ArtikelController::class, 'edit'])->name('artikel.edit');
        Route::put('/pengetahuan/{artikel}', [ArtikelController::class, 'update'])->name('artikel.update');
        Route::delete('/pengetahuan/{artikel}', [ArtikelController::class, 'destroy'])->name('artikel.destroy');

        // Kelola Domain
        Route::get('/kelola-domain', [\App\Http\Controllers\DomainController::class, 'index'])->name('domain.index');
        Route::post('/kelola-domain', [\App\Http\Controllers\DomainController::class, 'store'])->name('domain.store');
        Route::patch('/kelola-domain/{domain}', [\App\Http\Controllers\DomainController::class, 'update'])->name('domain.update');
        Route::delete('/kelola-domain/{domain}', [\App\Http\Controllers\DomainController::class, 'destroy'])->name('domain.destroy');

        // Paket Instrumen (per tahun)
        Route::get('/instrumen/{kerangka:kode}/paket', [\App\Http\Controllers\PaketInstrumenController::class, 'index'])->name('instrumen.paket.index');
        Route::post('/instrumen/{kerangka:kode}/paket', [\App\Http\Controllers\PaketInstrumenController::class, 'store'])->name('instrumen.paket.store');
        Route::get('/instrumen/{kerangka:kode}/paket/{paket}', [\App\Http\Controllers\PaketInstrumenController::class, 'edit'])->name('instrumen.paket.edit');
        Route::get('/instrumen/{kerangka:kode}/paket/{paket}/kelola', [\App\Http\Controllers\InstrumenController::class, 'kelolaHierarki'])->name('instrumen.kelola');
        Route::patch('/instrumen/{kerangka:kode}/paket/{paket}/batch', [\App\Http\Controllers\InstrumenController::class, 'batchUpdate'])->name('instrumen.paket.batch');
        Route::post('/instrumen/{kerangka:kode}/paket/{paket}/rumus-bobot', [\App\Http\Controllers\InstrumenController::class, 'terapkanRumusBobot'])->name('instrumen.paket.rumus-bobot');
        Route::post('/instrumen/{kerangka:kode}/paket/{paket}/periksa-bobot', [\App\Http\Controllers\InstrumenController::class, 'periksaBobot'])->name('instrumen.paket.periksa-bobot');
        Route::patch('/instrumen/{kerangka:kode}/paket/{paket}/aktifkan', [\App\Http\Controllers\PaketInstrumenController::class, 'aktifkan'])->name('instrumen.paket.aktifkan');
        Route::delete('/instrumen/{kerangka:kode}/paket/{paket}', [\App\Http\Controllers\PaketInstrumenController::class, 'destroy'])->name('instrumen.paket.destroy');

        // Import Excel & Template
        Route::get('/instrumen/{kerangka:kode}/paket/{paket}/import', [\App\Http\Controllers\PaketInstrumenController::class, 'importForm'])->name('instrumen.paket.import');
        Route::post('/instrumen/{kerangka:kode}/paket/{paket}/import', [\App\Http\Controllers\PaketInstrumenController::class, 'import'])->name('instrumen.paket.import.store');
        Route::get('/instrumen/{kerangka:kode}/template', [\App\Http\Controllers\PaketInstrumenController::class, 'template'])->name('instrumen.template');

        // Formulir dinamis: kelola instrumen
        Route::get('/instrumen/{kerangka:kode}', [InstrumenController::class, 'edit'])->name('instrumen.edit');
        Route::patch('/instrumen/{kerangka:kode}/pengaturan', [InstrumenController::class, 'pengaturan'])->name('instrumen.pengaturan');
        Route::post('/instrumen/{kerangka:kode}/domain', [InstrumenController::class, 'domainStore'])->name('instrumen.domain.store');
        Route::patch('/instrumen/domain/{domain}', [InstrumenController::class, 'domainUpdate'])->name('instrumen.domain.update');
        Route::delete('/instrumen/domain/{domain}', [InstrumenController::class, 'domainDestroy'])->name('instrumen.domain.destroy');
        Route::post('/instrumen/domain/{domain}/aspek', [InstrumenController::class, 'aspekStore'])->name('instrumen.aspek.store');
        Route::patch('/instrumen/aspek/{aspek}', [InstrumenController::class, 'aspekUpdate'])->name('instrumen.aspek.update');
        Route::delete('/instrumen/aspek/{aspek}', [InstrumenController::class, 'aspekDestroy'])->name('instrumen.aspek.destroy');
        Route::post('/instrumen/aspek/{aspek}/indikator', [InstrumenController::class, 'indikatorStore'])->name('instrumen.indikator.store');
        Route::patch('/instrumen/indikator/{indikator}', [InstrumenController::class, 'indikatorUpdate'])->name('instrumen.indikator.update');
        Route::delete('/instrumen/indikator/{indikator}', [InstrumenController::class, 'indikatorDestroy'])->name('instrumen.indikator.destroy');
        Route::post('/instrumen/indikator/{indikator}/kriteria', [InstrumenController::class, 'kriteriaStore'])->name('instrumen.kriteria.store');
        Route::patch('/instrumen/kriteria/{kriteria}', [InstrumenController::class, 'kriteriaUpdate'])->name('instrumen.kriteria.update');
        Route::delete('/instrumen/kriteria/{kriteria}', [InstrumenController::class, 'kriteriaDestroy'])->name('instrumen.kriteria.destroy');
    });
    Route::get('/pengetahuan', [ArtikelController::class, 'index'])->name('artikel.index');
    Route::get('/pengetahuan/{artikel}', [ArtikelController::class, 'show'])->name('artikel.show');

    // Administrasi (Super Admin)
    Route::middleware('role:super_admin')->prefix('admin')->group(function () {
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::get('/pengguna/baru', [PenggunaController::class, 'create'])->name('pengguna.create');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::get('/pengguna/{user}/ubah', [PenggunaController::class, 'edit'])->name('pengguna.edit');
        Route::put('/pengguna/{user}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::patch('/pengguna/{user}/aktif', [PenggunaController::class, 'aktif'])->name('pengguna.aktif');
        Route::post('/pengguna/{user}/reset', [PenggunaController::class, 'reset'])->name('pengguna.reset');

        Route::get('/instansi', [InstansiController::class, 'index'])->name('instansi.index');
        Route::post('/instansi', [InstansiController::class, 'store'])->name('instansi.store');
        Route::get('/instansi/{instansi}/ubah', [InstansiController::class, 'edit'])->name('instansi.edit');
        Route::put('/instansi/{instansi}', [InstansiController::class, 'update'])->name('instansi.update');
        Route::delete('/instansi/{instansi}', [InstansiController::class, 'destroy'])->name('instansi.destroy');
        Route::post('/instansi/{instansi}/unit', [InstansiController::class, 'unitStore'])->name('instansi.unit.store');
        Route::delete('/instansi/{instansi}/unit/{unit}', [InstansiController::class, 'unitDestroy'])->name('instansi.unit.destroy');

        Route::get('/periode', [PeriodeController::class, 'index'])->name('periode.index');
        Route::post('/periode', [PeriodeController::class, 'store'])->name('periode.store');
        Route::patch('/periode/{periode}', [PeriodeController::class, 'update'])->name('periode.update');
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
    });
});
