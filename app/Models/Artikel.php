<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;

class Artikel extends Model
{
    use Diaudit;

    protected $table = 'artikels';

    protected $guarded = [];
}
