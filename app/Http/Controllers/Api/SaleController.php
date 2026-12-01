<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Services\FifoStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('sales.view')) {
            return response()->json(['success' => false, 'message' => 'বিক্রয় চালান তালিকা দেখার অনুমতি আপনার নেই।'], 403);
        }

        $query = Sale::with(['customer', 'user', 'items.product']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('date')) {
            $query->where('date', $request->date);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'paid') {
                $query->where('due_amount', '<=', 0);
            } elseif ($request->payment_status === 'due') {
                $query->where('due_amount', '>', 0);
            }
        }

        if ($request->filled('payment_type')) {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('min_amount')) {
            $query->where('grand_total', '>=', (float) $request->min_amount);
        }

        if ($request->filled('max_amount')) {
            $query->where('grand_total', '<=', (float) $request->max_amount);
        }

        $totalSalesAmount = (float) (clone $query)->sum('grand_total');
        $sales = $query->latest()->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $sales,
            'total_sales_amount' => $totalSalesAmount,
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

        if ($sale->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'এই বিক্রয়টি ইতোমধ্যে বাতিল করা হয়েছে।',
            ], 422);
        }

        DB::transaction(function () use ($sale) {
            $fifoStock = app(FifoStockService::class);

            foreach ($sale->items as $item) {
                if ($item->product) {
                    $fifoStock->stockIn($item->product, (float) $item->quantity, (float) $item->unit_cost, 'RET-' . $sale->invoice_no);
                }
            }

            if ($sale->due_amount > 0 && $sale->customer) {
                $sale->customer->decrement('total_due', min($sale->due_amount, $sale->customer->total_due));
            }

            $sale->update(['status' => 'cancelled']);
        });

        return response()->json([
            'success' => true,
            'message' => 'বিক্রয়টি সফলভাবে বাতিল করা হয়েছে এবং পণ্যের স্টক ফেরত দেওয়া হয়েছে।',
            'data' => $sale->fresh(),
        ]);
    }
}
