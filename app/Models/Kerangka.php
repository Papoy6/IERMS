<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kerangka extends Model
{
    use Diaudit;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class)->orderBy('urutan');
    }

    public function paketInstrumens(): HasMany
    {
        return $this->hasMany(PaketInstrumen::class)->orderByDesc('tahun');
    }

    public function predikats(): HasMany
    {
        return $this->hasMany(Predikat::class)->orderBy('urutan');
    }

    public function periodes(): HasMany
    {
        return $this->hasMany(Periode::class);
    }

    /** Predikat resmi untuk sebuah nilai indeks, sesuai tabel predikat kerangka ini. */
    public function predikatUntuk(float $nilai): ?string
    {
        foreach ($this->predikats as $p) {
            if ($p->batas_bawah === null) {
                return $p->label;
            }
            $batas = (float) $p->batas_bawah;
            if ($p->inklusif ? $nilai >= $batas : $nilai > $batas) {
                return $p->label;
            }
        }

        return null;
    }
}
