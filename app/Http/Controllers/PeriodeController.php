<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Kerangka;
use App\Models\PaketInstrumen;
use App\Models\Periode;
use App\Services\Notifier;
use App\Services\PaketInstrumenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeriodeController extends Controller
{
    public function index(): View
    {
        return view('admin.periode', [
            'periodes'  => Periode::with('kerangka', 'paketInstrumen')->withCount('asesmens')->orderByDesc('tahun')->orderBy('kerangka_id')->get(),
            'kerangkas' => Kerangka::with(['paketInstrumens' => fn ($q) => $q->orderByDesc('tahun')])->orderBy('id')->get(),
        ]);
    }

    public function store(Request $r): RedirectResponse
    {
        $data = $r->validate([
            'kerangka_id'     => ['required', 'exists:kerangkas,id'],
            'tahun'           => ['required', 'integer', 'between:2020,2100',
                Rule::unique('periodes')->where(fn ($q) => $q->where('kerangka_id', $r->input('kerangka_id')))],
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status'          => ['required', 'in:draft,buka,tutup'],
            'paket_instrumen_id' => ['nullable', 'exists:paket_instrumens,id'],
        ], [
            'tahun.unique' => 'Periode untuk kerangka dan tahun ini sudah ada.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $kerangka = Kerangka::findOrFail($data['kerangka_id']);

        // Auto-assign paket instrumen jika tidak dipilih manual
        $infoResolusi = null;
        $paketId = $data['paket_instrumen_id'] ?? null;
        if (! $paketId) {
            $resolusi = PaketInstrumenService::resolusiPaketUntukTahun($kerangka, (int) $data['tahun']);
            $paketId = $resolusi['paket']?->id;
            $infoResolusi = $resolusi['keterangan'];
        }

        $p = Periode::create($data + [
            'nama' => $kerangka->kode . ' ' . $data['tahun'],
            'paket_instrumen_id' => $paketId,
        ]);
        AuditLog::catat('periode_dibuat', $p, ['status' => $p->status, 'paket_id' => $paketId]);
        $this->umumkanBuka($p);

        $pesan = "Periode {$p->nama} berhasil dibuat.";
        if ($infoResolusi) {
            $pesan .= ' ' . $infoResolusi;
        }

        return back()->with('ok', $pesan);
    }

    public function update(Request $r, Periode $periode): RedirectResponse
    {
        $data = $r->validate([
            'status' => ['required', 'in:draft,buka,tutup'],
            'paket_instrumen_id' => ['nullable', 'exists:paket_instrumens,id'],
        ]);
        $sebelum = $periode->status;
        $periode->update($data);
        AuditLog::catat('periode_status', $periode, ['status' => $data['status']]);
        if ($sebelum !== 'buka') {
            $this->umumkanBuka($periode);
        }

        return back()->with('ok', "Periode {$periode->nama} sekarang berstatus {$data['status']}.");
    }

    private function umumkanBuka(Periode $p): void
    {
        if ($p->status === 'buka') {
            Notifier::keRole('produsen_data', null, 'Periode dibuka',
                "Periode {$p->nama} dibuka hingga {$p->tanggal_selesai->format('d M Y')}.", route('asesmen.index', [], false));
        }
    }
}

