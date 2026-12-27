<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indikator extends Model
{
    use Diaudit;

    public $timestamps = false;

    protected $guarded = [];

    public function aspek(): BelongsTo
    {
        return $this->belongsTo(Aspek::class);
    }

    public function kriterias(): HasMany
    {
        return $this->hasMany(Kriteria::class)->orderBy('urutan');
    }

    public function jawabans(): HasMany
    {
        return $this->hasMany(Jawaban::class);
    }

    public function evidences(): BelongsToMany
    {
        return $this->belongsToMany(Evidence::class, 'evidence_indikator');
    }
}
