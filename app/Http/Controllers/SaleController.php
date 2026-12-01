<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\FifoStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('sales.view')) {
            abort(403, 'বিক্রয় চালান তালিকা দেখার অনুমতি আপনার নেই।');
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

        $totalSalesAmount = (clone $query)->sum('grand_total');
        $sales = $query->latest()->paginate(15)->withQueryString();
        $cashiers = \App\Models\User::where('business_id', auth()->user()->business_id)->get();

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

        if ($sale->status === 'cancelled') {
            return back()->with('error', 'এই বিক্রয়টি ইতোমধ্যে বাতিল করা হয়েছে।');
        }

        DB::transaction(function () use ($sale) {
            $fifoStock = app(FifoStockService::class);

            // ১. স্টক ফেরত দেওয়া
            foreach ($sale->items as $item) {
                if ($item->product) {
                    $fifoStock->stockIn($item->product, (float) $item->quantity, (float) $item->unit_cost, 'RET-' . $sale->invoice_no);
                }
            }

            // ২. কাস্টমারের বাকি কমিয়ে দেওয়া
            if ($sale->due_amount > 0 && $sale->customer) {
                $sale->customer->decrement('total_due', min($sale->due_amount, $sale->customer->total_due));
            }

            $sale->update(['status' => 'cancelled']);
        });

        return back()->with('success', 'বিক্রয়টি সফলভাবে বাতিল করা হয়েছে এবং পণ্যের স্টক ফেরত দেওয়া হয়েছে।');
    }
}
