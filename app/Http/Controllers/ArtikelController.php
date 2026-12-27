<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pusat pengetahuan: pedoman, regulasi, materi pelatihan, dan tanya jawab. */
class ArtikelController extends Controller
{
    private const KATEGORI = ['pedoman' => 'Pedoman', 'regulasi' => 'Regulasi', 'pelatihan' => 'Materi pelatihan', 'faq' => 'Tanya jawab'];

    public function index(Request $r): View
    {
        $q = trim((string) $r->query('q', ''));
        $artikels = Artikel::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('judul', 'like', "%{$q}%")->orWhere('ringkasan', 'like', "%{$q}%")->orWhere('isi', 'like', "%{$q}%")))
            ->orderBy('judul')->get()->groupBy('kategori');

        return view('artikel.index', ['artikels' => $artikels, 'q' => $q, 'kategori' => self::KATEGORI]);
    }

    public function show(Artikel $artikel): View
    {
        return view('artikel.show', ['artikel' => $artikel, 'kategori' => self::KATEGORI]);
    }

    public function create(): View
    {
        return view('artikel.form', ['artikel' => new Artikel(['kategori' => 'pedoman']), 'kategori' => self::KATEGORI]);
    }

    public function store(Request $r): RedirectResponse
    {
        $a = Artikel::create($this->validasi($r) + ['dibuat_oleh' => $r->user()->id]);

        return redirect()->route('artikel.show', $a)->with('ok', 'Artikel dibuat.');
    }

    public function edit(Artikel $artikel): View
    {
        return view('artikel.form', ['artikel' => $artikel, 'kategori' => self::KATEGORI]);
    }

    public function update(Request $r, Artikel $artikel): RedirectResponse
    {
        $artikel->update($this->validasi($r));

        return redirect()->route('artikel.show', $artikel)->with('ok', 'Artikel diperbarui.');
    }

    public function destroy(Artikel $artikel): RedirectResponse
    {
        $artikel->delete();

        return redirect()->route('artikel.index')->with('ok', 'Artikel dihapus.');
    }

    private function validasi(Request $r): array
    {
        return $r->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'in:pedoman,regulasi,pelatihan,faq'],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'isi' => ['required', 'string', 'max:20000'],
            'tautan' => ['nullable', 'url', 'max:255'],
        ], ['judul.required' => 'Judul wajib diisi.', 'isi.required' => 'Isi wajib diisi.', 'tautan.url' => 'Tautan harus berupa alamat URL yang valid.']);
    }
}
