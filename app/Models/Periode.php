<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Periode extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
    }

    public function kerangka(): BelongsTo
    {
        return $this->belongsTo(Kerangka::class);
    }

    public function paketInstrumen(): BelongsTo
    {
        return $this->belongsTo(PaketInstrumen::class, 'paket_instrumen_id');
    }

    public function asesmens(): HasMany
    {
        return $this->hasMany(Asesmen::class);
    }
}
