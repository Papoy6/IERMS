<?php

namespace App\Http\Controllers;

use App\Models\Instansi;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InstansiController extends Controller
{
    public function index(): View
    {
        return view('instansi.index', [
            'instansis' => Instansi::withCount(['users', 'asesmens', 'unitKerjas'])->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $r): RedirectResponse
    {
        $i = Instansi::create($this->validasi($r));

        return redirect()->route('instansi.edit', $i)->with('ok', "Instansi {$i->nama} dibuat. Tambahkan unit kerja bila perlu.");
    }

    public function edit(Instansi $instansi): View
    {
        return view('instansi.edit', ['instansi' => $instansi->load('unitKerjas')]);
    }

    public function update(Request $r, Instansi $instansi): RedirectResponse
    {
        $instansi->update($this->validasi($r, $instansi));

        return back()->with('ok', 'Data instansi diperbarui.');
    }

    public function destroy(Instansi $instansi): RedirectResponse
    {
        if ($instansi->users()->exists() || $instansi->asesmens()->exists() || $instansi->evidences()->exists()) {
            return back()->with('galat', 'Instansi tidak dapat dihapus karena sudah memiliki pengguna, asesmen, atau bukti dukung.');
        }

        $instansi->delete();

        return redirect()->route('instansi.index')->with('ok', 'Instansi dihapus.');
    }

    public function unitStore(Request $r, Instansi $instansi): RedirectResponse
    {
        $data = $r->validate(['nama' => ['required', 'string', 'max:255']], ['nama.required' => 'Nama unit kerja wajib diisi.']);
        $instansi->unitKerjas()->create($data);

        return back()->with('ok', 'Unit kerja ditambahkan.');
    }

    public function unitDestroy(Instansi $instansi, UnitKerja $unit): RedirectResponse
    {
        abort_unless((int) $unit->instansi_id === (int) $instansi->id, 404);
        $unit->delete();

        return back()->with('ok', 'Unit kerja dihapus.');
    }

    private function validasi(Request $r, ?Instansi $instansi = null): array
    {
        return $r->validate([
            'kode' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('instansis', 'kode')->ignore($instansi?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:pusat,daerah'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'kontak_walidata_nama' => ['nullable', 'string', 'max:255'],
            'kontak_walidata_email' => ['nullable', 'email', 'max:255'],
            'kontak_walidata_telepon' => ['nullable', 'string', 'max:40'],
        ], [
            'kode.unique' => 'Kode instansi sudah dipakai.',
            'kode.alpha_dash' => 'Kode hanya boleh berisi huruf, angka, strip, dan garis bawah.',
        ]);
    }
}
