<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PilihInstansi;
use App\Models\AuditLog;
use App\Models\Evidence;
use App\Models\Indikator;
use App\Models\Kerangka;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EvidenceController extends Controller
{
    use PilihInstansi;

    public function index(Request $r): View
    {
        [$daftarInstansi, $instansiId] = $this->instansiAktif($r);

        return view('evidence.index', [
            'daftarInstansi' => $daftarInstansi,
            'instansiId' => $instansiId,
            'evidences' => Evidence::with('indikators')->where('instansi_id', $instansiId)->latest()->get(),
            'kerangkas' => Kerangka::where('aktif', true)->with('domains.aspeks.indikators')->get(),
            'jenisBukti' => ['SK', 'SOP', 'Perkada', 'Notulensi', 'Dokumen', 'Lainnya'],
        ]);
    }

    public function store(Request $r): RedirectResponse
    {
        $data = $r->validate([
            'judul' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:SK,SOP,Perkada,Notulensi,Dokumen,Lainnya'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'indikator_ids' => ['required', 'array', 'min:1'],
            'indikator_ids.*' => ['integer', 'exists:indikators,id'],
            'berkas' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg', 'max:'.config('ierms.upload_max_kb')],
        ], [
            'judul.required' => 'Judul bukti wajib diisi.',
            'indikator_ids.required' => 'Pilih minimal satu indikator yang didukung bukti ini.',
            'berkas.max' => 'Ukuran berkas maksimal '.(config('ierms.upload_max_kb') / 1024).' MB.',
            'berkas.mimes' => 'Format berkas harus pdf, doc, docx, xls, xlsx, png, atau jpg.',
        ]);

        $instansiId = $r->user()->adalahAdmin() ? $r->integer('instansi_id') : (int) $r->user()->instansi_id;
        $this->izinInstansi($r, $instansiId);

        $path = $nama = null;
        if ($r->hasFile('berkas')) {
            $f = $r->file('berkas');
            $path = $f->store('evidences');          // disimpan privat di storage/app/private/evidences
            $nama = $f->getClientOriginalName();
        }

        $ev = Evidence::create([
            'instansi_id' => $instansiId,
            'judul' => $data['judul'],
            'jenis' => $data['jenis'],
            'keterangan' => $data['keterangan'] ?? null,
            'file_path' => $path,
            'file_nama' => $nama,
            'diunggah_oleh' => $r->user()->id,
        ]);
        $ev->indikators()->sync($data['indikator_ids']);
        AuditLog::catat('evidence_ditambah', $ev, ['judul' => $ev->judul]);

        return back()->with('ok', 'Bukti dukung ditambahkan.');
    }

    public function unduh(Request $r, Evidence $evidence)
    {
        $this->izinInstansi($r, $evidence->instansi_id);
        abort_unless($evidence->file_path && Storage::exists($evidence->file_path), 404, 'Berkas tidak tersedia.');

        return Storage::download($evidence->file_path, $evidence->file_nama);
    }

    public function destroy(Request $r, Evidence $evidence): RedirectResponse
    {
        $this->izinInstansi($r, $evidence->instansi_id);

        if ($evidence->file_path) {
            Storage::delete($evidence->file_path);
        }
        AuditLog::catat('evidence_dihapus', $evidence, ['judul' => $evidence->judul]);
        $evidence->delete();

        return back()->with('ok', 'Bukti dukung dihapus.');
    }
}
