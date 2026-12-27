<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PilihInstansi;
use App\Models\Asesmen;
use App\Models\Instansi;
use App\Services\Scoring;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Profil instansi 360°: ringkasan semua kerangka, progres, gap, dan tindakan untuk satu instansi. */
class ProfilInstansiController extends Controller
{
    use PilihInstansi;

    public function index(Request $r)
    {
        $u = $r->user();

        if ($u->adalahAdmin()) {
            return view('profilinstansi.index', ['instansis' => Instansi::orderBy('nama')->get()]);
        }

        abort_unless($u->instansi_id, 403, 'Akun Anda belum terhubung ke instansi.');

        return redirect()->route('profilinstansi.show', $u->instansi_id);
    }

    public function show(Request $r, Instansi $instansi): View
    {
        $this->izinInstansi($r, $instansi->id);
        $instansi->load('unitKerjas');

        $ringkasan = Asesmen::with('periode.kerangka')->where('instansi_id', $instansi->id)->get()
            ->map(fn ($a) => [
                'asesmen' => $a,
                'kerangka' => $a->periode->kerangka,
                'disetujui' => $a->jawabans()->where('status', 'disetujui')->count(),
                'total' => Scoring::jumlahIndikator($a->periode->kerangka_id),
                'gap' => Scoring::gaps($a)->count(),
                'tindakan' => $a->tindakans()->where('status', '!=', 'selesai')->count(),
            ]);

        return view('profilinstansi.show', compact('instansi', 'ringkasan'));
    }
}
