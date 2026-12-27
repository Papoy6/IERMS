<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\Diaudit;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Diaudit, HasFactory, Notifiable;

    protected $fillable = ['role_id', 'instansi_id', 'name', 'email', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class);
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function jumlahNotifikasiBaru(): int
    {
        return $this->notifikasis()->whereNull('dibaca_at')->count();
    }

    /** Super Admin dan Admin Pusat dapat melihat semua instansi. */
    public function adalahAdmin(): bool
    {
        return $this->punyaPeran('super_admin', 'admin_pusat');
    }

    /** Cek apakah pengguna memiliki salah satu peran, mis. $user->punyaPeran('walidata', 'super_admin'). */
    public function punyaPeran(string ...$kode): bool
    {
        return in_array($this->role?->kode, $kode, true);
    }
}
