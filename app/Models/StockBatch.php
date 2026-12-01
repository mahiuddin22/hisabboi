<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockBatch extends Model
{
    protected $guarded = [];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'initial_qty' => 'decimal:2',
        'remaining_qty' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
