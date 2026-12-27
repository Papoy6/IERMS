<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaketInstrumen extends Model
{
    protected $table = 'paket_instrumens';

    protected $guarded = [];

    public function kerangka(): BelongsTo
    {
        return $this->belongsTo(Kerangka::class);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class)->orderBy('urutan');
    }

    public function periodes(): HasMany
    {
        return $this->hasMany(Periode::class);
    }

    /** Hitung SHA-256 dari seluruh konten indikator dalam paket ini. */
    public function hitungHash(): string
    {
        $data = $this->domains()
            ->with('aspeks.indikators.kriterias')
            ->get()
            ->map(fn ($d) => [
                'kode'  => $d->kode,
                'nama'  => $d->nama,
                'bobot' => (float) $d->bobot,
                'aspeks' => $d->aspeks->map(fn ($a) => [
                    'kode'  => $a->kode,
                    'nama'  => $a->nama,
                    'bobot' => (float) $a->bobot,
                    'indikators' => $a->indikators->map(fn ($i) => [
                        'kode'  => $i->kode,
                        'nama'  => $i->nama,
                        'bobot' => (float) $i->bobot,
                        'kriterias' => $i->kriterias->map(fn ($k) => [
                            'teks'         => $k->teks,
                            'level'        => $k->level,
                            'bobot'        => (float) $k->bobot,
                            'bukti_dukung' => $k->bukti_dukung,
                            'berlaku_untuk' => $k->berlaku_untuk,
                        ])->all(),
                    ])->all(),
                ])->all(),
            ])->all();

        return hash('sha256', json_encode($data));
    }

    /** Paket "live" untuk kerangka ini: domains dengan paket_instrumen_id = id paket ini. */
    public function jumlahIndikator(): int
    {
        return Indikator::whereHas('aspek.domain', fn ($q) => $q->where('paket_instrumen_id', $this->id))->count();
    }
}
