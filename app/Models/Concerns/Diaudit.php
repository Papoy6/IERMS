<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

/**
 * Mencatat pembuatan, perubahan, dan penghapusan data oleh pengguna yang sedang login.
 * Proses tanpa pengguna (seeder, perintah artisan) sengaja tidak dicatat agar log tidak penuh.
 */
trait Diaudit
{
    public static function bootDiaudit(): void
    {
        static::created(function ($m) {
            if (Auth::check()) {
                AuditLog::catat(static::aksiAudit('dibuat'), $m, $m->dataAudit($m->getAttributes()));
            }
        });

        static::updated(function ($m) {
            $berubah = $m->dataAudit($m->getChanges());
            if (Auth::check() && $berubah) {
                AuditLog::catat(static::aksiAudit('diubah'), $m, ['perubahan' => $berubah]);
            }
        });

        static::deleted(function ($m) {
            if (Auth::check()) {
                AuditLog::catat(static::aksiAudit('dihapus'), $m);
            }
        });
    }

    protected static function aksiAudit(string $kata): string
    {
        return strtolower(class_basename(static::class)).'_'.$kata;
    }

    /** Buang kolom sensitif dan kolom waktu dari data yang dicatat. */
    protected function dataAudit(array $data): array
    {
        return array_diff_key($data, array_flip(['password', 'remember_token', 'updated_at', 'created_at', 'last_login_at']));
    }
}
