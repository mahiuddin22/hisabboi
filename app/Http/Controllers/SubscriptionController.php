<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index()
    {
        $business = auth()->user()->business;
        $activeSubscription = $business->activeSubscription;
        $subscriptions = $business->subscriptions()->with('plan')->latest()->get();
        $plans = Plan::where('is_active', true)->where('slug', '!=', 'trial')->get();

        return view('subscriptions.index', compact('business', 'activeSubscription', 'subscriptions', 'plans'));
    }

    public function notice()
    {
        $business = auth()->user()->business;
        $activeSubscription = $business->activeSubscription;

        // যদি অলরেডি অ্যাক্টিভ থাকে তবে ড্যাশবোর্ডে পাঠিয়ে দিন
        if ($business->hasActiveSubscription()) {
            return redirect()->route('dashboard');
        }

        $plans = Plan::where('is_active', true)->where('slug', '!=', 'trial')->get();

        return view('subscriptions.notice', compact('business', 'activeSubscription', 'plans'));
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
        $business = auth()->user()->business;

        $price = $request->billing_cycle === 'yearly' ? $plan->yearly_price : $plan->monthly_price;
        $durationDays = $request->billing_cycle === 'yearly' ? 365 : 30;

        // যদি এখনো আগের সাবস্ক্রিপশন মেয়াদ অবশিষ্ট থাকে তবে তার শেষ থেকে নতুন মেয়াদ যোগ হবে
        $currentActive = $business->activeSubscription;
        $startsAt = ($currentActive && $currentActive->ends_at->isFuture()) ? $currentActive->ends_at : now();
        $endsAt = (clone $startsAt)->addDays($durationDays);

        Subscription::create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'billing_cycle' => $request->billing_cycle,
            'price' => $price,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'active', // SaaS লঞ্চের জন্য অটো অ্যাক্টিভ রাখা হয়েছে (প্রয়োজনে সুপার অ্যাডমিন পেন্ডিং করতে পারেন)
            'payment_method' => $request->payment_method,
            'transaction_id' => $request->transaction_id,
            'notes' => 'ক্লায়েন্ট পোর্টাল থেকে রিনিউ করা হয়েছে',
        ]);

        return redirect()->route('dashboard')->with('success', "আপনার সাবস্ক্রিপশন সফলভাবে নবায়ন হয়েছে! মেয়াদ: {$endsAt->format('d M, Y')} পর্যন্ত।");
    }
}
