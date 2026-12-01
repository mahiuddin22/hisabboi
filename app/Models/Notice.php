<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'message',
        'type',        // 'emergency', 'normal'
        'target_type', // 'all', 'specific'
        'business_id',
        'is_active',
        'starts_at',
        'expires_at',
        'created_by',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'starts_at'  => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isEmergency(): bool
    {
        return $this->type === 'emergency';
    }

    public function isNormal(): bool
    {
        return $this->type === 'normal';
    }

    /**
     * নির্দিষ্ট দোকানের জন্য কার্যকর নোটিশ স্কোপ
     */
    public function scopeActiveForBusiness($query, ?int $businessId = null)
    {
        return $query->where('is_active', true)
            ->where(function ($q) use ($businessId) {
                $q->where('target_type', 'all');
                if ($businessId) {
                    $q->orWhere(function ($sub) use ($businessId) {
                        $sub->where('target_type', 'specific')
                            ->where('business_id', $businessId);
                    });
                }
            })
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            });
    }
}
