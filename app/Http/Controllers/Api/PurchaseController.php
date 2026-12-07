<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Services\PurchaseService;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function __construct(private readonly PurchaseService $purchaseService)
    {
    }

    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('suppliers.view')) {
            return response()->json(['success' => false, 'message' => 'ক্রয় চালান ও মহাজন হিসাব দেখার অনুমতি আপনার নেই।'], 403);
        }

        $result = $this->purchaseService->list(
            $request->only('supplier_id', 'from_date', 'to_date', 'payment_status', 'search'),
            (int) $request->get('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'data' => $result['purchases'],
            'total_purchase_amount' => $result['total_purchase_amount'],
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('suppliers.create')) {
            return response()->json(['success' => false, 'message' => 'নতুন ক্রয় চালান এন্ট্রি করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
        ]);

        $purchase = $this->purchaseService->create(
            $request->user(),
            $request->only('supplier_id', 'date', 'items', 'paid_amount', 'payment_method', 'notes')
        );

        return response()->json([
            'success' => true,
            'message' => 'ক্রয় চালান সফলভাবে সংরক্ষণ করা হয়েছে এবং পণ্যের স্টক বৃদ্ধি পেয়েছে।',
            'data' => $purchase->load(['supplier', 'items.product']),
        ], 201);
    }

    public function show(Request $request, Purchase $purchase)
    {
        if (!$request->user()->hasPermission('suppliers.view')) {
            return response()->json(['success' => false, 'message' => 'ক্রয় চালান দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $purchase->load(['supplier', 'items.product']),
        ]);
    }
}
