<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PilihInstansi;
use App\Models\Asesmen;
use App\Models\AuditLog;
use App\Models\Evidence;
use App\Models\Jawaban;
use App\Services\Notifier;
use App\Services\Scoring;
use App\Support\Hitung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    use PilihInstansi;

    public function index(Request $r): View
    {
        [$daftarInstansi, $instansiId] = $this->instansiAktif($r);

        return view('review.index', [
            'daftarInstansi' => $daftarInstansi,
            'instansiId' => $instansiId,
            'asesmens' => Asesmen::with('periode.kerangka')->withCount([
                'jawabans as diajukan_count' => fn ($q) => $q->where('status', 'diajukan'),
                'jawabans as disetujui_count' => fn ($q) => $q->where('status', 'disetujui'),
            ])->where('instansi_id', $instansiId)->get(),
        ]);
    }

    public function show(Request $r, Asesmen $asesmen): View
    {
        $this->izinInstansi($r, $asesmen->instansi_id);
        $asesmen->load('periode.kerangka', 'instansi');

        $jawabans = $asesmen->jawabans()
            ->whereIn('status', ['diajukan', 'perbaikan', 'disetujui'])
            ->with(['indikator.kriterias', 'indikator.aspek', 'kriterias'])
            ->get()->sortBy('indikator_id')->values();

        $bukti = [];
        foreach ($jawabans as $j) {
            $bukti[$j->indikator_id] = $this->jumlahBukti($asesmen->instansi_id, $j->indikator_id);
        }

        return view('review.show', compact('asesmen', 'jawabans', 'bukti'));
    }

    public function setujui(Request $r, Asesmen $asesmen, Jawaban $jawaban): RedirectResponse
    {
        $this->izinInstansi($r, $asesmen->instansi_id);
        abort_unless((int) $jawaban->asesmen_id === (int) $asesmen->id, 404);

        if ($jawaban->status !== 'diajukan') {
            return back()->with('galat', 'Hanya jawaban berstatus diajukan yang bisa disetujui.');
        }
        if ($this->jumlahBukti($asesmen->instansi_id, $jawaban->indikator_id) < 1) {
            return back()->with('galat', 'Tidak bisa disetujui: belum ada bukti dukung yang ditautkan ke indikator ini.');
        }

        $asesmen->load('periode.kerangka', 'instansi');
        $indikator = $jawaban->indikator()->with('kriterias')->first();

        if ($asesmen->periode->kerangka->jenis_nilai === 'level') {
            $data = $r->validate(['nilai' => ['required', 'integer', 'between:1,5']]);
            $jawaban->nilai_verifikasi = $data['nilai'];
        } else {
            $berlaku = Scoring::berlaku($indikator, $asesmen->instansi)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $dipilih = array_values(array_intersect(array_map('intval', (array) $r->input('kriteria', [])), $berlaku));
            $jawaban->persen_verifikasi = Hitung::persen($berlaku, $dipilih);
            foreach ($berlaku as $kid) {
                $jawaban->kriterias()->updateOrCreate(
                    ['kriteria_id' => $kid],
                    ['terpenuhi_verifikasi' => in_array($kid, $dipilih, true)]
                );
            }
        }

        $jawaban->status = 'disetujui';
        $jawaban->diverifikasi_oleh = $r->user()->id;
        $jawaban->diverifikasi_at = now();
        $jawaban->save();

        Scoring::hitung($asesmen);
        AuditLog::catat('jawaban_disetujui', $jawaban, ['indikator' => $indikator->kode]);
        Notifier::keRole('produsen_data', $asesmen->instansi_id, 'Jawaban disetujui',
            "Indikator {$indikator->kode} ({$asesmen->periode->kerangka->kode}) telah disetujui Walidata.",
            route('asesmen.show', $asesmen, false));

        return back()->with('ok', "Indikator {$indikator->kode} disetujui. Indeks dihitung ulang.");
    }

    public function kembalikan(Request $r, Asesmen $asesmen, Jawaban $jawaban): RedirectResponse
    {
        $this->izinInstansi($r, $asesmen->instansi_id);
        abort_unless((int) $jawaban->asesmen_id === (int) $asesmen->id, 404);

        $data = $r->validate(['catatan' => ['required', 'string', 'max:1000']], [
            'catatan.required' => 'Isi catatan alasan pengembalian agar Produsen Data tahu apa yang perlu diperbaiki.',
        ]);

        $jawaban->update(['status' => 'perbaikan', 'catatan' => $data['catatan']]);
        AuditLog::catat('jawaban_dikembalikan', $jawaban, ['catatan' => $data['catatan']]);

        $asesmen->loadMissing('periode.kerangka');
        $kode = $jawaban->indikator()->value('kode');
        Notifier::keRole('produsen_data', $asesmen->instansi_id, 'Jawaban dikembalikan',
            "Indikator {$kode} ({$asesmen->periode->kerangka->kode}) perlu diperbaiki: ".$data['catatan'],
            route('asesmen.show', $asesmen, false));

        return back()->with('ok', 'Jawaban dikembalikan ke Produsen Data untuk diperbaiki.');
    }

    /** Membatalkan persetujuan agar jawaban bisa ditinjau ulang. */
    public function bukaKembali(Request $r, Asesmen $asesmen, Jawaban $jawaban): RedirectResponse
    {
        $this->izinInstansi($r, $asesmen->instansi_id);
        abort_unless((int) $jawaban->asesmen_id === (int) $asesmen->id, 404);

        if ($jawaban->status !== 'disetujui') {
            return back()->with('galat', 'Hanya jawaban yang sudah disetujui yang bisa dibuka kembali.');
        }

        $jawaban->update(['status' => 'diajukan', 'diverifikasi_oleh' => null, 'diverifikasi_at' => null]);
        if ($asesmen->status === 'diverifikasi') {
            $asesmen->update(['status' => 'diajukan', 'selesai_at' => null]);
        }
        Scoring::hitung($asesmen);
        AuditLog::catat('persetujuan_dibatalkan', $jawaban);

        return back()->with('ok', 'Persetujuan dibatalkan. Indeks dihitung ulang tanpa indikator ini.');
    }

    private function jumlahBukti(int $instansiId, int $indikatorId): int
    {
        return Evidence::where('instansi_id', $instansiId)
            ->whereHas('indikators', fn ($q) => $q->where('indikators.id', $indikatorId))
            ->count();
    }
}
