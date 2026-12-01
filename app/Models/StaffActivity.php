<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffActivity extends Model
{
    protected $fillable = [
        'user_id',
        'business_id',
        'logged_in_at',
        'logged_out_at',
        'last_seen_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'logged_in_at'  => 'datetime',
        'logged_out_at' => 'datetime',
        'last_seen_at'  => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * অনলাইন স্ট্যাটাস — লগআউট হয়নি এবং শেষ ১৫ মিনিটে সক্রিয় ছিল
     */
    public function getIsOnlineAttribute(): bool
    {
        return is_null($this->logged_out_at)
            && $this->last_seen_at
            && $this->last_seen_at->diffInMinutes(now()) < 15;
    }

    /**
     * সেশনের মোট সময় (মিনিটে)
     */
    public function getDurationAttribute(): ?string
    {
        if (!$this->logged_in_at) {
            return null;
        }

        $end = $this->logged_out_at ?? now();
        $mins = $this->logged_in_at->diffInMinutes($end);

        if ($mins < 60) {
            return $mins . ' মিনিট';
        }

        $hours = intdiv($mins, 60);
        $remaining = $mins % 60;
        return $hours . ' ঘন্টা' . ($remaining > 0 ? ' ' . $remaining . ' মিনিট' : '');
    }
}
