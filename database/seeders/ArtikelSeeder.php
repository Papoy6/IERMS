<?php

namespace Database\Seeders;

use App\Models\Artikel;
use Illuminate\Database\Seeder;

/** Isi awal pusat pengetahuan, dirangkum dari materi paparan SDI dan EPSS. */
class ArtikelSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['regulasi', 'Perpres 39 Tahun 2019 tentang Satu Data Indonesia', 'Dasar kebijakan Satu Data Indonesia (SDI).',
                "Peraturan Presiden Nomor 39 Tahun 2019 mengatur kebijakan Satu Data Indonesia untuk tata kelola data pemerintah yang terstandarisasi dan dapat diakses secara nasional.", null],
            ['regulasi', 'Perpres 12 Tahun 2025 tentang RPJMN 2025-2029', 'Rencana pembangunan nasional yang memuat indikator Indeks SDI.',
                "Peraturan Presiden Nomor 12 Tahun 2025 mengatur Rencana Pembangunan Jangka Menengah Nasional periode 2025-2029. Di dalamnya terdapat indikator Indeks Satu Data Indonesia pada Prioritas Nasional 7.", null],
            ['regulasi', 'Keputusan Menteri PPN/Kepala Bappenas Nomor 93/M.PPN/HK/2025', 'Pedoman evaluasi penyelenggaraan SDI.',
                "Keputusan ini adalah pedoman evaluasi penyelenggaraan SDI. Menjadi basis mekanisme evaluasi di tingkat kementerian, lembaga, provinsi, dan kabupaten/kota, dengan tujuan memetakan penyelenggaraan SDI di instansi pusat dan instansi daerah.", null],
            ['regulasi', 'Dasar hukum EPSS', 'UU 16/1997, Perpres 86/2007, dan Perban BPS 3/2022.',
                "Landasan hukum statistik di Indonesia adalah Undang-Undang Nomor 16 Tahun 1997 tentang Statistik dan Peraturan Presiden Nomor 86 Tahun 2007 tentang Badan Pusat Statistik. BPS bertugas mengevaluasi tata kelola statistik sektoral oleh kementerian, lembaga, dan pemerintah daerah. Pedoman pelaksanaannya adalah Peraturan BPS Nomor 3 Tahun 2022 tentang Evaluasi Penyelenggaraan Statistik Sektoral.", null],
            ['pedoman', 'Struktur penilaian Indeks SDI', 'Tiga domain, sembilan aspek, 27 indikator, dan lima predikat.',
                "Penilaian Indeks SDI mencakup tiga domain.\n\n1. Kebijakan dan Kelembagaan: aspek Kebijakan (indikator 1 sampai 2) dan Kelembagaan (indikator 3 sampai 6).\n2. Penyelenggaraan SDI: aspek Perencanaan (7 sampai 8), Pengumpulan (9), Pemeriksaan (10 sampai 16), dan Penyebarluasan (17 sampai 20).\n3. Data Leadership: aspek Pemanfaatan Data (21 sampai 23), Pembiayaan (24 sampai 25), dan Manajemen Data (26 sampai 27).\n\nNilai indikator diagregasi menjadi nilai Indeks SDI. Predikat: 0 sampai 30 Sangat Kurang, di atas 30 sampai 50 Kurang, di atas 50 sampai 70 Cukup, di atas 70 sampai 90 Baik, di atas 90 sampai 100 Sangat Baik.", null],
            ['pedoman', 'Struktur penilaian EPSS', 'Lima domain, 19 aspek, 38 indikator.',
                "EPSS menilai 5 domain, 19 aspek, dan 38 indikator: Prinsip Satu Data Indonesia, Kualitas Data, Proses Bisnis Statistik, Kelembagaan, dan Statistik Nasional. Domain adalah area pelaksanaan yang dinilai, aspek adalah area yang lebih spesifik, dan indikator adalah informasi spesifik dari aspek tersebut.", null],
            ['pedoman', 'Tingkat kematangan EPSS (CMM)', 'Lima tingkat dan predikat nilai IPS.',
                "Penilaian EPSS memakai Capability Maturity Model dengan lima tingkat.\n\n1. Rintisan: proses belum dilakukan oleh seluruh unit kerja.\n2. Terkelola: proses dilakukan seluruh unit kerja, tetapi standarnya masih berlaku per unit.\n3. Terdefinisi: proses diharmonisasi dan ditetapkan sebagai standar atau pedoman untuk seluruh unit kerja.\n4. Terpadu dan Terukur: proses terpadu, berkontribusi pada kinerja organisasi, dan dapat diukur lewat reviu dan evaluasi.\n5. Optimum: proses ditingkatkan kualitasnya secara berkesinambungan berdasarkan hasil reviu dan evaluasi.\n\nPredikat nilai IPS: 4,2 sampai 5,0 Memuaskan; 3,5 sampai di bawah 4,2 Sangat Baik; 2,6 sampai di bawah 3,5 Baik; 1,8 sampai di bawah 2,6 Cukup; di bawah 1,8 Kurang.", null],
            ['pedoman', 'Proses evaluasi EPSS', 'Penilaian mandiri, penilaian dokumen, dan interviu.',
                "Evaluasi EPSS berjalan dalam tiga tahap.\n\n1. Penilaian mandiri oleh Tim Penilai Internal (TPI) di instansi: mengumpulkan bukti pendukung, menilai tingkat kematangan, dan menambahkan penjelasan.\n2. Penilaian dokumen oleh Tim Penilai Badan (TPB): memverifikasi hasil penilaian mandiri.\n3. Penilaian interviu: tanya jawab antara TPB dan TPI untuk memvalidasi hasil penilaian mandiri. Bila diperlukan, dilanjutkan dengan visitasi untuk mengamati bukti dukung secara langsung.\n\nSistem IERMS membantu tahap persiapan penilaian mandiri dan verifikasi internal. Penilaian dokumen, interviu, dan visitasi dilakukan tim penilai resmi di luar sistem ini.", 'https://webapps.bps.go.id/simbatik/'],
            ['pedoman', 'Kaitan Indeks SDI dan IPS EPSS', 'Hampir seluruh kriteria keduanya saling terkait.',
                "SDI berfokus pada data statistik, spasial, dan data lainnya, serta pada proses menyiapkan data untuk didiseminasi. EPSS hanya berfokus pada data statistik, mulai dari perencanaan, pengumpulan, sampai diseminasi.\n\nHampir seluruh kriteria SDI terkait dengan kriteria EPSS, dan beberapa kegiatan dapat disatukan sebagai bagian dari penyempurnaan masing-masing indeks. Itulah alasan IERMS menyatukan keduanya dalam satu alur kerja.", null],
            ['pedoman', 'Apa itu bukti dukung?', 'Dokumen yang membuktikan sebuah kriteria terpenuhi.',
                "Bukti dukung adalah dokumen atau arsip yang membuktikan bahwa sebuah kriteria sudah dipenuhi. Contohnya draf dan dokumen peraturan, SK, SOP per proses, notulensi dan dokumentasi rapat atau forum, surat tugas, serta dokumen pemetaan kebutuhan SDM.\n\nSemakin tinggi kriteria, bukti yang diminta biasanya semakin lengkap, mulai dari draf, notulensi pembahasan, dokumen yang sudah ditetapkan, sampai bukti pelaksanaannya. Satu bukti dapat dipakai untuk beberapa indikator, jadi catat sekali di menu Evidence lalu tautkan ke semua indikator yang relevan.", null],
            ['pelatihan', 'Alur kerja di IERMS', 'Dari periode dibuka sampai laporan.',
                "1. Super Admin membuka periode evaluasi.\n2. Produsen Data memulai asesmen, mengisi penilaian mandiri tiap indikator, dan menyimpan draft. Untuk EPSS pilih satu tingkat, untuk SDI centang kriteria yang terpenuhi.\n3. Produsen Data mencatat bukti dukung di menu Evidence dan menautkannya ke indikator.\n4. Produsen Data mengajukan jawaban ke Walidata.\n5. Walidata meninjau, lalu menyetujui atau mengembalikan dengan catatan. Persetujuan butuh minimal satu bukti tertaut.\n6. Sistem menghitung indeks dan predikat dari indikator yang disetujui.\n7. Walidata membuat tindakan dari gap, dan Produsen Data menindaklanjutinya.\n8. Pimpinan dan Admin memantau dashboard dan mengunduh laporan.", null],
            ['pelatihan', 'Peran dan hak akses', 'Siapa mengerjakan apa.',
                "Super Admin: mengelola pengguna, instansi, periode, dan melihat audit trail.\nAdmin Pusat: mengelola instrumen (domain, aspek, indikator, kriteria, bobot) dan melihat laporan.\nProdusen Data: mengisi asesmen, mencatat bukti dukung, dan menindaklanjuti tindakan.\nWalidata: memverifikasi jawaban, memberi rekomendasi, dan membuat tindakan.\nPimpinan: memantau dashboard nasional, profil instansi, dan laporan.", null],
            ['faq', 'Mengapa persetujuan saya ditolak?', 'Biasanya karena belum ada bukti dukung.',
                "Walidata hanya dapat menyetujui indikator yang memiliki minimal satu bukti dukung tertaut. Pastikan bukti sudah dicatat di menu Evidence dan ditautkan ke indikator yang bersangkutan.", null],
            ['faq', 'Bagaimana indeks dihitung?', 'Rata-rata berbobot dari indikator yang disetujui.',
                "EPSS: jumlah dari (bobot efektif dikali tingkat), dibagi jumlah bobot efektif, pada skala 1 sampai 5. Bobot efektif adalah bobot domain dikali bobot aspek dikali bobot indikator.\nSDI: jumlah dari (bobot indikator dikali persentase kriteria terpenuhi), dibagi jumlah bobot, pada skala 0 sampai 100.\n\nHanya indikator yang sudah disetujui Walidata yang dihitung. Hasil ini bukan nilai resmi.", null],
        ];

        foreach ($rows as [$kategori, $judul, $ringkasan, $isi, $tautan]) {
            Artikel::updateOrCreate(['judul' => $judul], compact('kategori', 'ringkasan', 'isi', 'tautan'));
        }
    }
}
