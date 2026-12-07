<?php

namespace App\Http\Controllers;

use App\Services\PosService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function __construct(private readonly PosService $posService)
    {
    }

    public function index()
    {
        if (!auth()->user()->hasPermission('pos.create')) {
            abort(403, 'পিওএস বিক্রয় কাউন্টারে প্রবেশের অনুমতি আপনার নেই।');
        }

        $data = $this->posService->getInitialData();

        return view('pos.index', [
            'categories' => $data['categories'],
            'customers' => $data['customers'],
            'products' => $data['products'],
        ]);
    }

    public function search(Request $request)
    {
        if (!auth()->user()->hasPermission('pos.create')) {
            return response()->json(['error' => 'অনুমতি নেই'], 403);
        }

        $products = $this->posService->searchProducts(
            (string) $request->get('term', ''),
            $request->get('category_id')
        );

        return response()->json($products);
    }

    public function checkout(Request $request)
    {
        if (!auth()->user()->hasPermission('pos.create')) {
            return response()->json(['success' => false, 'message' => 'বিক্রয় সম্পন্ন করার অনুমতি আপনার নেই।'], 403);
        }

        if ($limitError = $this->posService->getInvoiceLimitError(auth()->user())) {
            return response()->json([
                'success' => false,
                'message' => $limitError,
            ], 422);
        }

        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'paid_amount' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_type' => 'required|string',
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        try {
            $sale = $this->posService->checkout(
                auth()->user(),
                $request->only('items', 'paid_amount', 'discount', 'payment_type', 'customer_id', 'note')
            );

            return response()->json([
                'success' => true,
                'message' => 'বিক্রি সফলভাবে সম্পন্ন হয়েছে!',
                'sale_id' => $sale->id,
                'invoice_no' => $sale->invoice_no,
                'receipt_url' => route('sales.receipt', $sale->id),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
