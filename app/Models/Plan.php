<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = [];

    protected $casts = [
        'features' => 'array',
        'is_active' => 'boolean',
        'monthly_price' => 'decimal:2',
        'yearly_price' => 'decimal:2',
        'trial_days' => 'integer',
    ];

    protected $appends = [
        'is_pro',
    ];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * প্রো / আনলিমিটেড প্যাকেজ কি না তা যাচাই করে।
     */
    public function isPro(): bool
    {
        return in_array($this->slug, ['pro', 'unlimited'], true)
            || ((int) $this->product_limit === -1 && (int) $this->invoice_limit_monthly === -1);
    }

    public function getIsProAttribute(): bool
    {
        return $this->isPro();
    }
}
