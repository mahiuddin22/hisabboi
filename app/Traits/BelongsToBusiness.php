<?php

namespace App\Traits;

use App\Models\Business;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToBusiness
{
    protected static function bootBelongsToBusiness()
    {
        // ডাটাবেস থেকে রিড করার সময় শুধুমাত্র নিজের দোকানের ডাটাই সিলেক্ট করবে
        static::addGlobalScope('business', function (Builder $builder) {
            if (auth()->check() && auth()->user()->business_id && auth()->user()->role !== 'superadmin') {
                $builder->where($builder->getModel()->getTable() . '.business_id', auth()->user()->business_id);
            }
        });

        // নতুন রেকর্ড ক্রিয়েট করার সময় অটোমেটিক নিজের business_id সেট করবে
        static::creating(function ($model) {
            if (auth()->check() && auth()->user()->business_id && empty($model->business_id)) {
                $model->business_id = auth()->user()->business_id;
            }
        });
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
