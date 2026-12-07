<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(private readonly FifoStockService $fifoStock)
    {
    }

    public function list(array $filters = [], int $perPage = 15, bool $withQueryString = false): array
    {
        $query = Purchase::with(['supplier', 'items.product']);

        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (!empty($filters['from_date'])) {
            $query->whereDate('date', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->whereDate('date', '<=', $filters['to_date']);
        }

        if (!empty($filters['payment_status'])) {
            if ($filters['payment_status'] === 'paid') {
                $query->where('due_amount', '<=', 0);
            } elseif ($filters['payment_status'] === 'due') {
                $query->where('due_amount', '>', 0);
            }
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('purchase_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('company_name', 'like', "%{$search}%");
                    });
            });
        }

        $totalPurchaseAmount = (float) (clone $query)->sum('total_amount');
        $purchases = $query->latest()->paginate($perPage);
        if ($withQueryString) {
            $purchases->withQueryString();
        }

        return [
            'purchases' => $purchases,
            'total_purchase_amount' => $totalPurchaseAmount,
        ];
    }

    public function create(User $user, array $data): Purchase
    {
        return DB::transaction(function () use ($user, $data) {
            $totalAmount = 0;
            $itemsToInsert = [];

            foreach ($data['items'] as $item) {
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

            $paid = (float) $data['paid_amount'];
            $due = max(0, $totalAmount - $paid);

            $purchase = Purchase::create([
                'supplier_id' => $data['supplier_id'],
                'user_id' => $user->id,
                'purchase_no' => 'PUR-' . date('ymd') . '-' . rand(1000, 9999),
                'date' => $data['date'],
                'total_amount' => $totalAmount,
                'paid_amount' => $paid,
                'due_amount' => $due,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($itemsToInsert as $ins) {
                $ins['purchase_id'] = $purchase->id;
                PurchaseItem::create($ins);

                $product = Product::find($ins['product_id']);
                if ($product) {
                    $this->fifoStock->stockIn($product, $ins['quantity'], $ins['unit_cost'], $purchase->purchase_no);
                }
            }

            if ($due > 0) {
                Supplier::find($data['supplier_id'])?->increment('total_payable', $due);
            }

            return $purchase;
        });
    }
}
