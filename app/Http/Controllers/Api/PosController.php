<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PosService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function __construct(private readonly PosService $posService)
    {
    }

    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('pos.create')) {
            return response()->json(['success' => false, 'message' => 'পিওএস বিক্রয় কাউন্টারে প্রবেশের অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->posService->getInitialData(),
        ]);
    }

    public function search(Request $request)
    {
        if (!$request->user()->hasPermission('pos.create')) {
            return response()->json(['success' => false, 'message' => 'অনুমতি নেই।'], 403);
        }

        $products = $this->posService->searchProducts(
            (string) $request->get('term', ''),
            $request->get('category_id')
        );

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function checkout(Request $request)
    {
        if (!$request->user()->hasPermission('pos.create')) {
            return response()->json(['success' => false, 'message' => 'বিক্রয় করার অনুমতি আপনার নেই।'], 403);
        }

        if ($limitError = $this->posService->getInvoiceLimitError($request->user())) {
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
                $request->user(),
                $request->only('items', 'paid_amount', 'discount', 'payment_type', 'customer_id', 'note')
            );

            return response()->json([
                'success' => true,
                'message' => 'বিক্রি সফল হয়েছে!',
                'sale' => $sale->load('items.product', 'customer'),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
