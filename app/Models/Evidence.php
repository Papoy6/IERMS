<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Evidence extends Model
{
    protected $table = 'evidences';

    protected $guarded = [];

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }

    public function indikators(): BelongsToMany
    {
        return $this->belongsToMany(Indikator::class, 'evidence_indikator');
    }
}
