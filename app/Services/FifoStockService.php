<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockBatch;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FifoStockService
{
    public function stockIn(Product $product, float $quantity, float $purchasePrice, ?string $batchNo = null): StockBatch
    {
        return DB::transaction(function () use ($product, $quantity, $purchasePrice, $batchNo) {
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);

            if ($lockedProduct->stockBatches()->doesntExist() && (float) $lockedProduct->stock_quantity > 0) {
                StockBatch::create([
                    'product_id' => $lockedProduct->id,
                    'batch_no' => 'OPENING-' . $lockedProduct->id,
                    'purchase_price' => (float) $lockedProduct->cost_price,
                    'initial_qty' => (float) $lockedProduct->stock_quantity,
                    'remaining_qty' => (float) $lockedProduct->stock_quantity,
                ]);
            }

            $batch = StockBatch::create([
                'product_id' => $lockedProduct->id,
                'batch_no' => $batchNo ?: ('BAT-' . date('ymd') . '-' . rand(1000, 9999)),
                'purchase_price' => $purchasePrice,
                'initial_qty' => $quantity,
                'remaining_qty' => $quantity,
            ]);

            $this->syncProductStock($lockedProduct);

            return $batch;
        });
    }

    /**
     * Deduct sold quantity from oldest stock batches (FIFO) and return per-batch allocations.
     *
     * @return array<int, array{batch_id: int|null, quantity: float, purchase_price: float}>
     */
    public function deductFifo(Product $product, float $soldQty): array
    {
        return DB::transaction(function () use ($product, $soldQty) {
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);

            $batches = StockBatch::where('product_id', $lockedProduct->id)
                ->where('remaining_qty', '>', 0)
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            $totalBatchQty = (float) $batches->sum('remaining_qty');

            if ($batches->isEmpty() && (float) $lockedProduct->stock_quantity >= $soldQty) {
                $lockedProduct->decrement('stock_quantity', $soldQty);

                return [[
                    'batch_id' => null,
                    'quantity' => $soldQty,
                    'purchase_price' => (float) $lockedProduct->cost_price,
                ]];
            }

            if ($totalBatchQty < $soldQty) {
                throw new RuntimeException(
                    "দুঃখিত! '{$lockedProduct->name}'-এর পর্যাপ্ত স্টক নেই (বর্তমান স্টক: {$lockedProduct->stock_quantity} {$lockedProduct->unit})।"
                );
            }

            $remainingToDeduct = $soldQty;
            $allocations = [];

            foreach ($batches as $batch) {
                if ($remainingToDeduct <= 0) {
                    break;
                }

                $available = (float) $batch->remaining_qty;
                $take = min($remainingToDeduct, $available);

                $batch->remaining_qty = round($available - $take, 2);
                $batch->save();

                $allocations[] = [
                    'batch_id' => $batch->id,
                    'quantity' => $take,
                    'purchase_price' => (float) $batch->purchase_price,
                ];

                $remainingToDeduct = round($remainingToDeduct - $take, 2);
            }

            $this->syncProductStock($lockedProduct);

            return $allocations;
        });
    }

    public function syncProductStock(Product $product): float
    {
        $totalRemaining = (float) StockBatch::where('product_id', $product->id)->sum('remaining_qty');
        $product->update(['stock_quantity' => $totalRemaining]);

        return $totalRemaining;
    }
}
