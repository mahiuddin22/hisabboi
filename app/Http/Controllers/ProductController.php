<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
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
        if (!auth()->user()->hasPermission('products.view')) {
            abort(403, 'পণ্য ও স্টক দেখার অনুমতি আপনার নেই।');
        }

        $result = $this->productService->list(
            auth()->user(),
            $request->only('search', 'barcode', 'category_id', 'brand_id', 'stock_status', 'low_stock', 'expiry_status', 'min_price', 'max_price', 'sort'),
            15,
            true
        );

        $products = $result['products'];
        $totalProducts = $result['total_products'];
        $productLimit = $result['product_limit'];
        $categories = Category::all();
        $brands = Brand::all();

        return view('products.index', compact('products', 'categories', 'brands', 'totalProducts', 'productLimit'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('products.create')) {
            abort(403, 'নতুন পণ্য তৈরি করার অনুমতি আপনার নেই।');
        }

        if ($limitError = $this->productService->getProductLimitError(auth()->user())) {
            return redirect()->route('products.index')->with('error', $limitError);
        }

        $categories = Category::all();
        $brands = Brand::all();
        return view('products.create', compact('categories', 'brands'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('products.create')) {
            abort(403, 'নতুন পণ্য তৈরি করার অনুমতি আপনার নেই।');
        }

        if ($limitError = $this->productService->getProductLimitError(auth()->user())) {
            return redirect()->route('products.index')->with('error', $limitError);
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
        ], [
            'name.required' => 'পণ্যের নাম দেওয়া আবশ্যক।',
            'cost_price.required' => 'ক্রয়মূল্য দিন।',
            'selling_price.required' => 'বিক্রয়মূল্য দিন।',
            'stock_quantity.required' => 'স্টক পরিমাণ দিন।',
        ]);

        $this->productService->create(array_merge(
            $request->only('category_id', 'brand_id', 'name', 'code', 'barcode', 'cost_price', 'selling_price', 'stock_quantity', 'alert_quantity', 'expiry_date', 'expiry_alert_days', 'unit', 'description'),
            ['is_active' => true]
        ));

        return redirect()->route('products.index')->with('success', 'পণ্য সফলভাবে যুক্ত হয়েছে।');
    }

    public function edit(Product $product)
    {
        if (!auth()->user()->hasPermission('products.edit')) {
            abort(403, 'পণ্য এডিট বা সংশোধন করার অনুমতি আপনার নেই।');
        }

        $categories = Category::all();
        $brands = Brand::all();
        return view('products.edit', compact('product', 'categories', 'brands'));
    }

    public function update(Request $request, Product $product)
    {
        if (!auth()->user()->hasPermission('products.edit')) {
            abort(403, 'পণ্য এডিট বা সংশোধন করার অনুমতি আপনার নেই।');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'expiry_alert_days' => 'nullable|integer|min:1|max:365',
            'unit' => 'required|string|max:50',
        ]);

        $this->productService->update($product, array_merge(
            $request->only('category_id', 'brand_id', 'name', 'code', 'barcode', 'cost_price', 'selling_price', 'stock_quantity', 'alert_quantity', 'expiry_date', 'expiry_alert_days', 'unit', 'description'),
            [
                'alert_quantity' => $request->alert_quantity ?? 5,
                'is_active' => $request->boolean('is_active', true),
            ]
        ));

        return redirect()->route('products.index')->with('success', 'পণ্য সফলভাবে আপডেট করা হয়েছে।');
    }

    public function destroy(Product $product)
    {
        if (!auth()->user()->hasPermission('products.delete')) {
            abort(403, 'পণ্য মুছে ফেলার অনুমতি আপনার নেই।');
        }

        $this->productService->delete($product);
        return redirect()->route('products.index')->with('success', 'পণ্যটি মুছে ফেলা হয়েছে।');
    }

    public function barcode(Product $product)
    {
        if (!auth()->user()->hasPermission('products.view')) {
            abort(403, 'বারকোড দেখার অনুমতি আপনার নেই।');
        }

        return view('products.barcode', compact('product'));
    }
}
