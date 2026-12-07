<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $productService)
    {
    }

    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('products.view')) {
            return response()->json(['success' => false, 'message' => 'পণ্য ও স্টক দেখার অনুমতি আপনার নেই।'], 403);
        }

        $filters = $request->only('search', 'barcode', 'category_id', 'brand_id', 'stock_status', 'expiry_status', 'min_price', 'max_price', 'sort');
        $filters['low_stock'] = $request->boolean('low_stock');

        $result = $this->productService->list(
            $request->user(),
            $filters,
            (int) $request->get('per_page', 20),
            false,
            !$request->boolean('include_inactive')
        );

        return response()->json([
            'success' => true,
            'data' => $result['products'],
            'total_products' => $result['total_products'],
            'product_limit' => $result['product_limit'],
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('products.create')) {
            return response()->json(['success' => false, 'message' => 'নতুন পণ্য তৈরি করার অনুমতি আপনার নেই।'], 403);
        }

        if ($limitError = $this->productService->getProductLimitError($request->user())) {
            return response()->json([
                'success' => false,
                'message' => $limitError,
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|numeric|min:0',
            'alert_quantity' => 'nullable|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'expiry_alert_days' => 'nullable|integer|min:1|max:365',
            'unit' => 'required|string|max:50',
            'barcode' => 'nullable|string|max:50',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
        ]);

        $product = $this->productService->create(array_merge(
            $request->only('category_id', 'brand_id', 'name', 'code', 'barcode', 'cost_price', 'selling_price', 'stock_quantity', 'alert_quantity', 'expiry_date', 'expiry_alert_days', 'unit', 'description'),
            ['is_active' => $request->boolean('is_active', true)]
        ));

        return response()->json([
            'success' => true,
            'message' => 'পণ্য সফলভাবে তৈরি হয়েছে।',
            'data' => $product->load(['category', 'brand']),
        ], 201);
    }

    public function show(Request $request, Product $product)
    {
        if (!$request->user()->hasPermission('products.view')) {
            return response()->json(['success' => false, 'message' => 'পণ্য দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $product->load(['category', 'brand']),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        if (!$request->user()->hasPermission('products.edit')) {
            return response()->json(['success' => false, 'message' => 'পণ্য এডিট করার অনুমতি আপনার নেই।'], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|numeric|min:0',
            'alert_quantity' => 'nullable|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'expiry_alert_days' => 'nullable|integer|min:1|max:365',
            'unit' => 'required|string|max:50',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
        ]);

        $product = $this->productService->update($product, array_merge(
            $request->only('category_id', 'brand_id', 'name', 'code', 'barcode', 'cost_price', 'selling_price', 'stock_quantity', 'alert_quantity', 'expiry_date', 'expiry_alert_days', 'unit', 'description'),
            ['is_active' => $request->has('is_active') ? $request->boolean('is_active') : $product->is_active]
        ));

        return response()->json([
            'success' => true,
            'message' => 'পণ্য সফলভাবে আপডেট করা হয়েছে।',
            'data' => $product->load(['category', 'brand']),
        ]);
    }

    public function destroy(Request $request, Product $product)
    {
        if (!$request->user()->hasPermission('products.delete')) {
            return response()->json(['success' => false, 'message' => 'পণ্য মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        $this->productService->delete($product);

        return response()->json([
            'success' => true,
            'message' => 'পণ্যটি মুছে ফেলা হয়েছে।',
        ]);
    }

    public function barcode(Request $request, Product $product)
    {
        if (!$request->user()->hasPermission('products.view')) {
            return response()->json(['success' => false, 'message' => 'বারকোড দেখার অনুমতি আপনার নেই।'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->productService->barcodeData($product, $request->user()),
        ]);
    }
}
