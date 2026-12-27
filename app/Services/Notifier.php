<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;

class Notifier
{
    /** Kirim notifikasi dalam aplikasi ke sekumpulan pengguna. */
    public static function kirim(iterable $users, string $judul, string $pesan, ?string $url = null): void
    {
        foreach ($users as $u) {
            Notifikasi::create(['user_id' => $u->id, 'judul' => $judul, 'pesan' => $pesan, 'url' => $url]);
        }
    }

    /** Kirim ke semua pengguna aktif dengan peran tertentu, opsional dibatasi pada satu instansi. */
    public static function keRole(string $role, ?int $instansiId, string $judul, string $pesan, ?string $url = null): void
    {
        $q = User::where('is_active', true)->whereHas('role', fn ($r) => $r->where('kode', $role));
        if ($instansiId !== null) {
            $q->where('instansi_id', $instansiId);
        }

        self::kirim($q->get(), $judul, $pesan, $url);
    }
}
