<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Services\FifoStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('suppliers.view')) {
            return response()->json(['success' => false, 'message' => 'ক্রয় চালান ও মহাজন হিসাব দেখার অনুমতি আপনার নেই।'], 403);
        }

        $query = Purchase::with(['supplier', 'items.product']);

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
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

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('purchase_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")->orWhere('company_name', 'like', "%{$search}%");
                    });
            });
        }

        $totalPurchaseAmount = (float) (clone $query)->sum('total_amount');
        $purchases = $query->latest()->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $purchases,
            'total_purchase_amount' => $totalPurchaseAmount,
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

        $purchase = DB::transaction(function () use ($request) {
            $fifoStock = app(FifoStockService::class);
            $totalAmount = 0;
            $itemsToInsert = [];

            foreach ($request->items as $item) {
                $qty = (float) $item['quantity'];
                $cost = (float) $item['unit_cost'];
                $subtotal = $qty * $cost;
                $totalAmount += $subtotal;

                $itemsToInsert[] = [
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'subtotal' => $subtotal,
                ];
            }

            $paid = (float) $request->paid_amount;
            $due = max(0, $totalAmount - $paid);

            $purchase = Purchase::create([
                'supplier_id' => $request->supplier_id,
                'user_id' => auth()->id(),
                'purchase_no' => 'PUR-' . date('ymd') . '-' . rand(1000, 9999),
                'date' => $request->date,
                'total_amount' => $totalAmount,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_method' => $request->payment_method ?? 'cash',
                'notes' => $request->notes,
            ]);

            foreach ($itemsToInsert as $ins) {
                $ins['purchase_id'] = $purchase->id;
                PurchaseItem::create($ins);

                $product = Product::find($ins['product_id']);
                if ($product) {
                    $fifoStock->stockIn($product, $ins['quantity'], $ins['unit_cost'], $purchase->purchase_no);
                }
            }

            if ($due > 0) {
                Supplier::find($request->supplier_id)?->increment('total_payable', $due);
            }

            return $purchase;
        });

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
