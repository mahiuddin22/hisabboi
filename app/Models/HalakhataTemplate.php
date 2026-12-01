<?php

namespace App\Models;

use App\Traits\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class HalakhataTemplate extends Model
{
    use BelongsToBusiness;

    protected $guarded = [];

    protected $casts = [
        'is_default' => 'boolean',
    ];
}
