<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(private readonly FifoStockService $fifoStock)
    {
    }

    public function list(array $filters = [], int $perPage = 15, bool $withQueryString = false): array
    {
        $query = Sale::with(['customer', 'user', 'items.product']);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('invoice_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['date'])) {
            $query->where('date', $filters['date']);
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

        if (!empty($filters['payment_type'])) {
            $query->where('payment_type', $filters['payment_type']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['min_amount']) && $filters['min_amount'] !== '') {
            $query->where('grand_total', '>=', (float) $filters['min_amount']);
        }

        if (isset($filters['max_amount']) && $filters['max_amount'] !== '') {
            $query->where('grand_total', '<=', (float) $filters['max_amount']);
        }

        $totalSalesAmount = (float) (clone $query)->sum('grand_total');
        $sales = $query->latest()->paginate($perPage);
        if ($withQueryString) {
            $sales->withQueryString();
        }

        return [
            'sales' => $sales,
            'total_sales_amount' => $totalSalesAmount,
        ];
    }

    public function cancel(Sale $sale): Sale
    {
        if ($sale->status === 'cancelled') {
            throw new \RuntimeException('এই বিক্রয়টি ইতোমধ্যে বাতিল করা হয়েছে।');
        }

        return DB::transaction(function () use ($sale) {
            foreach ($sale->items as $item) {
                if ($item->product) {
                    $this->fifoStock->stockIn(
                        $item->product,
                        (float) $item->quantity,
                        (float) $item->unit_cost,
                        'RET-' . $sale->invoice_no
                    );
                }
            }

            if ($sale->due_amount > 0 && $sale->customer) {
                $sale->customer->decrement('total_due', min($sale->due_amount, $sale->customer->total_due));
            }

            $sale->update(['status' => 'cancelled']);

            return $sale->fresh();
        });
    }
}
