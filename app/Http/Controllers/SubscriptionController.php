<?php

namespace App\Http\Controllers;

use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptionService)
    {
    }

    public function index()
    {
        $overview = $this->subscriptionService->getOverview(auth()->user()->business);

        return view('subscriptions.index', [
            'business' => $overview['business'],
            'activeSubscription' => $overview['active_subscription'],
            'subscriptions' => $overview['subscriptions'],
            'plans' => $overview['plans'],
        ]);
    }

    public function notice()
    {
        $business = auth()->user()->business;
        $activeSubscription = $business->activeSubscription;

        if ($business->hasActiveSubscription()) {
            return redirect()->route('dashboard');
        }

        $plans = $this->subscriptionService->activePlans();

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

        $subscription = $this->subscriptionService->purchase(
            auth()->user()->business,
            $request->only('plan_id', 'billing_cycle', 'payment_method', 'transaction_id'),
            'ক্লায়েন্ট পোর্টাল থেকে রিনিউ করা হয়েছে'
        );

        return redirect()->route('dashboard')->with(
            'success',
            "আপনার সাবস্ক্রিপশন সফলভাবে নবায়ন হয়েছে! মেয়াদ: {$subscription->ends_at->format('d M, Y')} পর্যন্ত।"
        );
    }
}
