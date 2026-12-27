<?php

namespace App\Http\Controllers;

use App\Models\Indikator;
use App\Models\Kerangka;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KerangkaController extends Controller
{
    public function index(): View
    {
        $indikatorPerKerangka = Indikator::query()
            ->join('aspeks', 'indikators.aspek_id', '=', 'aspeks.id')
            ->join('domains', 'aspeks.domain_id', '=', 'domains.id')
            ->select('domains.kerangka_id', DB::raw('count(*) as total'))
            ->groupBy('domains.kerangka_id')
            ->pluck('total', 'kerangka_id');

        return view('kerangka.index', [
            'kerangkas' => Kerangka::withCount('domains')->orderBy('id')->get(),
            'indikatorPerKerangka' => $indikatorPerKerangka,
        ]);
    }

    public function show(Kerangka $kerangka): View
    {
        $kerangka->load(['predikats', 'domains.aspeks.indikators.kriterias']);

        return view('kerangka.show', compact('kerangka'));
    }
}
