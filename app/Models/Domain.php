<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Domain extends Model
{
    use Diaudit;

    public $timestamps = false;

    protected $guarded = [];

    public function kerangka(): BelongsTo
    {
        return $this->belongsTo(Kerangka::class);
    }

    public function paketInstrumen(): BelongsTo
    {
        return $this->belongsTo(PaketInstrumen::class, 'paket_instrumen_id');
    }

    public function aspeks(): HasMany
    {
        return $this->hasMany(Aspek::class)->orderBy('urutan');
    }
}
