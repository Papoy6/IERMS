<?php

namespace App\Http\Controllers;

use App\Models\ForumTopik;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumController extends Controller
{
    public function index(Request $r): View
    {
        $kategori = in_array($r->query('kategori'), ['tanya', 'pengumuman', 'bantuan'], true) ? $r->query('kategori') : null;

        return view('forum.index', [
            'topiks' => ForumTopik::with('user')->withCount('balasans')
                ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
                ->orderByRaw("kategori = 'pengumuman' desc")->latest()->simplePaginate(15)->withQueryString(),
            'kategori' => $kategori,
            'bisaUmumkan' => $r->user()->adalahAdmin(),
        ]);
    }

    public function store(Request $r): RedirectResponse
    {
        $data = $r->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'max:5000'],
            'kategori' => ['required', 'in:tanya,pengumuman,bantuan'],
        ], ['judul.required' => 'Judul wajib diisi.', 'isi.required' => 'Isi pesan wajib diisi.']);

        abort_if($data['kategori'] === 'pengumuman' && ! $r->user()->adalahAdmin(), 403, 'Hanya admin yang dapat membuat pengumuman.');

        $topik = ForumTopik::create($data + ['user_id' => $r->user()->id]);

        if ($topik->kategori === 'pengumuman') {
            Notifier::kirim(
                User::where('is_active', true)->where('id', '!=', $r->user()->id)->get(),
                'Pengumuman baru',
                $topik->judul,
                route('forum.show', $topik, false)
            );
        }

        return redirect()->route('forum.show', $topik)->with('ok', 'Topik dibuat.');
    }

    public function show(ForumTopik $topik): View
    {
        return view('forum.show', ['topik' => $topik->load('user', 'balasans.user')]);
    }

    public function balas(Request $r, ForumTopik $topik): RedirectResponse
    {
        if ($topik->status === 'selesai') {
            return back()->with('galat', 'Topik ini sudah ditutup.');
        }

        $data = $r->validate(['isi' => ['required', 'string', 'max:5000']], ['isi.required' => 'Isi balasan wajib diisi.']);
        $topik->balasans()->create($data + ['user_id' => $r->user()->id]);

        if ((int) $topik->user_id !== (int) $r->user()->id) {
            Notifier::kirim([$topik->user], 'Balasan baru', $r->user()->name.' membalas topik "'.$topik->judul.'".', route('forum.show', $topik, false));
        }

        return back()->with('ok', 'Balasan terkirim.');
    }

    /** Menutup atau membuka kembali topik. Hanya pembuat topik atau admin. */
    public function tutup(Request $r, ForumTopik $topik): RedirectResponse
    {
        abort_unless($r->user()->adalahAdmin() || (int) $topik->user_id === (int) $r->user()->id, 403);

        $topik->update(['status' => $topik->status === 'selesai' ? 'terbuka' : 'selesai']);

        return back()->with('ok', 'Status topik diperbarui.');
    }
}
