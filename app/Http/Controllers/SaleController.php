<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function __construct(private readonly SaleService $saleService)
    {
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('sales.view')) {
            abort(403, 'বিক্রয় চালান তালিকা দেখার অনুমতি আপনার নেই।');
        }

        $result = $this->saleService->list(
            $request->only('search', 'date', 'from_date', 'to_date', 'payment_status', 'payment_type', 'user_id', 'min_amount', 'max_amount'),
            15,
            true
        );

        $sales = $result['sales'];
        $totalSalesAmount = $result['total_sales_amount'];
        $cashiers = User::where('business_id', auth()->user()->business_id)->get();

        return view('sales.index', compact('sales', 'totalSalesAmount', 'cashiers'));
    }

    public function show(Sale $sale)
    {
        if (!auth()->user()->hasPermission('sales.view')) {
            abort(403, 'বিক্রয় চালান দেখার অনুমতি আপনার নেই।');
        }

        $sale->load(['customer', 'user', 'items.product']);
        return view('sales.show', compact('sale'));
    }

    public function receipt(Sale $sale)
    {
        if (!auth()->user()->hasPermission('sales.view') && !auth()->user()->hasPermission('pos.create')) {
            abort(403, 'রসিদ দেখার অনুমতি আপনার নেই।');
        }

        $sale->load(['customer', 'user', 'items.product', 'business']);
        return view('sales.receipt', compact('sale'));
    }

    public function destroy(Sale $sale)
    {
        if (!auth()->user()->hasPermission('sales.delete')) {
            abort(403, 'বিক্রয় চালান বাতিল বা মুছে ফেলার অনুমতি আপনার নেই।');
        }

        try {
            $this->saleService->cancel($sale);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'বিক্রয়টি সফলভাবে বাতিল করা হয়েছে এবং পণ্যের স্টক ফেরত দেওয়া হয়েছে।');
    }
}
