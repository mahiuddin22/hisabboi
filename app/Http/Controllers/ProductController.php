<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\FifoStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('products.view')) {
            abort(403, 'পণ্য ও স্টক দেখার অনুমতি আপনার নেই।');
        }

        $query = Product::with(['category', 'brand']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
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
        } elseif ($request->filled('low_stock')) {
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

        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::all();
        $brands = Brand::all();

        $business = auth()->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        $productLimit = $activeSub && $activeSub->plan ? $activeSub->plan->product_limit : -1;
        $totalProducts = Product::count();

        return view('products.index', compact('products', 'categories', 'brands', 'totalProducts', 'productLimit'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('products.create')) {
            abort(403, 'নতুন পণ্য তৈরি করার অনুমতি আপনার নেই।');
        }

        // প্ল্যানের প্রোডাক্ট লিমিট চেক
        $business = auth()->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        if ($activeSub && $activeSub->plan && $activeSub->plan->product_limit > 0) {
            $currentCount = Product::count();
            if ($currentCount >= $activeSub->plan->product_limit) {
                return redirect()->route('products.index')->with('error', "আপনার প্যাকেজের প্রোডাক্ট লিমিট ({$activeSub->plan->product_limit}টি) পূর্ণ হয়ে গেছে। নতুন প্রোডাক্ট যোগ করতে সাবস্ক্রিপশন আপগ্রেড করুন।");
            }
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

        // প্ল্যানের প্রোডাক্ট লিমিট ডাবল চেক
        $business = auth()->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        if ($activeSub && $activeSub->plan && $activeSub->plan->product_limit > 0) {
            $currentCount = Product::count();
            if ($currentCount >= $activeSub->plan->product_limit) {
                return redirect()->route('products.index')->with('error', "আপনার প্যাকেজের প্রোডাক্ট লিমিট ({$activeSub->plan->product_limit}টি) পূর্ণ হয়ে গেছে। নতুন প্রোডাক্ট যোগ করতে সাবস্ক্রিপশন আপগ্রেড করুন।");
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
        ], [
            'name.required' => 'পণ্যের নাম দেওয়া আবশ্যক।',
            'cost_price.required' => 'ক্রয়মূল্য দিন।',
            'selling_price.required' => 'বিক্রয়মূল্য দিন।',
            'stock_quantity.required' => 'স্টক পরিমাণ দিন।',
        ]);

        $barcode = $request->barcode;
        if (empty($barcode)) {
            $barcode = 'PRD' . rand(10000000, 99999999);
        }

        DB::transaction(function () use ($request, $barcode) {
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
                'is_active' => true,
            ]);

            if ($initialQty > 0) {
                app(FifoStockService::class)->stockIn(
                    $product,
                    $initialQty,
                    (float) $request->cost_price,
                    'INIT-' . $product->id
                );
            }
        });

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
            'unit' => 'required|string|max:50',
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
                'alert_quantity' => $request->alert_quantity ?? 5,
                'unit' => $request->unit,
                'description' => $request->description,
                'is_active' => $request->boolean('is_active', true),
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

        return redirect()->route('products.index')->with('success', 'পণ্য সফলভাবে আপডেট করা হয়েছে।');
    }

    public function destroy(Product $product)
    {
        if (!auth()->user()->hasPermission('products.delete')) {
            abort(403, 'পণ্য মুছে ফেলার অনুমতি আপনার নেই।');
        }

        $product->delete();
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
