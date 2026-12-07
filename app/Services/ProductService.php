<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProductService
{
    public function __construct(private readonly FifoStockService $fifoStock)
    {
    }

    public function list(
        User $user,
        array $filters = [],
        int $perPage = 15,
        bool $withQueryString = false,
        bool $onlyActive = false
    ): array {
        $query = Product::with(['category', 'brand']);

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['barcode'])) {
            $query->where('barcode', $filters['barcode']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['brand_id'])) {
            $query->where('brand_id', $filters['brand_id']);
        }

        if (!empty($filters['stock_status'])) {
            if ($filters['stock_status'] === 'low_stock') {
                $query->whereColumn('stock_quantity', '<=', 'alert_quantity');
            } elseif ($filters['stock_status'] === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            } elseif ($filters['stock_status'] === 'in_stock') {
                $query->where('stock_quantity', '>', 0);
            }
        } elseif (!empty($filters['low_stock'])) {
            $query->whereColumn('stock_quantity', '<=', 'alert_quantity');
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $query->where('selling_price', '>=', (float) $filters['min_price']);
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $query->where('selling_price', '<=', (float) $filters['max_price']);
        }

        if (!empty($filters['expiry_status'])) {
            if ($filters['expiry_status'] === 'expired') {
                $query->expired();
            } elseif ($filters['expiry_status'] === 'expiring_soon') {
                $query->expiringSoon();
            } elseif ($filters['expiry_status'] === 'expiring_or_expired') {
                $query->expiringOrExpired();
            } elseif ($filters['expiry_status'] === 'has_expiry') {
                $query->whereNotNull('expiry_date');
            }
        }

        $sort = $filters['sort'] ?? 'latest';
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
        } elseif ($sort === 'expiry_asc') {
            $query->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, expiry_date ASC');
        } elseif ($sort === 'expiry_desc') {
            $query->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, expiry_date DESC');
        } else {
            $query->latest();
        }

        $products = $query->paginate($perPage);
        if ($withQueryString) {
            $products->withQueryString();
        }

        $business = $user->business;
        $activeSub = $business ? $business->activeSubscription : null;
        $productLimit = $activeSub && $activeSub->plan ? $activeSub->plan->product_limit : -1;

        return [
            'products' => $products,
            'total_products' => Product::count(),
            'product_limit' => $productLimit,
        ];
    }

    public function getProductLimitError(User $user): ?string
    {
        $business = $user->business;
        $activeSub = $business ? $business->activeSubscription : null;

        if ($activeSub && $activeSub->plan && $activeSub->plan->product_limit > 0) {
            if (Product::count() >= $activeSub->plan->product_limit) {
                return "আপনার প্যাকেজের প্রোডাক্ট লিমিট ({$activeSub->plan->product_limit}টি) পূর্ণ হয়ে গেছে। নতুন প্রোডাক্ট যোগ করতে সাবস্ক্রিপশন আপগ্রেড করুন।";
            }
        }

        return null;
    }

    public function create(array $data): Product
    {
        $barcode = !empty($data['barcode']) ? $data['barcode'] : ('PRD' . rand(10000000, 99999999));

        return DB::transaction(function () use ($data, $barcode) {
            $initialQty = (float) $data['stock_quantity'];

            $product = Product::create([
                'category_id' => $data['category_id'] ?? null,
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'code' => $data['code'] ?? $barcode,
                'barcode' => $barcode,
                'cost_price' => $data['cost_price'],
                'selling_price' => $data['selling_price'],
                'stock_quantity' => 0,
                'alert_quantity' => $data['alert_quantity'] ?? 5,
                'expiry_date' => !empty($data['expiry_date']) ? $data['expiry_date'] : null,
                'expiry_alert_days' => !empty($data['expiry_alert_days']) ? (int) $data['expiry_alert_days'] : 30,
                'unit' => $data['unit'],
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            if ($initialQty > 0) {
                $this->fifoStock->stockIn(
                    $product,
                    $initialQty,
                    (float) $data['cost_price'],
                    'INIT-' . $product->id
                );
            }

            return $product->fresh();
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $oldQty = (float) $product->stock_quantity;
            $newQty = (float) $data['stock_quantity'];

            $product->update([
                'category_id' => $data['category_id'] ?? null,
                'brand_id' => $data['brand_id'] ?? null,
                'name' => $data['name'],
                'code' => $data['code'] ?? $product->code,
                'barcode' => $data['barcode'] ?? $product->barcode,
                'cost_price' => $data['cost_price'],
                'selling_price' => $data['selling_price'],
                'alert_quantity' => $data['alert_quantity'] ?? $product->alert_quantity,
                'expiry_date' => array_key_exists('expiry_date', $data) ? (!empty($data['expiry_date']) ? $data['expiry_date'] : null) : $product->expiry_date,
                'expiry_alert_days' => !empty($data['expiry_alert_days']) ? (int) $data['expiry_alert_days'] : ($product->expiry_alert_days ?? 30),
                'unit' => $data['unit'],
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'] ?? $product->is_active,
            ]);

            $diff = round($newQty - $oldQty, 2);
            if ($diff > 0) {
                $this->fifoStock->stockIn(
                    $product,
                    $diff,
                    (float) $data['cost_price'],
                    'ADJ-' . $product->id
                );
            } elseif ($diff < 0) {
                $this->fifoStock->deductFifo($product, abs($diff));
            }

            return $product->fresh();
        });
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function barcodeData(Product $product, User $user): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'code' => $product->code,
            'barcode' => $product->barcode,
            'selling_price' => $product->selling_price,
            'unit' => $product->unit,
            'business_name' => $user->business?->name,
            'currency' => $user->business?->currency ?? '৳',
        ];
    }
}
