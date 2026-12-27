<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jawaban extends Model
{
    protected $table = 'jawabans';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['diverifikasi_at' => 'datetime'];
    }

    public function asesmen(): BelongsTo
    {
        return $this->belongsTo(Asesmen::class);
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class);
    }

    public function kriterias(): HasMany
    {
        return $this->hasMany(JawabanKriteria::class);
    }
}
