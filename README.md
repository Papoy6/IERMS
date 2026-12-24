# IERMS (Laravel 13)

Ruang kerja terpadu untuk evaluasi EPSS, SDI, Bhumandala, dan PEMDI. Tahap ini berisi **login, RBAC, skema database lengkap, dan data instrumen EPSS serta SDI**.

## Fitur

**Akses dan akun**
- Login, logout, pembatasan percobaan (5 kali per menit), hanya akun aktif.
- Lupa dan atur ulang kata sandi (tautan dikirim lewat email; saat pengembangan tertulis di `storage/logs/laravel.log`), ganti kata sandi di Profil saya.
- Kelola pengguna dan peran (Super Admin): tambah, ubah, aktif atau nonaktif, reset kata sandi sementara.
- Kelola instansi: data instansi, kontak Walidata, dan unit kerja.

**Penilaian**
- Formulir dinamis (Super Admin dan Admin Pusat): ubah domain, aspek, indikator, kriteria, bukti dukung, bobot, dan aktifkan kerangka baru. Bobot efektif dihitung ulang otomatis.
- Asesmen: Produsen Data mengisi nilai mandiri (EPSS: satu dari 5 tingkat, SDI: centang kriteria), menulis penjelasan, menyimpan draft, mengajukan, atau menarik kembali.
- Evidence: bukti dukung milik instansi (dengan berkas maks. 5 MB), ditautkan ke banyak indikator lintas kerangka.
- Review dan scoring: Walidata menyetujui (butuh minimal satu bukti), mengembalikan dengan catatan, atau membatalkan persetujuan. Indeks dan predikat dihitung ulang otomatis.
- Gap dan tindakan: gap dari indikator yang disetujui, rekomendasi, dan daftar tindakan dengan status.
- Periode evaluasi: buat dan ubah status draft, buka, tutup. Penutupan otomatis saat tanggal selesai lewat.

**Pemantauan dan pelaporan**
- Dashboard instansi, dashboard nasional (peringkat dan rata-rata per kerangka), dan profil instansi 360°.
- Laporan per instansi dan tahun: CSV, Excel, dan halaman cetak (simpan sebagai PDF dari browser).

**Komunikasi dan dukungan**
- Notifikasi dalam aplikasi: pengajuan, persetujuan, pengembalian, tindakan, periode dibuka, pengumuman, dan pengingat tenggat.
- Forum dan helpdesk (tanya jawab, bantuan teknis, pengumuman admin).
- Pusat pengetahuan: pedoman, regulasi, materi pelatihan, dan tanya jawab, sudah berisi bahan awal dari materi SDI dan EPSS.
- Audit trail: login, aksi penilaian, serta pembuatan, perubahan, dan penghapusan data inti oleh pengguna.

## Hak akses

| Halaman | Super Admin | Admin Pusat | Produsen Data | Walidata | Pimpinan |
|---|---|---|---|---|---|
| Dashboard, Kerangka, Gap dan Tindakan, Notifikasi, Forum, Pengetahuan | ya | ya | ya | ya | ya |
| Dashboard Nasional | ya | ya | tidak | tidak | ya |
| Profil Instansi, Laporan | ya | ya | tidak | ya | ya* |
| Asesmen (lihat) dan Evidence | ya | tidak | ya | ya | tidak |
| Asesmen (isi, ajukan, tarik) | ya | tidak | ya | tidak | tidak |
| Review dan Scoring, buat tindakan | ya | tidak | tidak | ya | tidak |
| Ubah status tindakan | ya | tidak | ya | ya | tidak |
| Ubah instrumen, kelola artikel | ya | ya | tidak | tidak | tidak |
| Pengguna, Instansi, Periode, Audit Trail | ya | tidak | tidak | tidak | tidak |

Produsen Data, Walidata, dan Pimpinan hanya melihat data instansinya sendiri, kecuali Dashboard Nasional yang hanya menampilkan indeks dan predikat. Super Admin dan Admin Pusat dapat memilih instansi.

## Kebutuhan

PHP 8.3 atau lebih baru, Composer, dan MySQL (atau SQLite). Di Windows, XAMPP sudah cukup.

## Menjalankan

```bash
composer install
cp .env.example .env          # Windows CMD: copy .env.example .env
php artisan key:generate
# buat database kosong bernama "ierms" di MySQL (phpMyAdmin atau: CREATE DATABASE ierms;)
php artisan migrate --seed
php artisan serve
```

Buka http://localhost:8000. Untuk mengulang dari nol: `php artisan migrate:fresh --seed`.

Tanpa MySQL: di `.env` ubah `DB_CONNECTION=sqlite` dan hapus baris `DB_HOST` sampai `DB_PASSWORD`, lalu buat berkas kosong `database/database.sqlite`.

## Akun demo (kata sandi: `password`)

| Email | Peran |
|---|---|
| superadmin@ierms.test | Super Admin |
| adminpusat@ierms.test | Admin Pusat |
| produsen@ierms.test | Produsen Data (Kementerian Contoh A) |
| walidata@ierms.test | Walidata (Kementerian Contoh A) |
| pimpinan@ierms.test | Pimpinan (Kementerian Contoh A) |

Akun ini hanya untuk pengembangan lokal. Ganti atau hapus sebelum dipakai di tempat lain.

## Skema database

| Kelompok | Tabel | Isi |
|---|---|---|
| Akses | `roles`, `instansis`, `users` | Peran, instansi (pusat/daerah), pengguna |
| Instrumen | `kerangkas`, `domains`, `aspeks`, `indikators`, `kriterias`, `predikats` | Struktur penilaian bertingkat, bobot, dan predikat resmi |
| Pelaksanaan | `periodes`, `asesmens`, `jawabans`, `jawaban_kriterias` | Periode evaluasi, asesmen per instansi, jawaban per indikator, centang kriteria (SDI) |
| Pendukung | `evidences`, `evidence_indikator`, `tindakans`, `audit_logs` | Bukti dukung yang bisa dipakai ulang, tindak lanjut, catatan aktivitas |
| Komunikasi dan organisasi | `unit_kerjas`, `notifikasis`, `forum_topiks`, `forum_balasans`, `artikels` | Unit kerja instansi, notifikasi, forum dan helpdesk, pusat pengetahuan |

Total 22 tabel aplikasi (di luar tabel bawaan Laravel seperti `sessions`, `cache`, dan `jobs`).

Catatan desain:

- **Dua jenis nilai.** EPSS memakai tingkat 1 sampai 5 (`jawabans.nilai_mandiri` dan `nilai_verifikasi`, dengan lima baris `kriterias.level`). SDI memakai persentase kriteria terpenuhi (`persen_*`, dengan centang di `jawaban_kriterias`). Jenis ini diatur di `kerangkas.jenis_nilai`.
- **Bobot efektif.** `indikators.bobot_efektif` sudah dihitung (domain x aspek x indikator untuk EPSS, bobot mutlak untuk SDI). Indeks = jumlah(bobot_efektif x nilai) / jumlah(bobot_efektif) atas indikator yang sudah disetujui.
- **Predikat.** Tabel `predikats` memuat batas resmi tiap kerangka. Pakai `$kerangka->predikatUntuk($nilai)`.
- **Kriteria khusus Pusat atau Daerah** (SDI) disimpan di `kriterias.berlaku_untuk`, dicocokkan dengan `instansis.jenis`.
- **Evidence** milik instansi dan ditautkan ke banyak indikator lewat `evidence_indikator`, sehingga satu dokumen bisa dipakai lintas kerangka dan periode.
- **Bhumandala dan PEMDI** sudah ada sebagai kerangka tetapi kosong (`aktif = false`) sampai instrumennya tersedia. Admin dapat menyusunnya lewat halaman Ubah instrumen, atau lewat seeder baru dengan pola `KerangkaSeeder`.
- **Audit trail otomatis.** Trait `Diaudit` mencatat pembuatan, perubahan, dan penghapusan pada model inti (pengguna, instansi, kerangka, domain, aspek, indikator, kriteria, unit kerja, artikel) bila dilakukan pengguna yang login. Seeder dan perintah artisan tidak dicatat.

## Struktur penting

```
app/Http/Controllers/   satu controller per fitur (Asesmen, Evidence, Review, Gap, Laporan, Nasional,
                        ProfilInstansi, Instrumen, Pengguna, Instansi, Periode, Forum, Artikel, Notifikasi, ...)
app/Http/Middleware/    RoleMiddleware (alias "role" di bootstrap/app.php)
app/Models/             satu model per tabel, trait Concerns/Diaudit, dan AuditLog::catat()
app/Services/           Scoring (indeks dan gap), Instrumen (bobot efektif), Notifier
app/Support/            Hitung (rumus murni, mudah diuji), Tampil (format angka)
app/Console/Commands/   ierms:pengingat, ierms:tutup-periode
database/migrations/    skema
database/seeders/       Role, Instansi, User, Kerangka (membaca database/data/instrumen.json), Periode, Artikel, DemoAsesmen
resources/views/        layout, halaman per fitur
tests/                  Unit (rumus) dan Feature (alur, akses, administrasi, komunikasi)
```

## Alur uji cepat

1. Login sebagai `superadmin@ierms.test`, buka **Periode Evaluasi** dan pastikan EPSS dan SDI 2026 berstatus `buka`.
2. Login sebagai `produsen@ierms.test`, buka **Asesmen**, mulai asesmen, isi beberapa indikator, simpan draft.
3. Buka **Evidence**, tambah bukti, dan tautkan ke indikator tadi.
4. Kembali ke Asesmen, ajukan ke Walidata.
5. Login sebagai `walidata@ierms.test`, buka **Notifikasi** dan **Review dan Scoring**, lalu setujui. Coba juga menyetujui indikator tanpa bukti (harus ditolak) dan mengembalikan dengan catatan.
6. Lihat **Gap dan Tindakan**, buat tindakan, lalu cek **Laporan**, **Profil Instansi**, dan dashboard.
7. Login sebagai `pimpinan@ierms.test` dan buka **Dashboard Nasional**.
8. Login sebagai `superadmin@ierms.test`, coba **Pengguna dan Peran**, **Instansi**, dan **Audit Trail**.

Opsional, data contoh: `php artisan db:seed --class=DemoAsesmenSeeder`.

## Pengujian otomatis

```bash
php artisan test
```

Mencakup perhitungan indeks dan tampilan angka, login (termasuk penguncian dan akun nonaktif), hak akses per peran dan per instansi, alur asesmen EPSS dan SDI dari pengisian sampai indeks, pengembalian, penarikan, pembatalan persetujuan, gap dan tindakan, laporan, pengelolaan pengguna, instansi, periode, instrumen dinamis, forum, notifikasi, pengetahuan, atur ulang kata sandi, serta perintah terjadwal. Pengujian memakai SQLite di memori (ekstensi `pdo_sqlite` aktif di PHP Laragon pada umumnya).

## Memperbarui dari versi sebelumnya

Ekstrak zip ke folder proyek (berkas `.env` dan `vendor` tidak ikut sehingga aman). Ada migrasi baru, jadi jalankan:

```bash
php artisan migrate
php artisan db:seed --class=ArtikelSeeder
php artisan optimize:clear
```

Atau mulai bersih dengan `php artisan migrate:fresh --seed`.

## Pengingat tenggat dan penutupan periode otomatis

Dua perintah terjadwal berjalan setiap hari: `ierms:pengingat` (pukul 07.00) dan `ierms:tutup-periode` (pukul 00.10). Saat pengembangan jalankan `php artisan schedule:work`. Di server, pasang cron `* * * * * php /path/proyek/artisan schedule:run`. Keduanya juga bisa dipanggil manual.

## Email

Secara bawaan `MAIL_MAILER=log`, jadi email atur ulang kata sandi tertulis di `storage/logs/laravel.log`. Untuk email sungguhan, isi pengaturan `MAIL_*` di `.env`.

## Catatan batas

- Dukungan PDF memakai halaman cetak browser, dan Excel berupa berkas `.xls` berisi tabel. Untuk keluaran yang lebih canggih, tambahkan paket seperti dompdf atau maatwebsite/excel.
- Penilaian dokumen, interviu, dan visitasi oleh tim penilai resmi tidak dicakup. Hasil sistem bukan nilai resmi.
- Instrumen SDI baru Domain Kebijakan dan Kelembagaan (indikator 1 sampai 6). Bhumandala dan PEMDI tidak berisi instrumen, dan admin dapat menyusunnya lewat Ubah instrumen lalu mengaktifkannya.

Berkas ini belum dijalankan terhadap database nyata saat dibuat. Semua berkas PHP dan Blade lolos pemeriksaan sintaks, rute dan impor kelas sudah diperiksa silang, dan rumus perhitungan sudah diuji terpisah. Jika ada galat saat dijalankan, kirim pesannya.
