<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;

class SubscriptionService
{
    public function activePlans(): Collection
    {
        return Plan::where('is_active', true)->where('slug', '!=', 'trial')->get();
    }

    public function getOverview(Business $business): array
    {
        return [
            'business' => $business,
            'active_subscription' => $business->activeSubscription()->with('plan')->first(),
            'has_active_subscription' => $business->hasActiveSubscription(),
            'has_pro_plan' => $business->hasProPlan(),
            'subscriptions' => $business->subscriptions()->with('plan')->latest()->get(),
            'plans' => $this->activePlans(),
        ];
    }

    public function getStatus(Business $business): array
    {
        $activeSub = $business->activeSubscription()->with('plan')->first();
        $daysLeft = $activeSub ? max(0, (int) now()->diffInDays($activeSub->ends_at, false)) : 0;

        return [
            'is_active' => $business->hasActiveSubscription(),
            'has_pro_plan' => $business->hasProPlan(),
            'days_left' => $daysLeft,
            'active_subscription' => $activeSub,
            'plans' => $this->activePlans(),
        ];
    }

    public function purchase(Business $business, array $data, string $notes): Subscription
    {
        $plan = Plan::findOrFail($data['plan_id']);

        $price = $data['billing_cycle'] === 'yearly' ? $plan->yearly_price : $plan->monthly_price;
        $durationDays = $data['billing_cycle'] === 'yearly' ? 365 : 30;

        $currentActive = $business->activeSubscription;
        $startsAt = ($currentActive && $currentActive->ends_at->isFuture()) ? $currentActive->ends_at : now();
        $endsAt = (clone $startsAt)->addDays($durationDays);

        return Subscription::create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'billing_cycle' => $data['billing_cycle'],
            'price' => $price,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'active',
            'payment_method' => $data['payment_method'],
            'transaction_id' => $data['transaction_id'],
            'notes' => $notes,
        ]);
    }
}
