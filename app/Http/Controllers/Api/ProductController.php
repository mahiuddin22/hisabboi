<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\FifoStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->hasPermission('products.view')) {
            return response()->json(['success' => false, 'message' => 'পণ্য ও স্টক দেখার অনুমতি আপনার নেই।'], 403);
        }

        $query = Product::with(['category', 'brand']);

        if (!$request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('barcode')) {
            $query->where('barcode', $request->barcode);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'low_stock') {
                $query->whereColumn('stock_quantity', '<=', 'alert_quantity');
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            } elseif ($request->stock_status === 'in_stock') {
                $query->where('stock_quantity', '>', 0);
            }
        } elseif ($request->boolean('low_stock')) {
            $query->whereColumn('stock_quantity', '<=', 'alert_quantity');
        }

        if ($request->filled('min_price')) {
            $query->where('selling_price', '>=', (float) $request->min_price);
        }

        if ($request->filled('max_price')) {
            $query->where('selling_price', '<=', (float) $request->max_price);
        }

        $sort = $request->get('sort', 'latest');
        if ($sort === 'price_asc') {
            $query->orderBy('selling_price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('selling_price', 'desc');
        } elseif ($sort === 'stock_asc') {
            $query->orderBy('stock_quantity', 'asc');
        } elseif ($sort === 'stock_desc') {
            $query->orderBy('stock_quantity', 'desc');
        } elseif ($sort === 'name_asc') {
            $query->orderBy('name', 'asc');
        } else {
            $query->latest();
        }

        $products = $query->paginate($request->get('per_page', 20));

        $business = $request->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        $productLimit = $activeSub && $activeSub->plan ? $activeSub->plan->product_limit : -1;

        return response()->json([
            'success' => true,
            'data' => $products,
            'total_products' => Product::count(),
            'product_limit' => $productLimit,
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->user()->hasPermission('products.create')) {
            return response()->json(['success' => false, 'message' => 'নতুন পণ্য তৈরি করার অনুমতি আপনার নেই।'], 403);
        }

        $business = $request->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        if ($activeSub && $activeSub->plan && $activeSub->plan->product_limit > 0) {
            $currentCount = Product::count();
            if ($currentCount >= $activeSub->plan->product_limit) {
                return response()->json([
                    'success' => false,
                    'message' => "আপনার প্যাকেজের প্রোডাক্ট লিমিট ({$activeSub->plan->product_limit}টি) পূর্ণ হয়ে গেছে। সাবস্ক্রিপশন আপগ্রেড করুন।",
                ], 403);
            }
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'stock_quantity' => 'required|numeric|min:0',
            'alert_quantity' => 'nullable|numeric|min:0',
            'unit' => 'required|string|max:50',
            'barcode' => 'nullable|string|max:50',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
        ]);

        $barcode = $request->barcode ?: ('PRD' . rand(10000000, 99999999));

        $product = DB::transaction(function () use ($request, $barcode) {
            $initialQty = (float) $request->stock_quantity;

            $product = Product::create([
                'category_id' => $request->category_id,
                'brand_id' => $request->brand_id,
                'name' => $request->name,
                'code' => $request->code ?? $barcode,
                'barcode' => $barcode,
                'cost_price' => $request->cost_price,
                'selling_price' => $request->selling_price,
                'stock_quantity' => 0,
                'alert_quantity' => $request->alert_quantity ?? 5,
                'unit' => $request->unit,
                'description' => $request->description,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($initialQty > 0) {
                app(FifoStockService::class)->stockIn(
                    $product,
                    $initialQty,
                    (float) $request->cost_price,
                    'INIT-' . $product->id
                );
            }

            return $product->fresh();
        });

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
            'unit' => 'required|string|max:50',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
        ]);

        DB::transaction(function () use ($request, $product) {
            $oldQty = (float) $product->stock_quantity;
            $newQty = (float) $request->stock_quantity;

            $product->update([
                'category_id' => $request->category_id,
                'brand_id' => $request->brand_id,
                'name' => $request->name,
                'code' => $request->code ?? $product->code,
                'barcode' => $request->barcode ?? $product->barcode,
                'cost_price' => $request->cost_price,
                'selling_price' => $request->selling_price,
                'alert_quantity' => $request->alert_quantity ?? $product->alert_quantity,
                'unit' => $request->unit,
                'description' => $request->description,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $product->is_active,
            ]);

            $diff = round($newQty - $oldQty, 2);
            if ($diff > 0) {
                app(FifoStockService::class)->stockIn(
                    $product,
                    $diff,
                    (float) $request->cost_price,
                    'ADJ-' . $product->id
                );
            } elseif ($diff < 0) {
                app(FifoStockService::class)->deductFifo($product, abs($diff));
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'পণ্য সফলভাবে আপডেট করা হয়েছে।',
            'data' => $product->fresh()->load(['category', 'brand']),
        ]);
    }

    public function destroy(Request $request, Product $product)
    {
        if (!$request->user()->hasPermission('products.delete')) {
            return response()->json(['success' => false, 'message' => 'পণ্য মুছে ফেলার অনুমতি আপনার নেই।'], 403);
        }

        $product->delete();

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
            'data' => [
                'id' => $product->id,
                'name' => $product->name,
                'code' => $product->code,
                'barcode' => $product->barcode,
                'selling_price' => $product->selling_price,
                'unit' => $product->unit,
                'business_name' => $request->user()->business?->name,
                'currency' => $request->user()->business?->currency ?? '৳',
            ],
        ]);
    }
}
