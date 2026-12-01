<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function plans()
    {
        $plans = Plan::where('is_active', true)->where('slug', '!=', 'trial')->get();

        return response()->json([
            'success' => true,
            'data' => $plans,
        ]);
    }

    public function index(Request $request)
    {
        $business = $request->user()->business;
        if (!$business) {
            return response()->json([
                'success' => false,
                'message' => 'কোনো ব্যবসা পাওয়া যায়নি।',
            ], 404);
        }

        $activeSubscription = $business->activeSubscription()->with('plan')->first();
        $subscriptions = $business->subscriptions()->with('plan')->latest()->get();
        $plans = Plan::where('is_active', true)->where('slug', '!=', 'trial')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'business' => $business,
                'active_subscription' => $activeSubscription,
                'has_active_subscription' => $business->hasActiveSubscription(),
                'has_pro_plan' => $business->hasProPlan(),
                'subscriptions' => $subscriptions,
                'plans' => $plans,
            ],
        ]);
    }

    public function status(Request $request)
    {
        $business = $request->user()->business;
        if (!$business) {
            return response()->json([
                'success' => false,
                'message' => 'কোনো ব্যবসা পাওয়া যায়নি।',
            ], 404);
        }

        $activeSub = $business->activeSubscription()->with('plan')->first();
        $daysLeft = $activeSub ? max(0, (int) now()->diffInDays($activeSub->ends_at, false)) : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'is_active' => $business->hasActiveSubscription(),
                'has_pro_plan' => $business->hasProPlan(),
                'days_left' => $daysLeft,
                'active_subscription' => $activeSub,
                'plans' => Plan::where('is_active', true)->where('slug', '!=', 'trial')->get(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'billing_cycle' => 'required|in:monthly,yearly',
            'payment_method' => 'required|string',
            'transaction_id' => 'required|string|max:100',
        ], [
            'transaction_id.required' => 'বিকাশ বা নগদ ট্রানজেকশন আইডি (TrxID) দিন।',
        ]);

        $plan = Plan::findOrFail($request->plan_id);
        $business = $request->user()->business;

        if (!$business) {
            return response()->json([
                'success' => false,
                'message' => 'কোনো ব্যবসা পাওয়া যায়নি।',
            ], 404);
        }

        $price = $request->billing_cycle === 'yearly' ? $plan->yearly_price : $plan->monthly_price;
        $durationDays = $request->billing_cycle === 'yearly' ? 365 : 30;

        $currentActive = $business->activeSubscription;
        $startsAt = ($currentActive && $currentActive->ends_at->isFuture()) ? $currentActive->ends_at : now();
        $endsAt = (clone $startsAt)->addDays($durationDays);

        $subscription = Subscription::create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'billing_cycle' => $request->billing_cycle,
            'price' => $price,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'active',
            'payment_method' => $request->payment_method,
            'transaction_id' => $request->transaction_id,
            'notes' => 'API পোর্টাল থেকে রিনিউ করা হয়েছে',
        ]);

        return response()->json([
            'success' => true,
            'message' => "আপনার সাবস্ক্রিপশন সফলভাবে নবায়ন হয়েছে! মেয়াদ: {$endsAt->format('d M, Y')} পর্যন্ত।",
            'data' => $subscription->load('plan'),
        ], 201);
    }
}
