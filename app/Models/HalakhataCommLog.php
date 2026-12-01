<?php

namespace App\Models;

use App\Traits\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class HalakhataCommLog extends Model
{
    use BelongsToBusiness;

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
        'sent_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(HalakhataEvent::class, 'halakhata_event_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function template()
    {
        return $this->belongsTo(HalakhataTemplate::class, 'template_id');
    }
}
