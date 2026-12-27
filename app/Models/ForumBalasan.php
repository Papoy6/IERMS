<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ForumBalasan extends Model
{
    protected $table = 'forum_balasans';

    protected $guarded = [];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topik(): BelongsTo
    {
        return $this->belongsTo(ForumTopik::class, 'forum_topik_id');
    }
}
