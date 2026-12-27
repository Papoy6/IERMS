<?php

namespace App\Http\Controllers;

use App\Models\Aspek;
use App\Models\AuditLog;
use App\Models\Domain;
use App\Models\Indikator;
use App\Models\JawabanKriteria;
use App\Models\Kerangka;
use App\Models\Kriteria;
use App\Models\PaketInstrumen;
use App\Services\Instrumen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function domainUpdate(Request $r, Domain $domain): RedirectResponse|JsonResponse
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
            return $this->respon($r, false, "Total bobot domain tidak boleh melebihi 100%! Perubahan bobot menjadi {$data['bobot']}% menyebabkan total menjadi " . round($totalBaru, 2) . "%. Maksimal bobot yang diizinkan adalah {$sisa}%.", [], 422);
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
                    return $this->respon($r, false, "Domain dengan kode '{$kodeBaru}' sudah ada pada paket ini.", [], 422);
                }
                $domain->kode = $kodeBaru;
            }
        }

        $domain->nama  = trim($data['nama']);
        $domain->bobot = $data['bobot'];
        $domain->save();

        $this->refreshPaketAtauKerangka($domain->paket_instrumen_id, $domain->kerangka);

        return $this->respon($r, true, "Domain {$domain->kode} diperbarui.", [
            'statusSyarat' => $domain->paket_instrumen_id ? Instrumen::cekSyaratBobot(PaketInstrumen::find($domain->paket_instrumen_id)) : null,
        ]);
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

    public function aspekUpdate(Request $r, Aspek $aspek): RedirectResponse|JsonResponse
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
            return $this->respon($r, false, "Total bobot aspek dalam Domain {$domain->kode} tidak boleh melebihi bobot domain ({$maxAspek}%)! Perubahan bobot menjadi {$data['bobot']}% menyebabkan total menjadi " . round($totalBaru, 2) . "%. Maksimal bobot aspek adalah {$sisa}%.", [], 422);
        }

        if (! empty($data['kode'])) {
            $kodeBaru = strtoupper(trim($data['kode']));
            if ($kodeBaru !== $aspek->kode) {
                if ($aspek->domain->aspeks()->where('kode', $kodeBaru)->where('id', '!=', $aspek->id)->exists()) {
                    return $this->respon($r, false, "Kode aspek {$kodeBaru} sudah ada pada domain ini.", [], 422);
                }
                $aspek->kode = $kodeBaru;
            }
        }

        $aspek->nama  = trim($data['nama']);
        $aspek->bobot = $data['bobot'];
        $aspek->save();

        $this->refreshPaket($aspek->domain->paket_instrumen_id, $aspek->domain->kerangka);

        return $this->respon($r, true, "Aspek {$aspek->kode} diperbarui.", [
            'statusSyarat' => $aspek->domain->paket_instrumen_id ? Instrumen::cekSyaratBobot(PaketInstrumen::find($aspek->domain->paket_instrumen_id)) : null,
        ]);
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

    public function indikatorUpdate(Request $r, Indikator $indikator): RedirectResponse|JsonResponse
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
            return $this->respon($r, false, "Total bobot indikator dalam Aspek {$aspek->kode} tidak boleh melebihi bobot aspek ({$maxIndikator})! Perubahan bobot menjadi {$data['bobot']} menyebabkan total menjadi " . round($totalBaru, 2) . ". Maksimal bobot indikator adalah {$sisa}.", [], 422);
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
                    return $this->respon($r, false, "Kode indikator {$kodeBaru} sudah ada pada paket ini.", [], 422);
                }
                $indikator->kode = $kodeBaru;
            }
        }

        $indikator->nama  = $data['nama'];
        $indikator->bobot = $data['bobot'];
        $indikator->save();

        $kerangka = $indikator->aspek->domain->kerangka;
        $this->refreshPaket($paketId, $kerangka);

        return $this->respon($r, true, "Indikator {$indikator->kode} diperbarui.", [
            'statusSyarat' => $paketId ? Instrumen::cekSyaratBobot(PaketInstrumen::find($paketId)) : null,
        ]);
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

    public function kriteriaUpdate(Request $r, Kriteria $kriteria): RedirectResponse|JsonResponse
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
                return $this->respon($r, false, "Total bobot kriteria dalam Indikator {$indikator->kode} tidak boleh melebihi bobot indikator ({$maxKriteria})! Perubahan bobot menjadi {$bobotInput} menyebabkan total menjadi " . round($totalBaru, 2) . ". Maksimal bobot kriteria adalah {$sisa}.", [], 422);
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

        $paketId = $kriteria->indikator->aspek->domain->paket_instrumen_id;
        $this->refreshPaket($paketId, $kriteria->indikator->aspek->domain->kerangka);

        return $this->respon($r, true, 'Kriteria berhasil diperbarui.', [
            'statusSyarat' => $paketId ? Instrumen::cekSyaratBobot(PaketInstrumen::find($paketId)) : null,
        ]);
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

    /**
     * Simpan perubahan banyak instrumen sekaligus (Domain, Aspek, Indikator, Kriteria).
     * Seluruh perubahan disetujui jika memenuhi syarat bobot dan keunikan kode;
     * jika gagal, semua perubahan dibatalkan dan error dikembalikan tanpa refresh.
     */
    public function batchUpdate(Request $r, Kerangka $kerangka, PaketInstrumen $paket): RedirectResponse|JsonResponse
    {
        abort_unless($paket->kerangka_id === $kerangka->id, 404);

        $data = $r->validate([
            'domains'                 => ['nullable', 'array'],
            'domains.*.kode'          => ['required', 'string', 'max:10'],
            'domains.*.nama'          => ['required', 'string', 'max:255'],
            'domains.*.bobot'         => ['required', 'numeric', 'between:0,100'],
            'aspeks'                  => ['nullable', 'array'],
            'aspeks.*.kode'           => ['required', 'string', 'max:20'],
            'aspeks.*.nama'           => ['required', 'string', 'max:255'],
            'aspeks.*.bobot'          => ['required', 'numeric', 'between:0,100'],
            'indikators'              => ['nullable', 'array'],
            'indikators.*.kode'       => ['required', 'string', 'max:20'],
            'indikators.*.nama'       => ['required', 'string', 'max:1000'],
            'indikators.*.bobot'      => ['required', 'numeric', 'gt:0', 'max:100'],
            'kriterias'               => ['nullable', 'array'],
            'kriterias.*.teks'        => ['required', 'string', 'max:2000'],
            'kriterias.*.bobot'       => ['nullable', 'numeric', 'min:0', 'max:100'],
            'kriterias.*.bukti_dukung' => ['nullable', 'string', 'max:1000'],
            'kriterias.*.berlaku_untuk' => ['nullable', 'in:semua,pusat,daerah'],
        ]);

        $isLevel = $kerangka->jenis_nilai === 'level';
        $errors = [];

        DB::beginTransaction();
        try {
            foreach ($data['domains'] ?? [] as $id => $row) {
                $domain = Domain::where('paket_instrumen_id', $paket->id)->find($id);
                if (! $domain) {
                    continue;
                }
                $domain->kode  = strtoupper(trim($row['kode']));
                $domain->nama  = trim($row['nama']);
                $domain->bobot = $row['bobot'];
                $domain->save();
            }

            foreach ($data['aspeks'] ?? [] as $id => $row) {
                $aspek = Aspek::whereHas('domain', fn ($q) => $q->where('paket_instrumen_id', $paket->id))->find($id);
                if (! $aspek) {
                    continue;
                }
                $aspek->kode  = strtoupper(trim($row['kode']));
                $aspek->nama  = trim($row['nama']);
                $aspek->bobot = $row['bobot'];
                $aspek->save();
            }

            foreach ($data['indikators'] ?? [] as $id => $row) {
                $indikator = Indikator::whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paket->id))->find($id);
                if (! $indikator) {
                    continue;
                }
                $indikator->kode  = strtoupper(trim($row['kode']));
                $indikator->nama  = trim($row['nama']);
                $indikator->bobot = $row['bobot'];
                $indikator->save();
            }

            $affectedIndikatorIds = [];
            foreach ($data['kriterias'] ?? [] as $id => $row) {
                $kriteria = Kriteria::whereHas('indikator.aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paket->id))->find($id);
                if (! $kriteria) {
                    continue;
                }
                $kriteria->teks         = trim($row['teks']);
                $kriteria->bobot        = $row['bobot'];
                $kriteria->bukti_dukung = $row['bukti_dukung'] ?? null;
                if (! $isLevel && ! empty($row['berlaku_untuk'])) {
                    $kriteria->berlaku_untuk = $row['berlaku_untuk'];
                }
                $kriteria->save();
                $affectedIndikatorIds[$kriteria->indikator_id] = true;
            }

            // Sinkronkan bobot indikator dari jumlah bobot kriteria jika kriteria diubah
            foreach (array_keys($affectedIndikatorIds) as $indId) {
                $ind = Indikator::with('kriterias')->find($indId);
                if ($ind) {
                    $totalKr = (float) $ind->kriterias->sum('bobot');
                    if ($totalKr > 0) {
                        $ind->bobot = $totalKr;
                        $ind->saveQuietly();
                    }
                }
            }

            // Cek duplikat kode dalam cakupan paket
            $paket->load('domains.aspeks.indikators.kriterias');
            $domainKodes = [];
            foreach ($paket->domains as $d) {
                if (in_array($d->kode, $domainKodes, true)) {
                    $errors[] = "Duplikat kode domain '{$d->kode}' dalam paket ini.";
                }
                $domainKodes[] = $d->kode;

                $aspekKodes = [];
                foreach ($d->aspeks as $a) {
                    if (in_array($a->kode, $aspekKodes, true)) {
                        $errors[] = "Duplikat kode aspek '{$a->kode}' pada Domain {$d->kode}.";
                    }
                    $aspekKodes[] = $a->kode;
                }
            }

            $indKodes = Indikator::whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $paket->id))
                ->pluck('kode')
                ->map(fn ($k) => strtoupper($k))
                ->all();
            foreach (array_count_values($indKodes) as $kode => $jumlah) {
                if ($jumlah > 1) {
                    $errors[] = "Duplikat kode indikator '{$kode}' dalam paket ini.";
                }
            }

            Instrumen::hitungUlangPaket($paket);
            $cek = Instrumen::cekSyaratBobot($paket);

            if (! empty($errors) || ! $cek['memenuhi_syarat']) {
                DB::rollBack();
                $semuaAlasan = array_merge($errors, $cek['alasan'] ?? []);
                return $this->respon(
                    $r,
                    false,
                    'Perubahan ditolak karena belum memenuhi syarat.',
                    ['errors' => $semuaAlasan, 'statusSyarat' => $cek],
                    422
                );
            }

            $paket->hash = $paket->hitungHash();
            $paket->save();
            AuditLog::catat('paket_instrumen_diubah_massal', $paket);
            DB::commit();

            return $this->respon(
                $r,
                true,
                'Semua perubahan instrumen disetujui dan disimpan karena memenuhi syarat.',
                ['statusSyarat' => $cek]
            );
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->respon($r, false, 'Gagal menyimpan perubahan: ' . $e->getMessage(), [], 422);
        }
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

    private function respon(Request $r, bool $ok, string $pesan, array $extra = [], int $status = 200): RedirectResponse|JsonResponse
    {
        if ($r->expectsJson()) {
            return response()->json(array_merge([
                'ok'      => $ok,
                'message' => $pesan,
            ], $extra), $ok ? 200 : $status);
        }

        return back()->withInput()->with($ok ? 'ok' : 'galat', $pesan);
    }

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
