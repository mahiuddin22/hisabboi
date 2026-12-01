<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\PosController as WebPosController;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\FifoStockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends WebPosController
{
    public function index()
    {
        if (!auth()->user()->hasPermission('pos.create')) {
            return response()->json(['success' => false, 'message' => 'পিওএস বিক্রয় কাউন্টারে প্রবেশের অনুমতি আপনার নেই।'], 403);
        }

        $categories = Category::all();
        $customers = Customer::orderBy('name')->get();
        $products = Product::where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->latest()
            ->take(30)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'categories' => $categories,
                'customers' => $customers,
                'products' => $products,
            ],
        ]);
    }

    public function search(Request $request)
    {
        if (!auth()->user()->hasPermission('pos.create')) {
            return response()->json(['success' => false, 'message' => 'অনুমতি নেই।'], 403);
        }

        $response = parent::search($request);
        $products = $response->getData(true);

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    public function checkout(Request $request)
    {
        if (!auth()->user()->hasPermission('pos.create')) {
            return response()->json(['success' => false, 'message' => 'বিক্রয় করার অনুমতি আপনার নেই।'], 403);
        }

        // প্যাকেজের মাসিক ইনভয়েস লিমিট চেক
        $business = $request->user()->business;
        $activeSub = $business ? $business->activeSubscription : null;
        if ($activeSub && $activeSub->plan && $activeSub->plan->invoice_limit_monthly > 0) {
            $monthInvoices = Sale::where('date', '>=', now()->startOfMonth()->format('Y-m-d'))->count();
            if ($monthInvoices >= $activeSub->plan->invoice_limit_monthly) {
                return response()->json([
                    'success' => false,
                    'message' => "আপনার প্যাকেজের চলতি মাসের ইনভয়েস লিমিট ({$activeSub->plan->invoice_limit_monthly}টি) পূর্ণ হয়ে গেছে। আরও বিক্রি করতে প্যাকেজ আপগ্রেড করুন।",
                ], 422);
            }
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
            return DB::transaction(function () use ($request) {
                $fifoStock = app(FifoStockService::class);
                $itemsData = $request->items;
                $subtotal = 0;
                $saleItems = [];

                foreach ($itemsData as $item) {
                    $product = Product::lockForUpdate()->find($item['id']);

                    if (!$product) {
                        throw new \RuntimeException('পণ্য পাওয়া যায়নি!');
                    }

                    $qty = (float) $item['quantity'];
                    $allocations = $fifoStock->deductFifo($product, $qty);

                    $price = (float) $product->selling_price;
                    $subtotal += $qty * $price;

                    foreach ($allocations as $alloc) {
                        $saleItems[] = [
                            'product_id' => $product->id,
                            'quantity' => $alloc['quantity'],
                            'unit_cost' => $alloc['purchase_price'],
                            'unit_price' => $price,
                            'subtotal' => $alloc['quantity'] * $price,
                        ];
                    }
                }

            $discount = (float) ($request->discount ?? 0);
            $grandTotal = max(0, $subtotal - $discount);
            $paidAmount = (float) $request->paid_amount;
            $dueAmount = max(0, $grandTotal - $paidAmount);

            $customerId = $request->customer_id;
            if (empty($customerId)) {
                $defaultCustomer = Customer::firstOrCreate(
                    ['business_id' => auth()->user()->business_id, 'name' => 'সাধারণ ক্রেতা (Walk-in)'],
                    ['phone' => 'N/A', 'total_due' => 0]
                );
                $customerId = $defaultCustomer->id;
            }

            if ($dueAmount > 0 && $customerId) {
                Customer::find($customerId)?->increment('total_due', $dueAmount);
            }

            $invoiceNo = 'INV-' . date('ymd') . '-' . rand(1000, 9999);

            $sale = Sale::create([
                'user_id' => auth()->id(),
                'customer_id' => $customerId,
                'invoice_no' => $invoiceNo,
                'date' => now()->format('Y-m-d'),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => 0,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_type' => $request->payment_type,
                'note' => $request->note,
                'status' => 'completed',
            ]);

            foreach ($saleItems as $sItem) {
                $sItem['sale_id'] = $sale->id;
                SaleItem::create($sItem);
            }

            return response()->json([
                'success' => true,
                'message' => 'বিক্রি সফল হয়েছে!',
                'sale' => $sale->load('items.product', 'customer'),
            ]);
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
