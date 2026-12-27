<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ForumTopik extends Model
{
    protected $table = 'forum_topiks';

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function balasans(): HasMany
    {
        return $this->hasMany(ForumBalasan::class, 'forum_topik_id')->orderBy('id');
    }
}
