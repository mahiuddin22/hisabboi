<?php

namespace App\Models;

use App\Traits\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use BelongsToBusiness;

    protected $guarded = [];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
