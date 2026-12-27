<?php

namespace App\Http\Controllers;

use App\Models\Asesmen;
use App\Models\Kerangka;
use App\Models\Periode;
use App\Services\Scoring;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Dashboard eksekutif: ringkasan skor seluruh instansi dan rata-rata nasional per kerangka. */
class NasionalController extends Controller
{
    public function index(Request $r): View
    {
        $tahunList = Periode::query()->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');
        $tahun = $r->integer('tahun') ?: (int) ($tahunList->first() ?? date('Y'));

        $data = Kerangka::where('aktif', true)->with('predikats')->orderBy('id')->get()->map(function ($k) use ($tahun) {
            $asesmens = Asesmen::with('instansi')
                ->withCount(['jawabans as disetujui_count' => fn ($q) => $q->where('status', 'disetujui')])
                ->whereHas('periode', fn ($q) => $q->where('kerangka_id', $k->id)->where('tahun', $tahun))
                ->get();

            $dengan = $asesmens->whereNotNull('nilai_indeks');
            $rata = $dengan->isNotEmpty() ? (float) $dengan->avg('nilai_indeks') : null;

            return [
                'kerangka' => $k,
                'asesmens' => $asesmens->sortByDesc(fn ($a) => (float) $a->nilai_indeks)->values(),
                'rata' => $rata,
                'predikat' => $rata !== null ? $k->predikatUntuk($rata) : null,
                'total' => Scoring::jumlahIndikator($k->id),
            ];
        });

        return view('nasional.index', compact('data', 'tahun', 'tahunList'));
    }
}
