<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitKerja extends Model
{
    use Diaudit;

    protected $table = 'unit_kerjas';

    protected $guarded = [];

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }
}
