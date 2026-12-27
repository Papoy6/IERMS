<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PilihInstansi;
use App\Models\Asesmen;
use App\Models\AuditLog;
use App\Models\Indikator;
use App\Models\Tindakan;
use App\Services\Notifier;
use App\Services\Scoring;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GapController extends Controller
{
    use PilihInstansi;

    public function index(Request $r): View
    {
        [$daftarInstansi, $instansiId] = $this->instansiAktif($r);

        $asesmens = Asesmen::with('periode.kerangka', 'instansi')->where('instansi_id', $instansiId)->get();
        $gaps = $asesmens->mapWithKeys(fn ($a) => [$a->id => Scoring::gaps($a)]);

        return view('gap.index', [
            'daftarInstansi' => $daftarInstansi,
            'instansiId' => $instansiId,
            'asesmens' => $asesmens,
            'gaps' => $gaps,
            'tindakans' => Tindakan::with('indikator')->whereIn('asesmen_id', $asesmens->pluck('id'))->latest()->get(),
            'bisaBuat' => $r->user()->punyaPeran('super_admin', 'walidata'),
            'bisaUbah' => $r->user()->punyaPeran('super_admin', 'walidata', 'produsen_data'),
        ]);
    }

    public function store(Request $r): RedirectResponse
    {
        abort_unless($r->user()->punyaPeran('super_admin', 'walidata'), 403);

        $data = $r->validate([
            'asesmen_id' => ['required', 'exists:asesmens,id'],
            'indikator_id' => ['required', 'exists:indikators,id'],
            'tenggat' => ['nullable', 'date'],
        ]);

        $asesmen = Asesmen::findOrFail($data['asesmen_id']);
        $this->izinInstansi($r, $asesmen->instansi_id);

        $gap = Scoring::gaps($asesmen)->first(fn ($g) => (int) $g['indikator']->id === (int) $data['indikator_id']);
        abort_unless($gap, 422, 'Indikator ini tidak memiliki gap.');

        $indikator = Indikator::findOrFail($data['indikator_id']);
        $ada = Tindakan::where('asesmen_id', $asesmen->id)->where('indikator_id', $indikator->id)->exists();
        if ($ada) {
            return back()->with('galat', "Tindakan untuk {$indikator->kode} sudah ada.");
        }

        $t = Tindakan::create([
            'asesmen_id' => $asesmen->id,
            'indikator_id' => $indikator->id,
            'judul' => 'Perbaiki '.$indikator->kode.' '.$indikator->nama,
            'rekomendasi' => $gap['rekomendasi'],
            'status' => 'terbuka',
            'tenggat' => $data['tenggat'] ?? null,
            'penanggung_jawab_id' => $r->user()->id,
        ]);
        AuditLog::catat('tindakan_dibuat', $t);
        Notifier::keRole('produsen_data', $asesmen->instansi_id, 'Tindakan baru', $t->judul, route('gap.index', [], false));

        return back()->with('ok', 'Tindakan dibuat.');
    }

    public function update(Request $r, Tindakan $tindakan): RedirectResponse
    {
        abort_unless($r->user()->punyaPeran('super_admin', 'walidata', 'produsen_data'), 403);
        $tindakan->load('asesmen');
        $this->izinInstansi($r, $tindakan->asesmen->instansi_id);

        $data = $r->validate(['status' => ['required', 'in:terbuka,berjalan,selesai']]);
        $tindakan->update(['status' => $data['status']]);
        AuditLog::catat('tindakan_status', $tindakan, ['status' => $data['status']]);

        return back()->with('ok', 'Status tindakan diperbarui.');
    }
}
