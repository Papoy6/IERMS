<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Catat satu aktivitas. Contoh: AuditLog::catat('login'); AuditLog::catat('nilai_disetujui', $jawaban, ['nilai' => 4]); */
    public static function catat(string $aksi, ?Model $subjek = null, array $data = []): self
    {
        return static::create([
            'user_id' => Auth::id(),
            'aksi' => $aksi,
            'subjek_tipe' => $subjek ? class_basename($subjek) : null,
            'subjek_id' => $subjek?->getKey(),
            'data' => $data ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
