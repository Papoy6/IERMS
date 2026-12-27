<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kriteria extends Model
{
    use Diaudit;

    public $timestamps = false;

    protected $guarded = [];

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class);
    }
}
