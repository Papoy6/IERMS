<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $r): View
    {
        return view('notifikasi.index', [
            'notifikasis' => $r->user()->notifikasis()->latest()->latest('id')->simplePaginate(20),
        ]);
    }

    /** Menandai satu notifikasi sebagai dibaca, lalu membuka tautannya bila ada. */
    public function baca(Request $r, Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless((int) $notifikasi->user_id === (int) $r->user()->id, 403);

        if ($notifikasi->dibaca_at === null) {
            $notifikasi->update(['dibaca_at' => now()]);
        }

        return $notifikasi->url ? redirect($notifikasi->url) : back();
    }

    public function bacaSemua(Request $r): RedirectResponse
    {
        $r->user()->notifikasis()->whereNull('dibaca_at')->update(['dibaca_at' => now()]);

        return back()->with('ok', 'Semua notifikasi ditandai dibaca.');
    }
}
