<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptionService)
    {
    }

    public function plans()
    {
        return response()->json([
            'success' => true,
            'data' => $this->subscriptionService->activePlans(),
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

        return response()->json([
            'success' => true,
            'data' => $this->subscriptionService->getOverview($business),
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

        return response()->json([
            'success' => true,
            'data' => $this->subscriptionService->getStatus($business),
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

        $business = $request->user()->business;

        if (!$business) {
            return response()->json([
                'success' => false,
                'message' => 'কোনো ব্যবসা পাওয়া যায়নি।',
            ], 404);
        }

        $subscription = $this->subscriptionService->purchase(
            $business,
            $request->only('plan_id', 'billing_cycle', 'payment_method', 'transaction_id'),
            'API পোর্টাল থেকে রিনিউ করা হয়েছে'
        );

        return response()->json([
            'success' => true,
            'message' => "আপনার সাবস্ক্রিপশন সফলভাবে নবায়ন হয়েছে! মেয়াদ: {$subscription->ends_at->format('d M, Y')} পর্যন্ত।",
            'data' => $subscription->load('plan'),
        ], 201);
    }
}
