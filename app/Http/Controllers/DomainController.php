<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Domain;
use App\Models\Indikator;
use App\Models\Kerangka;
use App\Models\PaketInstrumen;
use App\Services\Instrumen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DomainController extends Controller
{
    /**
     * Halaman Kelola Domain: Daftar domain per kerangka dan paket tahun.
     */
    public function index(Request $r): View
    {
        $kerangkas = Kerangka::where('aktif', true)->orderBy('id')->get();
        if ($kerangkas->isEmpty()) {
            $kerangkas = Kerangka::orderBy('id')->get();
        }

        $kerangkaId = $r->integer('kerangka_id') ?: ($kerangkas->first()?->id ?? 1);
        $kerangka   = Kerangka::with(['paketInstrumens' => fn ($q) => $q->orderByDesc('tahun')])->findOrFail($kerangkaId);

        // Paket instrumen yang dipilih
        $pakets = $kerangka->paketInstrumens;
        $paketId = $r->integer('paket_id');
        $paket = null;

        if ($paketId) {
            $paket = $pakets->firstWhere('id', $paketId);
        }
        if (! $paket) {
            $paket = $pakets->first();
        }

        // Ambil daftar domain
        $domainsQuery = Domain::withCount('aspeks')
            ->with(['aspeks' => fn ($q) => $q->withCount('indikators')]);

        if ($paket) {
            $domainsQuery->where('paket_instrumen_id', $paket->id);
        } else {
            $domainsQuery->where('kerangka_id', $kerangka->id);
        }

        $domains = $domainsQuery->orderBy('urutan')->orderBy('kode')->get();

        // Hitung total bobot domain
        $totalBobot = (float) $domains->sum('bobot');

        // Cek apakah ada domain yang terkunci (sudah ada jawaban asesmen)
        $terkunciMap = [];
        foreach ($domains as $d) {
            $terkunciMap[$d->id] = Indikator::whereHas('aspek', fn ($q) => $q->where('domain_id', $d->id))
                ->whereHas('jawabans')
                ->exists();
        }

        return view('domain.index', [
            'kerangkas'   => $kerangkas,
            'kerangka'    => $kerangka,
            'pakets'      => $pakets,
            'paket'       => $paket,
            'domains'     => $domains,
            'totalBobot'  => $totalBobot,
            'terkunciMap' => $terkunciMap,
        ]);
    }

    /**
     * Tambah Domain Baru dengan validasi ketat agar tidak duplikat.
     */
    public function store(Request $r): RedirectResponse
    {
        $data = $r->validate([
            'kerangka_id'        => ['required', 'exists:kerangkas,id'],
            'paket_instrumen_id' => ['nullable', 'exists:paket_instrumens,id'],
            'kode'               => ['required', 'string', 'max:10'],
            'nama'               => ['required', 'string', 'max:255'],
            'bobot'              => ['required', 'numeric', 'between:0,100'],
            'urutan'             => ['nullable', 'integer', 'min:1'],
        ], [
            'kode.required'  => 'Kode domain wajib diisi (misal: A, B, C).',
            'nama.required'  => 'Nama domain wajib diisi.',
            'bobot.required' => 'Bobot domain wajib diisi (0-100%).',
        ]);

        $kerangka = Kerangka::findOrFail($data['kerangka_id']);
        $kode = strtoupper(trim($data['kode']));
        $paketId = $data['paket_instrumen_id'] ?: null;

        // VALIDASI TIDAK BOLEH DUPLIKAT KODE
        $cekDuplikatQuery = Domain::where('kode', $kode);
        if ($paketId) {
            $cekDuplikatQuery->where('paket_instrumen_id', $paketId);
        } else {
            $cekDuplikatQuery->where('kerangka_id', $kerangka->id);
        }

        if ($cekDuplikatQuery->exists()) {
            return back()->withInput()->with('galat', "Domain dengan kode '{$kode}' sudah ada pada paket ini! Kode domain tidak boleh duplikat.");
        }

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
            return back()->withInput()->with('galat', "Total bobot domain tidak boleh melebihi 100%! Penambahan bobot {$data['bobot']}% menyebabkan total menjadi " . round($totalBaru, 2) . "%. Sisa bobot domain yang tersedia adalah {$sisa}%.");
        }

        // Tentukan urutan jika tidak diisi
        $urutan = $data['urutan'] ?? null;
        if (! $urutan) {
            $maxUrutanQuery = Domain::query();
            if ($paketId) {
                $maxUrutanQuery->where('paket_instrumen_id', $paketId);
            } else {
                $maxUrutanQuery->where('kerangka_id', $kerangka->id);
            }
            $urutan = ((int) $maxUrutanQuery->max('urutan')) + 1;
        }

        $domain = Domain::create([
            'kerangka_id'        => $kerangka->id,
            'paket_instrumen_id' => $paketId,
            'kode'               => $kode,
            'nama'               => trim($data['nama']),
            'bobot'              => $data['bobot'],
            'urutan'             => $urutan,
        ]);

        if ($paketId) {
            $paket = PaketInstrumen::find($paketId);
            if ($paket) {
                Instrumen::hitungUlangPaket($paket);
                $paket->hash = $paket->hitungHash();
                $paket->save();
            }
        } else {
            Instrumen::hitungUlang($kerangka);
        }

        AuditLog::catat('domain_dibuat', $domain, ['kode' => $kode, 'nama' => $data['nama']]);

        return back()->with('ok', "Domain {$domain->kode} - {$domain->nama} berhasil ditambahkan.");
    }

    /**
     * Ubah Domain.
     */
    public function update(Request $r, Domain $domain): RedirectResponse
    {
        $data = $r->validate([
            'kode'   => ['required', 'string', 'max:10'],
            'nama'   => ['required', 'string', 'max:255'],
            'bobot'  => ['required', 'numeric', 'between:0,100'],
            'urutan' => ['required', 'integer', 'min:1'],
        ]);

        $kodeBaru = strtoupper(trim($data['kode']));

        // Cek duplikat jika kode berubah
        if ($kodeBaru !== $domain->kode) {
            $cekDuplikat = Domain::where('kode', $kodeBaru)
                ->where('id', '!=', $domain->id);

            if ($domain->paket_instrumen_id) {
                $cekDuplikat->where('paket_instrumen_id', $domain->paket_instrumen_id);
            } else {
                $cekDuplikat->where('kerangka_id', $domain->kerangka_id);
            }

            if ($cekDuplikat->exists()) {
                return back()->withInput()->with('galat', "Domain dengan kode '{$kodeBaru}' sudah ada! Kode domain tidak boleh duplikat.");
            }
        }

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
            return back()->withInput()->with('galat', "Total bobot domain tidak boleh melebihi 100%! Perubahan bobot menjadi {$data['bobot']}% menyebabkan total menjadi " . round($totalBaru, 2) . "%. Maksimal bobot domain yang diizinkan adalah {$sisa}%.");
        }

        $domain->update([
            'kode'   => $kodeBaru,
            'nama'   => trim($data['nama']),
            'bobot'  => $data['bobot'],
            'urutan' => $data['urutan'],
        ]);

        if ($domain->paket_instrumen_id) {
            $paket = PaketInstrumen::find($domain->paket_instrumen_id);
            if ($paket) {
                Instrumen::hitungUlangPaket($paket);
                $paket->hash = $paket->hitungHash();
                $paket->save();
            }
        } else {
            Instrumen::hitungUlang($domain->kerangka);
        }

        AuditLog::catat('domain_diubah', $domain);

        return back()->with('ok', "Domain {$domain->kode} berhasil diperbarui dan bobot dihitung ulang.");
    }

    /**
     * Hapus Domain.
     */
    public function destroy(Domain $domain): RedirectResponse
    {
        // Validasi penguncian
        $dipakai = Indikator::whereHas('aspek', fn ($q) => $q->where('domain_id', $domain->id))
            ->whereHas('jawabans')
            ->exists();

        if ($dipakai) {
            return back()->with('galat', "Domain {$domain->kode} tidak dapat dihapus karena indikator di dalamnya sudah memiliki jawaban asesmen!");
        }

        $kode = $domain->kode;
        $nama = $domain->nama;
        $kerangka = $domain->kerangka;
        $paketId = $domain->paket_instrumen_id;

        $domain->delete();

        if ($paketId) {
            $paket = PaketInstrumen::find($paketId);
            if ($paket) {
                Instrumen::hitungUlangPaket($paket);
                $paket->hash = $paket->hitungHash();
                $paket->save();
            }
        } elseif ($kerangka) {
            Instrumen::hitungUlang($kerangka);
        }

        AuditLog::catat('domain_dihapus', null, ['kode' => $kode, 'nama' => $nama]);

        return back()->with('ok', "Domain {$kode} ({$nama}) berhasil dihapus.");
    }
}
