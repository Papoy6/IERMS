<?php

namespace App\Http\Controllers;

use App\Models\Asesmen;
use App\Models\Indikator;
use App\Models\Instansi;
use App\Models\Kerangka;
use App\Models\Kriteria;
use App\Models\Periode;
use App\Models\Tindakan;
use App\Services\Scoring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $indikatorPerKerangka = Indikator::query()
            ->join('aspeks', 'indikators.aspek_id', '=', 'aspeks.id')
            ->join('domains', 'aspeks.domain_id', '=', 'domains.id')
            ->select('domains.kerangka_id', DB::raw('count(*) as total'))
            ->groupBy('domains.kerangka_id')
            ->pluck('total', 'kerangka_id');

        // Ringkasan asesmen untuk instansi pengguna (bila terikat ke instansi)
        $ringkasan = collect();
        $tindakanTerbuka = 0;
        if ($user->instansi_id) {
            $ringkasan = Asesmen::with('periode.kerangka')->where('instansi_id', $user->instansi_id)->get()
                ->map(fn ($a) => [
                    'asesmen'  => $a,
                    'kerangka' => $a->periode->kerangka,
                    'disetujui' => $a->jawabans()->where('status', 'disetujui')->count(),
                    'total'    => Scoring::jumlahIndikator($a->periode->kerangka_id, $a->periode->paket_instrumen_id),
                ]);
            $tindakanTerbuka = Tindakan::whereIn('asesmen_id', $ringkasan->pluck('asesmen.id'))->where('status', '!=', 'selesai')->count();
        }

        return view('dashboard', [
            'kerangkas' => Kerangka::orderBy('id')->get(),
            'indikatorPerKerangka' => $indikatorPerKerangka,
            'totalKriteria' => Kriteria::count(),
            'totalInstansi' => Instansi::count(),
            'periodeBuka' => Periode::where('status', 'buka')->count(),
            'totalAsesmen' => Asesmen::count(),
            'ringkasan' => $ringkasan,
            'tindakanTerbuka' => $tindakanTerbuka,
        ]);
    }
}
