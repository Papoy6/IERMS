<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PilihInstansi;
use App\Models\Asesmen;
use App\Models\AuditLog;
use App\Models\Indikator;
use App\Models\Instansi;
use App\Models\Jawaban;
use App\Models\JawabanKriteria;
use App\Models\Periode;
use App\Services\Notifier;
use App\Services\Scoring;
use App\Support\Hitung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AsesmenController extends Controller
{
    use PilihInstansi;

    public function index(Request $r): View
    {
        [$daftarInstansi, $instansiId] = $this->instansiAktif($r);

        return view('asesmen.index', [
            'daftarInstansi' => $daftarInstansi,
            'instansiId' => $instansiId,
            'periodes' => Periode::with('kerangka')->orderByDesc('tahun')->orderBy('kerangka_id')->get(),
            'asesmens' => Asesmen::where('instansi_id', $instansiId)->get()->keyBy('periode_id'),
            'bisaIsi' => $r->user()->punyaPeran('super_admin', 'produsen_data'),
        ]);
    }

    /** Membuka (atau melanjutkan) asesmen untuk satu instansi pada satu periode yang terbuka. */
    public function store(Request $r): RedirectResponse
    {
        abort_unless($r->user()->punyaPeran('super_admin', 'produsen_data'), 403);

        $data = $r->validate(['periode_id' => ['required', 'exists:periodes,id']]);
        $instansiId = $r->user()->adalahAdmin() ? $r->integer('instansi_id') : (int) $r->user()->instansi_id;
        abort_unless(Instansi::whereKey($instansiId)->exists(), 422, 'Instansi tidak valid.');

        $periode = Periode::findOrFail($data['periode_id']);
        abort_unless($periode->status === 'buka', 422, 'Periode ini tidak sedang terbuka.');

        $asesmen = Asesmen::firstOrCreate(
            ['periode_id' => $periode->id, 'instansi_id' => $instansiId],
            ['status' => 'draft']
        );
        if ($asesmen->wasRecentlyCreated) {
            AuditLog::catat('asesmen_dibuat', $asesmen);
        }

        return redirect()->route('asesmen.show', $asesmen);
    }

    public function show(Request $r, Asesmen $asesmen): View
    {
        $this->izinInstansi($r, $asesmen->instansi_id);
        $asesmen->load('periode.kerangka', 'periode.paketInstrumen', 'instansi');
        $kerangka = $asesmen->periode->kerangka;
        $paketId  = $asesmen->periode->paket_instrumen_id;

        // Muat domain dari paket instrumen jika ada, fallback ke domain kerangka lama
        if ($paketId) {
            $domains = \App\Models\Domain::where('paket_instrumen_id', $paketId)
                ->with('aspeks.indikators.kriterias')
                ->orderBy('urutan')
                ->get();
            $kerangka->setRelation('domains', $domains);
        } else {
            $kerangka->load('domains.aspeks.indikators.kriterias');
        }

        $jumlahBukti = DB::table('evidence_indikator')
            ->join('evidences', 'evidences.id', '=', 'evidence_indikator.evidence_id')
            ->where('evidences.instansi_id', $asesmen->instansi_id)
            ->groupBy('evidence_indikator.indikator_id')
            ->selectRaw('evidence_indikator.indikator_id as indikator_id, count(distinct evidences.id) as n')
            ->pluck('n', 'indikator_id');

        return view('asesmen.show', [
            'asesmen'     => $asesmen,
            'kerangka'    => $kerangka,
            'jawabans'    => $asesmen->jawabans()->with('kriterias')->get()->keyBy('indikator_id'),
            'jumlahBukti' => $jumlahBukti,
            'bisaIsi'     => $r->user()->punyaPeran('super_admin', 'produsen_data') && $asesmen->periode->status === 'buka',
        ]);
    }

    /** Menyimpan jawaban satu indikator sebagai draft. */
    public function simpan(Request $r, Asesmen $asesmen, Indikator $indikator): RedirectResponse
    {
        $this->izinInstansi($r, $asesmen->instansi_id);
        $asesmen->load('periode.kerangka', 'instansi');
        abort_unless($r->user()->punyaPeran('super_admin', 'produsen_data'), 403);
        abort_unless($asesmen->periode->status === 'buka', 422, 'Periode sudah tidak terbuka.');

        $kerangka = $asesmen->periode->kerangka;
        $indikator->load('kriterias', 'aspek.domain');
        abort_unless((int) $indikator->aspek->domain->kerangka_id === (int) $kerangka->id, 404);

        $jawaban = Jawaban::firstOrNew(['asesmen_id' => $asesmen->id, 'indikator_id' => $indikator->id]);
        if (in_array($jawaban->status, ['diajukan', 'disetujui'], true)) {
            return back()->with('galat', "Indikator {$indikator->kode} sudah {$jawaban->status} dan tidak bisa diubah.");
        }

        $penjelasan = $r->validate(['penjelasan' => ['nullable', 'string', 'max:2000']])['penjelasan'] ?? null;

        if ($kerangka->jenis_nilai === 'level') {
            $data = $r->validate(['nilai' => ['required', 'integer', 'between:1,5']], [
                'nilai.required' => 'Pilih satu tingkat terlebih dahulu.',
            ]);
            $jawaban->nilai_mandiri = $data['nilai'];
            $jawaban->penjelasan = $penjelasan;
            $jawaban->status = 'draft';
            $jawaban->save();
        } else {
            $berlaku = Scoring::berlaku($indikator, $asesmen->instansi)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $dipilih = array_values(array_intersect(array_map('intval', (array) $r->input('kriteria', [])), $berlaku));

            $jawaban->persen_mandiri = Hitung::persen($berlaku, $dipilih);
            $jawaban->penjelasan = $penjelasan;
            $jawaban->status = 'draft';
            $jawaban->save();

            foreach ($berlaku as $kid) {
                JawabanKriteria::updateOrCreate(
                    ['jawaban_id' => $jawaban->id, 'kriteria_id' => $kid],
                    ['terpenuhi_mandiri' => in_array($kid, $dipilih, true)]
                );
            }
        }

        return back()->with('ok', "Jawaban {$indikator->kode} disimpan sebagai draft.");
    }

    /** Mengajukan semua jawaban yang masih draft atau perlu perbaikan ke Walidata. */
    public function ajukan(Request $r, Asesmen $asesmen): RedirectResponse
    {
        $this->izinInstansi($r, $asesmen->instansi_id);
        abort_unless($r->user()->punyaPeran('super_admin', 'produsen_data'), 403);

        $n = $asesmen->jawabans()->whereIn('status', ['draft', 'perbaikan'])->update(['status' => 'diajukan']);
        if ($n === 0) {
            return back()->with('galat', 'Belum ada jawaban draft yang bisa diajukan.');
        }

        $asesmen->update(['status' => 'diajukan', 'diajukan_at' => now()]);
        AuditLog::catat('asesmen_diajukan', $asesmen, ['jumlah_indikator' => $n]);

        $asesmen->loadMissing('periode.kerangka');
        Notifier::keRole('walidata', $asesmen->instansi_id, 'Pengajuan baru',
            $n.' jawaban '.$asesmen->periode->kerangka->kode.' diajukan oleh '.$r->user()->name.'.',
            route('review.show', $asesmen, false));

        return back()->with('ok', "{$n} jawaban diajukan ke Walidata.");
    }

    /** Menarik kembali jawaban yang sudah diajukan (selama belum disetujui) agar bisa diubah. */
    public function tarik(Request $r, Asesmen $asesmen, Indikator $indikator): RedirectResponse
    {
        $this->izinInstansi($r, $asesmen->instansi_id);
        abort_unless($r->user()->punyaPeran('super_admin', 'produsen_data'), 403);

        $jawaban = Jawaban::where('asesmen_id', $asesmen->id)->where('indikator_id', $indikator->id)->firstOrFail();
        if ($jawaban->status !== 'diajukan') {
            return back()->with('galat', 'Hanya jawaban berstatus diajukan yang bisa ditarik.');
        }

        $jawaban->update(['status' => 'draft']);
        AuditLog::catat('jawaban_ditarik', $jawaban, ['indikator' => $indikator->kode]);

        return back()->with('ok', "Jawaban {$indikator->kode} ditarik kembali dan bisa diubah.");
    }
}
