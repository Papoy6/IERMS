<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aspek extends Model
{
    use Diaudit;

    public $timestamps = false;

    protected $guarded = [];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    public function indikators(): HasMany
    {
        return $this->hasMany(Indikator::class)->orderBy('nomor');
    }
}
