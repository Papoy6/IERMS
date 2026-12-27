<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanKriteria extends Model
{
    public $timestamps = false;

    protected $table = 'jawaban_kriterias';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['terpenuhi_mandiri' => 'boolean', 'terpenuhi_verifikasi' => 'boolean'];
    }

    public function jawaban(): BelongsTo
    {
        return $this->belongsTo(Jawaban::class);
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class);
    }
}
