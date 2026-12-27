<?php

namespace App\Http\Controllers;

use App\Models\Aspek;
use App\Models\Domain;
use App\Models\Indikator;
use App\Models\JawabanKriteria;
use App\Models\Kerangka;
use App\Models\Kriteria;
use App\Models\PaketInstrumen;
use App\Services\Instrumen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Formulir dinamis: Admin mengelola domain, aspek, indikator, dan kriteria tiap kerangka. */
class InstrumenController extends Controller
{
    public function edit(Kerangka $kerangka): View
    {
        $kerangka->load('domains.aspeks.indikators.kriterias');

        return view('instrumen.edit', [
            'kerangka' => $kerangka,
            'terkunci' => Instrumen::adaJawaban($kerangka),
        ]);
    }

    /**
     * Halaman kelola hierarki lengkap: Domain → Aspek → Indikator → Kriteria
     * dalam konteks sebuah paket instrumen.
     */
    public function kelolaHierarki(Kerangka $kerangka, PaketInstrumen $paket): View
    {
        abort_unless($paket->kerangka_id === $kerangka->id, 404);

        $paket->load('domains.aspeks.indikators.kriterias');
        $terkunci     = Instrumen::adaJawabanPaket($paket);
        $statusSyarat = Instrumen::cekSyaratBobot($paket);

        return view('instrumen.edit-paket', [
            'kerangka'     => $kerangka,
            'paket'        => $paket,
            'terkunci'     => $terkunci,
            'statusSyarat' => $statusSyarat,
        ]);
    }

    public function pengaturan(Request $r, Kerangka $kerangka): RedirectResponse
    {
        $data = $r->validate([
            'nama'      => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);
        $kerangka->update($data + ['aktif' => $r->boolean('aktif')]);

        return back()->with('ok', 'Pengaturan kerangka disimpan.');
    }

    // ──────────────────────────────────────────────
    // DOMAIN
    // ──────────────────────────────────────────────

    public function domainStore(Request $r, Kerangka $kerangka): RedirectResponse
    {
        $data = $r->validate([
            'nama'  => ['required', 'string', 'max:255'],
            'bobot' => ['required', 'numeric', 'between:0,100'],
        ]);

        $paketId = $r->integer('paket_instrumen_id') ?: $kerangka->paketInstrumens()->first()?->id;

        // VALIDASI MELEBIHI BOBOT 100%
        $totalLainQuery = Domain::query();
        if ($paketId) {
            $totalLainQuery->where('paket_instrumen_id', $paketId);
        } else {
            $totalLainQuery->where('kerangka_id', $kerangka->id);
        }
        $totalLain = (float) $totalLainQuery->sum('bobot');
        $totalBaru = $totalLain + (float) $data['bobot'];

        if ($totalBaru > 100.001) {
            $sisa = max(0, round(100 - $totalLain, 2));
            return back()->withInput()->with('galat', "Total bobot domain tidak boleh melebihi 100%! Penambahan bobot {$data['bobot']}% menyebabkan total menjadi " . round($totalBaru, 2) . "%. Sisa bobot yang tersedia adalah {$sisa}%.");
        }

        $n    = $kerangka->domains()->count();
        $kode = chr(65 + $n);
        while ($kerangka->domains()->where('kode', $kode)->exists()) {
            $kode = chr(ord($kode) + 1);
        }

        $kerangka->domains()->create($data + ['paket_instrumen_id' => $paketId, 'kode' => $kode, 'urutan' => $n + 1]);

        $this->refreshPaketAtauKerangka($paketId, $kerangka);

        return back()->with('ok', 'Domain ditambahkan.');
    }

    public function domainUpdate(Request $r, Domain $domain): RedirectResponse
    {
        $data = $r->validate([
            'kode'  => ['nullable', 'string', 'max:10'],
            'nama'  => ['required', 'string', 'max:255'],
            'bobot' => ['required', 'numeric', 'between:0,100'],
        ]);

        // VALIDASI MELEBIHI BOBOT 100%
        $totalLainQuery = Domain::where('id', '!=', $domain->id);
        if ($domain->paket_instrumen_id) {
            $totalLainQuery->where('paket_instrumen_id', $domain->paket_instrumen_id);
        } else {
            $totalLainQuery->where('kerangka_id', $domain->kerangka_id);
        }
        $totalLain = (float) $totalLainQuery->sum('bobot');
        $totalBaru = $totalLain + (float) $data['bobot'];

        if ($totalBaru > 100.001) {
            $sisa = max(0, round(100 - $totalLain, 2));
            return back()->withInput()->with('galat', "Total bobot domain tidak boleh melebihi 100%! Perubahan bobot menjadi {$data['bobot']}% menyebabkan total menjadi " . round($totalBaru, 2) . "%. Maksimal bobot yang diizinkan adalah {$sisa}%.");
        }

        if (! empty($data['kode'])) {
            $kodeBaru = strtoupper(trim($data['kode']));
            if ($kodeBaru !== $domain->kode) {
                $duplikat = Domain::where('kode', $kodeBaru)
                    ->where('id', '!=', $domain->id)
                    ->when(
                        $domain->paket_instrumen_id,
                        fn ($q, $p) => $q->where('paket_instrumen_id', $p),
                        fn ($q) => $q->where('kerangka_id', $domain->kerangka_id)
                    )
                    ->exists();

                if ($duplikat) {
                    return back()->with('galat', "Domain dengan kode '{$kodeBaru}' sudah ada pada paket ini.");
                }
                $domain->kode = $kodeBaru;
            }
        }

        $domain->nama  = trim($data['nama']);
        $domain->bobot = $data['bobot'];
        $domain->save();

        $this->refreshPaketAtauKerangka($domain->paket_instrumen_id, $domain->kerangka);

        return back()->with('ok', "Domain {$domain->kode} diperbarui.");
    }

    public function domainDestroy(Domain $domain): RedirectResponse
    {
        $dipakai = Indikator::whereHas('aspek', fn ($q) => $q->where('domain_id', $domain->id))
            ->whereHas('jawabans')
            ->exists();

        if ($dipakai) {
            return back()->with('galat', 'Domain tidak dapat dihapus karena indikatornya sudah memiliki jawaban asesmen.');
        }

        $kerangka = $domain->kerangka;
        $paketId  = $domain->paket_instrumen_id;
        $domain->delete();

        $this->refreshPaketAtauKerangka($paketId, $kerangka);

        return back()->with('ok', 'Domain dihapus.');
    }

    // ──────────────────────────────────────────────
    // ASPEK
    // ──────────────────────────────────────────────

    public function aspekStore(Request $r, Domain $domain): RedirectResponse
    {
        $data = $r->validate([
            'kode'  => ['nullable', 'string', 'max:20'],
            'nama'  => ['required', 'string', 'max:255'],
            'bobot' => ['required', 'numeric', 'between:0,100'],
        ]);

        // VALIDASI MELEBIHI BOBOT DOMAIN
        $maxAspek = (float) $domain->bobot;
        if ($maxAspek <= 0) {
            $maxAspek = 100.0;
        }
        $totalLain = (float) $domain->aspeks()->sum('bobot');
        $totalBaru = $totalLain + (float) $data['bobot'];

        if ($totalBaru > $maxAspek + 0.001) {
            $sisa = max(0, round($maxAspek - $totalLain, 4));
            return back()->withInput()->with('galat', "Total bobot aspek dalam Domain {$domain->kode} tidak boleh melebihi bobot domain ({$maxAspek}%)! Total saat ini akan menjadi " . round($totalBaru, 2) . "%. Sisa bobot aspek yang tersedia adalah {$sisa}%.");
        }

        if (! empty($data['kode'])) {
            $kode = strtoupper(trim($data['kode']));
            if ($domain->aspeks()->where('kode', $kode)->exists()) {
                return back()->with('galat', "Kode aspek {$kode} sudah ada pada domain ini.");
            }
        } else {
            $n = $domain->aspeks()->count() + 1;
            while ($domain->aspeks()->where('kode', $domain->kode . $n)->exists()) {
                $n++;
            }
            $kode = $domain->kode . $n;
        }

        $urutan = (int) $domain->aspeks()->max('urutan') + 1;
        $domain->aspeks()->create([
            'kode'   => $kode,
            'nama'   => $data['nama'],
            'bobot'  => $data['bobot'],
            'urutan' => $urutan,
        ]);

        $this->refreshPaket($domain->paket_instrumen_id, $domain->kerangka);

        return back()->with('ok', 'Aspek ditambahkan.');
    }

    public function aspekUpdate(Request $r, Aspek $aspek): RedirectResponse
    {
        $data = $r->validate([
            'kode'  => ['nullable', 'string', 'max:20'],
            'nama'  => ['required', 'string', 'max:255'],
            'bobot' => ['required', 'numeric', 'between:0,100'],
        ]);

        // VALIDASI MELEBIHI BOBOT DOMAIN
        $domain = $aspek->domain;
        $maxAspek = (float) $domain->bobot;
        if ($maxAspek <= 0) {
            $maxAspek = 100.0;
        }
        $totalLain = (float) $domain->aspeks()->where('id', '!=', $aspek->id)->sum('bobot');
        $totalBaru = $totalLain + (float) $data['bobot'];

        if ($totalBaru > $maxAspek + 0.001) {
            $sisa = max(0, round($maxAspek - $totalLain, 4));
            return back()->withInput()->with('galat', "Total bobot aspek dalam Domain {$domain->kode} tidak boleh melebihi bobot domain ({$maxAspek}%)! Perubahan bobot menjadi {$data['bobot']}% menyebabkan total menjadi " . round($totalBaru, 2) . "%. Maksimal bobot aspek adalah {$sisa}%.");
        }

        if (! empty($data['kode'])) {
            $kodeBaru = strtoupper(trim($data['kode']));
            if ($kodeBaru !== $aspek->kode) {
                if ($aspek->domain->aspeks()->where('kode', $kodeBaru)->where('id', '!=', $aspek->id)->exists()) {
                    return back()->with('galat', "Kode aspek {$kodeBaru} sudah ada pada domain ini.");
                }
                $aspek->kode = $kodeBaru;
            }
        }

        $aspek->nama  = trim($data['nama']);
        $aspek->bobot = $data['bobot'];
        $aspek->save();

        $this->refreshPaket($aspek->domain->paket_instrumen_id, $aspek->domain->kerangka);

        return back()->with('ok', "Aspek {$aspek->kode} diperbarui.");
    }

    public function aspekDestroy(Aspek $aspek): RedirectResponse
    {
        if (Indikator::where('aspek_id', $aspek->id)->whereHas('jawabans')->exists()) {
            return back()->with('galat', 'Aspek tidak dapat dihapus karena indikatornya sudah memiliki jawaban asesmen.');
        }

        $kerangka = $aspek->domain->kerangka;
        $paketId  = $aspek->domain->paket_instrumen_id;
        $aspek->delete();

        $this->refreshPaket($paketId, $kerangka);

        return back()->with('ok', 'Aspek dihapus.');
    }

    // ──────────────────────────────────────────────
    // INDIKATOR
    // ──────────────────────────────────────────────

    public function indikatorStore(Request $r, Aspek $aspek): RedirectResponse
    {
        $data = $r->validate([
            'kode'  => ['nullable', 'string', 'max:20'],
            'nama'  => ['required', 'string', 'max:1000'],
            'bobot' => ['required', 'numeric', 'gt:0', 'max:100'],
        ]);

        // VALIDASI MELEBIHI BOBOT ASPEK
        $maxIndikator = (float) $aspek->bobot;
        if ($maxIndikator <= 0) {
            $maxIndikator = 100.0;
        }
        $totalLain = (float) $aspek->indikators()->sum('bobot');
        $totalBaru = $totalLain + (float) $data['bobot'];

        if ($totalBaru > $maxIndikator + 0.001) {
            $sisa = max(0, round($maxIndikator - $totalLain, 4));
            return back()->withInput()->with('galat', "Total bobot indikator dalam Aspek {$aspek->kode} tidak boleh melebihi bobot aspek ({$maxIndikator})! Total saat ini akan menjadi " . round($totalBaru, 2) . ". Sisa bobot indikator yang tersedia adalah {$sisa}.");
        }

        $kerangka = $aspek->domain->kerangka;
        $paketId  = $aspek->domain->paket_instrumen_id;

        $prefix = ['EPSS' => 'E', 'SDI' => 'S', 'BHUMANDALA' => 'B', 'PEMDI' => 'P'][$kerangka->kode]
            ?? strtoupper(substr($kerangka->kode, 0, 1));

        if (! empty($data['kode'])) {
            $kode = strtoupper(trim($data['kode']));
            // Pastikan tidak duplikat di paket ini
            $duplikat = Indikator::where('kode', $kode)
                ->whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paketId))
                ->exists();
            if ($duplikat) {
                return back()->with('galat', "Kode indikator {$kode} sudah digunakan pada paket ini.");
            }
        } else {
            $urut = (int) Indikator::where('kode', 'like', $prefix . '%')
                ->pluck('kode')
                ->map(fn ($c) => (int) substr($c, strlen($prefix)))
                ->max() + 1;
            $kode = $prefix . $urut;
        }

        $nomor = (int) Indikator::whereHas(
            'aspek.domain',
            fn ($q) => $q->where('kerangka_id', $kerangka->id)
        )->max('nomor') + 1;

        $indikator = $aspek->indikators()->create([
            'kode'          => $kode,
            'nama'          => $data['nama'],
            'bobot'         => $data['bobot'],
            'nomor'         => $nomor,
            'bobot_efektif' => 0,
        ]);

        if ($kerangka->jenis_nilai === 'level') {
            for ($lv = 1; $lv <= 5; $lv++) {
                $indikator->kriterias()->create([
                    'urutan'        => $lv,
                    'level'         => $lv,
                    'teks'          => "Tingkat {$lv}: (deskripsi capaian)",
                    'bukti_dukung'  => null,
                    'berlaku_untuk' => 'semua',
                ]);
            }
        }

        $this->refreshPaket($paketId, $kerangka);

        return back()->with('ok', "Indikator {$indikator->kode} ditambahkan.");
    }

    public function indikatorUpdate(Request $r, Indikator $indikator): RedirectResponse
    {
        $data = $r->validate([
            'kode'  => ['nullable', 'string', 'max:20'],
            'nama'  => ['required', 'string', 'max:1000'],
            'bobot' => ['required', 'numeric', 'gt:0', 'max:100'],
        ]);

        // VALIDASI MELEBIHI BOBOT ASPEK
        $aspek = $indikator->aspek;
        $maxIndikator = (float) $aspek->bobot;
        if ($maxIndikator <= 0) {
            $maxIndikator = 100.0;
        }
        $totalLain = (float) $aspek->indikators()->where('id', '!=', $indikator->id)->sum('bobot');
        $totalBaru = $totalLain + (float) $data['bobot'];

        if ($totalBaru > $maxIndikator + 0.001) {
            $sisa = max(0, round($maxIndikator - $totalLain, 4));
            return back()->withInput()->with('galat', "Total bobot indikator dalam Aspek {$aspek->kode} tidak boleh melebihi bobot aspek ({$maxIndikator})! Perubahan bobot menjadi {$data['bobot']} menyebabkan total menjadi " . round($totalBaru, 2) . ". Maksimal bobot indikator adalah {$sisa}.");
        }

        $paketId = $indikator->aspek->domain->paket_instrumen_id;
        if (! empty($data['kode'])) {
            $kodeBaru = strtoupper(trim($data['kode']));
            if ($kodeBaru !== $indikator->kode) {
                $duplikat = Indikator::where('kode', $kodeBaru)
                    ->where('id', '!=', $indikator->id)
                    ->whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paketId))
                    ->exists();

                if ($duplikat) {
                    return back()->with('galat', "Kode indikator {$kodeBaru} sudah ada pada paket ini.");
                }
                $indikator->kode = $kodeBaru;
            }
        }

        $indikator->nama  = $data['nama'];
        $indikator->bobot = $data['bobot'];
        $indikator->save();

        $kerangka = $indikator->aspek->domain->kerangka;
        $this->refreshPaket($paketId, $kerangka);

        return back()->with('ok', "Indikator {$indikator->kode} diperbarui.");
    }

    public function indikatorDestroy(Indikator $indikator): RedirectResponse
    {
        if ($indikator->jawabans()->exists()) {
            return back()->with('galat', "Indikator {$indikator->kode} tidak dapat dihapus karena sudah memiliki jawaban asesmen.");
        }

        $kerangka = $indikator->aspek->domain->kerangka;
        $paketId  = $indikator->aspek->domain->paket_instrumen_id;
        $indikator->delete();

        $this->refreshPaket($paketId, $kerangka);

        return back()->with('ok', 'Indikator dihapus.');
    }

    // ──────────────────────────────────────────────
    // KRITERIA
    // ──────────────────────────────────────────────

    public function kriteriaStore(Request $r, Indikator $indikator): RedirectResponse
    {
        abort_if(
            $indikator->aspek->domain->kerangka->jenis_nilai === 'level',
            422,
            'Kerangka berskala 1–5 selalu memiliki 5 tingkat tetap.'
        );

        $data = $r->validate([
            'teks'          => ['required', 'string', 'max:2000'],
            'bobot'         => ['nullable', 'numeric', 'min:0', 'max:100'],
            'bukti_dukung'  => ['nullable', 'string', 'max:1000'],
            'berlaku_untuk' => ['required', 'in:semua,pusat,daerah'],
        ]);

        // VALIDASI MELEBIHI BOBOT INDIKATOR
        if (! empty($data['bobot'])) {
            $bobotInput = (float) $data['bobot'];
            $maxKriteria = (float) $indikator->bobot;
            if ($maxKriteria <= 0) {
                $maxKriteria = (float) $indikator->aspek->bobot;
            }
            $totalLain = (float) $indikator->kriterias()->sum('bobot');
            $totalBaru = $totalLain + $bobotInput;

            if ($maxKriteria > 0 && $totalBaru > $maxKriteria + 0.001) {
                $sisa = max(0, round($maxKriteria - $totalLain, 4));
                return back()->withInput()->with('galat', "Total bobot kriteria dalam Indikator {$indikator->kode} tidak boleh melebihi bobot indikator ({$maxKriteria})! Total saat ini akan menjadi " . round($totalBaru, 2) . ". Sisa bobot kriteria yang tersedia adalah {$sisa}.");
            }
        }

        $indikator->kriterias()->create(
            $data + ['urutan' => (int) $indikator->kriterias()->max('urutan') + 1]
        );

        // Bobot indikator dihitung dari bobot semua kriteria
        $totalKriteriaBobot = (float) $indikator->kriterias()->sum('bobot');
        if ($totalKriteriaBobot > 0) {
            $indikator->bobot = $totalKriteriaBobot;
            $indikator->saveQuietly();
        }

        $this->refreshPaket($indikator->aspek->domain->paket_instrumen_id, $indikator->aspek->domain->kerangka);

        return back()->with('ok', 'Kriteria berhasil ditambahkan.');
    }

    public function kriteriaUpdate(Request $r, Kriteria $kriteria): RedirectResponse
    {
        $isLevel = $kriteria->indikator->aspek->domain->kerangka->jenis_nilai === 'level';

        $rules = [
            'teks'         => ['required', 'string', 'max:2000'],
            'bobot'        => ['nullable', 'numeric', 'min:0', 'max:100'],
            'bukti_dukung' => ['nullable', 'string', 'max:1000'],
        ];
        if (! $isLevel) {
            $rules['berlaku_untuk'] = ['required', 'in:semua,pusat,daerah'];
        }

        $data = $r->validate($rules);

        // VALIDASI MELEBIHI BOBOT INDIKATOR
        if (! empty($data['bobot'])) {
            $bobotInput = (float) $data['bobot'];
            $indikator = $kriteria->indikator;
            $maxKriteria = (float) $indikator->bobot;
            if ($maxKriteria <= 0) {
                $maxKriteria = (float) $indikator->aspek->bobot;
            }
            $totalLain = (float) $indikator->kriterias()->where('id', '!=', $kriteria->id)->sum('bobot');
            $totalBaru = $totalLain + $bobotInput;

            if ($maxKriteria > 0 && $totalBaru > $maxKriteria + 0.001) {
                $sisa = max(0, round($maxKriteria - $totalLain, 4));
                return back()->withInput()->with('galat', "Total bobot kriteria dalam Indikator {$indikator->kode} tidak boleh melebihi bobot indikator ({$maxKriteria})! Perubahan bobot menjadi {$bobotInput} menyebabkan total menjadi " . round($totalBaru, 2) . ". Maksimal bobot kriteria adalah {$sisa}.");
            }
        }

        if ($isLevel) {
            $data['berlaku_untuk'] = 'semua';
        }

        $kriteria->update($data);

        // Bobot indikator dihitung dari bobot semua kriteria
        $indikator = $kriteria->indikator;
        $totalKriteriaBobot = (float) $indikator->kriterias()->sum('bobot');
        if ($totalKriteriaBobot > 0) {
            $indikator->bobot = $totalKriteriaBobot;
            $indikator->saveQuietly();
        }

        $this->refreshPaket($kriteria->indikator->aspek->domain->paket_instrumen_id, $kriteria->indikator->aspek->domain->kerangka);

        return back()->with('ok', 'Kriteria berhasil diperbarui.');
    }

    public function kriteriaDestroy(Kriteria $kriteria): RedirectResponse
    {
        abort_if(
            $kriteria->indikator->aspek->domain->kerangka->jenis_nilai === 'level',
            422,
            'Tingkat pada kerangka berskala 1–5 tidak dapat dihapus.'
        );

        if (JawabanKriteria::where('kriteria_id', $kriteria->id)->exists()) {
            return back()->with('galat', 'Kriteria tidak dapat dihapus karena sudah dipakai pada jawaban asesmen.');
        }

        $indikator = $kriteria->indikator;
        $paketId   = $indikator->aspek->domain->paket_instrumen_id;
        $kerangka  = $indikator->aspek->domain->kerangka;
        $kriteria->delete();

        // Bobot indikator dihitung dari bobot semua kriteria
        $indikator->bobot = (float) $indikator->kriterias()->sum('bobot');
        $indikator->saveQuietly();

        $this->refreshPaket($paketId, $kerangka);

        return back()->with('ok', 'Kriteria berhasil dihapus. Bobot indikator telah disesuaikan.');
    }

    public function terapkanRumusBobot(Kerangka $kerangka, PaketInstrumen $paket): RedirectResponse
    {
        abort_unless($paket->kerangka_id === $kerangka->id, 404);
        Instrumen::terapkanRumusBobot($paket);

        return back()->with('ok', 'Rumus bobot berhasil diterapkan: 100% dibagi domain, lalu dibagi aspek, lalu dibagi indikator, dan indikator dihitung dari bobot seluruh kriteria.');
    }

    public function periksaBobot(Kerangka $kerangka, PaketInstrumen $paket): RedirectResponse
    {
        abort_unless($paket->kerangka_id === $kerangka->id, 404);

        $cek = Instrumen::cekSyaratBobot($paket);
        if (! $cek['memenuhi_syarat']) {
            $rincian = implode("\n• ", $cek['alasan']);
            return back()->with('galat', "Pemeriksaan Bobot Gagal: Jumlah bobot masih kurang dari nilai yang dibutuhkan!\n• {$rincian}");
        }

        return back()->with('ok', 'Pemeriksaan Bobot Berhasil: Seluruh instrumen memenuhi syarat dan jumlah bobot tepat sesuai yang dibutuhkan (100%).');
    }

    // ──────────────────────────────────────────────
    // HELPER PRIVAT
    // ──────────────────────────────────────────────

    /** Refresh bobot efektif + hash setelah perubahan di bawah paket. */
    private function refreshPaket(?int $paketId, ?Kerangka $kerangka): void
    {
        if ($paketId && $paket = PaketInstrumen::find($paketId)) {
            Instrumen::hitungUlangPaket($paket);
            $paket->hash = $paket->hitungHash();
            $paket->save();
        } elseif ($kerangka) {
            Instrumen::hitungUlang($kerangka);
        }
    }

    /** Alias dengan fallback ke kerangka jika paketId null. */
    private function refreshPaketAtauKerangka(?int $paketId, ?Kerangka $kerangka): void
    {
        $this->refreshPaket($paketId, $kerangka);
    }
}
