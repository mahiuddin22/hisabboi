<?php

namespace App\Models;

use App\Traits\BelongsToBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use BelongsToBusiness;

    protected $guarded = [];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'stock_quantity' => 'decimal:2',
        'alert_quantity' => 'decimal:2',
        'expiry_date' => 'date',
        'expiry_alert_days' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $appends = [
        'expiry_status',
        'days_to_expiry',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockBatches()
    {
        return $this->hasMany(StockBatch::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->alert_quantity;
    }

    public function isExpired(): bool
    {
        if (!$this->expiry_date) {
            return false;
        }

        return $this->expiry_date->copy()->startOfDay()->lt(now()->startOfDay());
    }

    public function isExpiringSoon(): bool
    {
        if (!$this->expiry_date || $this->isExpired()) {
            return false;
        }

        $alertDays = (int) ($this->expiry_alert_days ?? 30);

        return $this->expiry_date->copy()->startOfDay()->lte(now()->startOfDay()->addDays($alertDays));
    }

    public function getExpiryStatusAttribute(): string
    {
        if (!$this->expiry_date) {
            return 'none';
        }

        if ($this->isExpired()) {
            return 'expired';
        }

        if ($this->isExpiringSoon()) {
            return 'expiring_soon';
        }

        return 'valid';
    }

    public function getDaysToExpiryAttribute(): ?int
    {
        if (!$this->expiry_date) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->expiry_date->copy()->startOfDay(), false);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', now()->toDateString());
    }

    public function scopeExpiringSoon(Builder $query): Builder
    {
        $today = now()->toDateString();
        $expr = DB::getDriverName() === 'sqlite'
            ? 'CAST((julianday(expiry_date) - julianday(?)) AS INTEGER) <= COALESCE(expiry_alert_days, 30)'
            : 'DATEDIFF(expiry_date, ?) <= COALESCE(expiry_alert_days, 30)';

        return $query->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', $today)
            ->whereRaw($expr, [$today]);
    }

    public function scopeExpiringOrExpired(Builder $query): Builder
    {
        $today = now()->toDateString();
        $expr = DB::getDriverName() === 'sqlite'
            ? 'CAST((julianday(expiry_date) - julianday(?)) AS INTEGER) <= COALESCE(expiry_alert_days, 30)'
            : 'DATEDIFF(expiry_date, ?) <= COALESCE(expiry_alert_days, 30)';

        return $query->whereNotNull('expiry_date')
            ->whereRaw($expr, [$today]);
    }
}
