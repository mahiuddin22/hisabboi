<?php

namespace App\Models;

use App\Traits\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class HalakhataEventCustomer extends Model
{
    use BelongsToBusiness;

    protected $guarded = [];

    protected $casts = [
        'initial_due' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function event()
    {
        return $this->belongsTo(HalakhataEvent::class, 'halakhata_event_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
