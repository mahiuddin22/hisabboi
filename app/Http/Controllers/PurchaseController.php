<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function __construct(private readonly PurchaseService $purchaseService)
    {
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('suppliers.view')) {
            abort(403, 'ক্রয় চালান ও মহাজন হিসাব দেখার অনুমতি আপনার নেই।');
        }

        $result = $this->purchaseService->list(
            $request->only('supplier_id', 'from_date', 'to_date', 'payment_status', 'search'),
            15,
            true
        );

        $purchases = $result['purchases'];
        $totalPurchaseAmount = $result['total_purchase_amount'];
        $suppliers = Supplier::all();

        return view('purchases.index', compact('purchases', 'suppliers', 'totalPurchaseAmount'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('suppliers.create')) {
            abort(403, 'নতুন ক্রয় চালান এন্ট্রি করার অনুমতি আপনার নেই।');
        }

        $suppliers = Supplier::all();
        $products = Product::where('is_active', true)->get();
        return view('purchases.create', compact('suppliers', 'products'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('suppliers.create')) {
            abort(403, 'নতুন ক্রয় চালান এন্ট্রি করার অনুমতি আপনার নেই।');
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

        $this->purchaseService->create(
            auth()->user(),
            $request->only('supplier_id', 'date', 'items', 'paid_amount', 'payment_method', 'notes')
        );

        return redirect()->route('purchases.index')->with('success', 'ক্রয় চালান সফলভাবে সংরক্ষণ করা হয়েছে এবং পণ্যের স্টক বৃদ্ধি পেয়েছে।');
    }
}
