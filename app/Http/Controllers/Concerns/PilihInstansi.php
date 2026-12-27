<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Instansi;
use Illuminate\Http\Request;

trait PilihInstansi
{
    /**
     * Super Admin dan Admin Pusat boleh memilih instansi (?instansi=ID).
     * Peran lain hanya melihat instansinya sendiri.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: int}
     */
    protected function instansiAktif(Request $r): array
    {
        $u = $r->user();

        if ($u->adalahAdmin()) {
            $daftar = Instansi::orderBy('nama')->get();
            $id = $r->integer('instansi') ?: (int) $daftar->first()?->id;

            return [$daftar, $id];
        }

        return [Instansi::whereKey($u->instansi_id)->get(), (int) $u->instansi_id];
    }

    protected function izinInstansi(Request $r, int $instansiId): void
    {
        $u = $r->user();
        abort_unless($u->adalahAdmin() || ($u->instansi_id !== null && (int) $u->instansi_id === $instansiId), 403, 'Data ini milik instansi lain.');
    }
}
