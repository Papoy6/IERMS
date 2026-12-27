<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asesmen extends Model
{
    protected $table = 'asesmens';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['diajukan_at' => 'datetime', 'selesai_at' => 'datetime'];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }

    public function jawabans(): HasMany
    {
        return $this->hasMany(Jawaban::class);
    }

    public function tindakans(): HasMany
    {
        return $this->hasMany(Tindakan::class);
    }
}
