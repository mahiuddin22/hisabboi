<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'business_id',
        'name',
        'email',
        'google_id',
        'avatar',
        'phone',
        'role', // superadmin, owner, manager, cashier
        'permissions',
        'is_active',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    public function canManageBusiness(): bool
    {
        return in_array($this->role, ['superadmin', 'owner', 'manager']) || $this->hasPermission('reports');
    }

    public function customRole()
    {
        return $this->belongsTo(CustomRole::class, 'role', 'slug');
    }

    public function getRoleDisplayNameAttribute(): string
    {
        if ($this->isSuperAdmin()) {
            return 'সুপার অ্যাডমিন';
        }

        $custom = $this->customRole;
        if ($custom) {
            return $custom->name;
        }

        return match ($this->role) {
            'owner' => 'মালিক',
            'manager' => 'ম্যানেজার',
            'cashier' => 'ক্যাশিয়ার',
            default => ucfirst($this->role),
        };
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin() || $this->isOwner()) {
            return true;
        }

        // যদি এই নির্দিষ্ট কর্মচারীর জন্য নিজস্ব কাস্টম পারমিশন সেট করা থাকে
        if (!is_null($this->permissions) && is_array($this->permissions)) {
            return $this->hasCustomPermission($permission, $this->permissions);
        }

        $custom = $this->customRole;
        if ($custom && $custom->is_active) {
            return $custom->hasPermission($permission);
        }

        // Fallback for built-in roles
        if ($this->role === 'manager') {
            return true;
        }

        if ($this->role === 'cashier') {
            return in_array($permission, ['pos', 'pos.create', 'sales', 'sales.view', 'customers', 'customers.view', 'customers.create']);
        }

        return false;
    }

    public function hasCustomPermission(string $permission, array $perms): bool
    {
        if (in_array('*', $perms) || in_array($permission, $perms)) {
            return true;
        }

        if (!str_contains($permission, '.')) {
            if ($permission === 'categories_brands') {
                return $this->hasCustomPermission('categories', $perms);
            }

            foreach ($perms as $p) {
                if (str_starts_with($p, $permission . '.') || $p === $permission) {
                    return true;
                }
            }
        } else {
            $parts = explode('.', $permission);
            $module = $parts[0];

            if (in_array($module, $perms)) {
                return true;
            }

            if ($module === 'categories' && in_array('categories_brands', $perms)) {
                return true;
            }
        }

        return false;
    }

    /**
     * এই কর্মচারীর কার্যকর পারমিশন তালিকা (অ্যারে)
     */
    public function getEffectivePermissions(): array
    {
        if ($this->isOwner() || $this->isSuperAdmin()) {
            return ['*'];
        }

        if (!is_null($this->permissions) && is_array($this->permissions)) {
            return $this->permissions;
        }

        $custom = $this->customRole;
        if ($custom && is_array($custom->permissions)) {
            return $custom->permissions;
        }

        if ($this->role === 'cashier') {
            return ['pos.create', 'sales.view', 'customers.view', 'customers.create'];
        }

        return [];
    }

    /**
     * এই ইউজারের সব এক্টিভিটি লগ
     */
    public function activities()
    {
        return $this->hasMany(StaffActivity::class);
    }

    /**
     * সর্বশেষ এক্টিভিটি (চলমান সেশন অথবা শেষ সেশন)
     */
    public function latestActivity()
    {
        return $this->hasOne(StaffActivity::class)->latestOfMany();
    }

    /**
     * ইউজারের অনলাইন স্ট্যাটাস এবং বিস্তারিত এক্টিভিটি পরিসংখ্যান
     */
    public function getActivityStats(): array
    {
        $onlineThreshold = now()->subMinutes(15);
        $latest = $this->relationLoaded('latestActivity') ? $this->latestActivity : $this->latestActivity()->first();
        
        $isOnline = $latest 
            && is_null($latest->logged_out_at) 
            && $latest->last_seen_at 
            && $latest->last_seen_at >= $onlineThreshold;

        // কতদিন ধরে ইউজার (অ্যাকাউন্ট বয়স)
        $userDays = max(1, (int) $this->created_at->diffInDays(now()));

        // মোট অনলাইন মিনিট এবং সক্রিয় দিনসমূহ
        $activities = $this->relationLoaded('activities') ? $this->activities : $this->activities()->get();
        $totalMinutes = 0;
        $activeDates = [];

        foreach ($activities as $act) {
            $start = $act->logged_in_at ?? $act->created_at;
            $end = $act->logged_out_at ?? $act->last_seen_at ?? $start;
            if ($start && $end && $end >= $start) {
                $diff = $start->diffInMinutes($end);
                // সেশন অস্বাভাবিক বড় হলে (লগআউট না করলে) সর্বোচ্চ ১২ ঘণ্টা পর্যন্ত ধরা হয়
                $totalMinutes += min($diff, 720);
            }
            if ($act->created_at) {
                $activeDates[$act->created_at->format('Y-m-d')] = true;
            }
        }

        if ($isOnline && empty($activeDates)) {
            $activeDates[now()->format('Y-m-d')] = true;
        }

        $activeDays = max(count($activeDates), $isOnline ? 1 : 0);
        $dailyAvgMinutes = $activeDays > 0 ? (int) round($totalMinutes / $activeDays) : 0;

        return [
            'is_online'          => $isOnline,
            'last_seen_at'       => $latest ? $latest->last_seen_at : null,
            'user_days'          => $userDays,
            'active_days'        => $activeDays,
            'total_minutes'      => $totalMinutes,
            'total_duration'     => static::formatActivityDuration($totalMinutes),
            'daily_avg_minutes'  => $dailyAvgMinutes,
            'daily_avg_duration' => static::formatActivityDuration($dailyAvgMinutes),
        ];
    }

    public static function formatActivityDuration(int $mins): string
    {
        if ($mins < 60) {
            return $mins . ' মিনিট';
        }

        $hours = intdiv($mins, 60);
        $remaining = $mins % 60;
        if ($remaining === 0) {
            return $hours . ' ঘণ্টা';
        }
        return $hours . ' ঘণ্টা ' . $remaining . ' মিনিট';
    }
}
