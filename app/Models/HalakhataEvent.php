<?php

namespace App\Models;

use App\Traits\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class HalakhataEvent extends Model
{
    use BelongsToBusiness;

    protected $guarded = [];

    protected $casts = [
        'event_date' => 'date',
        'target_amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function eventCustomers()
    {
        return $this->hasMany(HalakhataEventCustomer::class, 'halakhata_event_id');
    }

    public function payments()
    {
        return $this->hasMany(CustomerPayment::class, 'halakhata_event_id');
    }

    public function commLogs()
    {
        return $this->hasMany(HalakhataCommLog::class, 'halakhata_event_id');
    }
}
