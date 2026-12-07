<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function __construct(private readonly SaleService $saleService)
    {
    }

    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('sales.view')) {
            return response()->json(['success' => false, 'message' => 'বিক্রয় চালান তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        $result = $this->saleService->list(
            $request->only('search', 'date', 'from_date', 'to_date', 'payment_status', 'payment_type', 'user_id', 'min_amount', 'max_amount'),
            (int) $request->get('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'data' => $result['sales'],
            'total_sales_amount' => $result['total_sales_amount'],
        ]);
    }

    public function show(Request $request, Sale $sale)
    {
        if (!$request->user()->hasPermission('sales.view')) {
            return response()->json(['success' => false, 'message' => 'বিক্রয় চালান দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $sale->load(['customer', 'user', 'items.product']),
        ]);
    }

    public function receipt(Request $request, Sale $sale)
    {
        if (!$request->user()->hasPermission('sales.view') && !$request->user()->hasPermission('pos.create')) {
            return response()->json(['success' => false, 'message' => 'রসিদ দেখার অনুমতি আপনার নেই।'], 403);
        }

        $sale->load(['customer', 'user', 'items.product', 'business']);

        return response()->json([
            'success' => true,
            'data' => $sale,
        ]);
    }

    public function destroy(Request $request, Sale $sale)
    {
        if (!$request->user()->hasPermission('sales.delete')) {
            return response()->json(['success' => false, 'message' => 'বিক্রয় চালান বাতিল বা মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        try {
            $sale = $this->saleService->cancel($sale);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'বিক্রয়টি সফলভাবে বাতিল করা হয়েছে এবং পণ্যের স্টক ফেরত দেওয়া হয়েছে।',
            'data' => $sale,
        ]);
    }
}
