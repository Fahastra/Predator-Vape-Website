<?php

namespace App\Services;

use App\DTOs\FefoAllocationResult;
use App\DTOs\FefoBatchSlice;
use App\Enums\BatchStatus;
use App\Enums\MovementType;
use App\Exceptions\InsufficientSellableStockException;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\SaleItemBatch;
use App\Models\StockMovement;
use App\Repositories\BatchRepository;
use Illuminate\Support\Carbon;

class InventoryFefoService
{
    public function __construct(
        private readonly BatchRepository $batchRepository,
    ) {}

    /**
     * Simulasi read-only alokasi FEFO/FIFO untuk panduan pengambilan barang fisik di layar kasir.
     */
    public function previewAllocation(Product $product, int $requestedQty): FefoAllocationResult
    {
        $batches = $this->batchRepository->getSellableBatchesForProduct($product, lockForUpdate: false);
        $availableStock = (int) $batches->sum('qty_remaining');
        $remaining = max(0, $requestedQty);
        $slices = [];
        $totalCogs = 0.0;
        $allocated = 0;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min((int) $batch->qty_remaining, $remaining);
            $qtyBefore = (int) $batch->qty_remaining;
            $qtyAfter = $qtyBefore - $take;
            $unitCost = (float) $batch->unit_cost;
            $cogsSubtotal = round($take * $unitCost, 2);

            $slices[] = new FefoBatchSlice(
                batchId: $batch->id,
                batchCode: $batch->batch_code,
                expiredDate: $batch->expired_date?->toDateString(),
                expiredDateFormatted: $batch->expired_date?->format('d M Y'),
                qtyDeducted: $take,
                unitCost: $unitCost,
                cogsSubtotal: $cogsSubtotal,
                qtyBefore: $qtyBefore,
                qtyAfter: $qtyAfter,
            );

            $allocated += $take;
            $remaining -= $take;
            $totalCogs = round($totalCogs + $cogsSubtotal, 2);
        }

        return new FefoAllocationResult(
            productId: $product->id,
            productName: $product->name,
            hasExpiry: (bool) $product->has_expiry,
            requestedQty: $requestedQty,
            allocatedQty: $allocated,
            availableStock: $availableStock,
            sufficient: $requestedQty > 0 && $availableStock >= $requestedQty,
            totalCogs: $totalCogs,
            slices: $slices,
        );
    }

    /**
     * Eksekusi pemotongan stok FEFO/FIFO secara atomik dengan pessimistic row locking (SELECT ... FOR UPDATE).
     * Wajib dipanggil di dalam DB::transaction().
     */
    public function deductStock(Product $product, int $requestedQty): FefoAllocationResult
    {
        $batches = $this->batchRepository->getSellableBatchesForProduct($product, lockForUpdate: true);
        $availableStock = (int) $batches->sum('qty_remaining');

        if ($availableStock < $requestedQty) {
            throw new InsufficientSellableStockException(
                productName: $product->name,
                requestedQty: $requestedQty,
                availableQty: $availableStock,
            );
        }

        $remaining = $requestedQty;
        $slices = [];
        $totalCogs = 0.0;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $qtyBefore = (int) $batch->qty_remaining;
            $take = min($qtyBefore, $remaining);
            $qtyAfter = $qtyBefore - $take;
            $unitCost = (float) $batch->unit_cost;
            $cogsSubtotal = round($take * $unitCost, 2);

            $batch->update([
                'qty_remaining' => $qtyAfter,
                'status' => $qtyAfter === 0 ? BatchStatus::Depleted : BatchStatus::Active,
            ]);

            $slices[] = new FefoBatchSlice(
                batchId: $batch->id,
                batchCode: $batch->batch_code,
                expiredDate: $batch->expired_date?->toDateString(),
                expiredDateFormatted: $batch->expired_date?->format('d M Y'),
                qtyDeducted: $take,
                unitCost: $unitCost,
                cogsSubtotal: $cogsSubtotal,
                qtyBefore: $qtyBefore,
                qtyAfter: $qtyAfter,
            );

            $remaining -= $take;
            $totalCogs = round($totalCogs + $cogsSubtotal, 2);
        }

        return new FefoAllocationResult(
            productId: $product->id,
            productName: $product->name,
            hasExpiry: (bool) $product->has_expiry,
            requestedQty: $requestedQty,
            allocatedQty: $requestedQty,
            availableStock: $availableStock,
            sufficient: true,
            totalCogs: $totalCogs,
            slices: $slices,
        );
    }

    /**
     * Mengembalikan stok hasil void penjualan tepat ke masing-masing batch asal.
     * Edge Case #7: Jika batch asal sudah melewati expired_date saat void, status ditetapkan menjadi expired.
     */
    public function restoreFromSale(Sale $sale, int $userId, string $reason): void
    {
        $saleItemIds = $sale->items()->pluck('id');
        if ($saleItemIds->isEmpty()) {
            return;
        }

        $allocations = SaleItemBatch::query()
            ->whereIn('sale_item_id', $saleItemIds)
            ->orderBy('product_batch_id')
            ->get();

        $batchIds = $allocations->pluck('product_batch_id')->unique()->sort()->values();

        $lockedBatches = ProductBatch::query()
            ->whereIn('id', $batchIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $todayWib = Carbon::today('Asia/Jakarta');
        $nowWib = Carbon::now('Asia/Jakarta');

        foreach ($allocations as $allocation) {
            /** @var ProductBatch $batch */
            $batch = $lockedBatches->get($allocation->product_batch_id);
            $qtyBefore = (int) $batch->qty_remaining;
            $qtyAfter = $qtyBefore + (int) $allocation->qty_deducted;

            $isExpiredNow = $batch->expired_date !== null
                && $batch->expired_date->lessThanOrEqualTo($todayWib);

            $newStatus = $isExpiredNow
                ? BatchStatus::Expired
                : BatchStatus::Active;

            $batch->update([
                'qty_remaining' => $qtyAfter,
                'status' => $newStatus,
            ]);

            StockMovement::create([
                'product_id' => $batch->product_id,
                'product_batch_id' => $batch->id,
                'type' => MovementType::SaleVoidIn,
                'qty_change' => (int) $allocation->qty_deducted,
                'qty_before' => $qtyBefore,
                'qty_after' => $qtyAfter,
                'unit_cost' => $batch->unit_cost,
                'reference_type' => Sale::class,
                'reference_id' => $sale->id,
                'user_id' => $userId,
                'notes' => "Pengembalian void penjualan {$sale->invoice_number}: {$reason}",
                'created_at' => $nowWib,
            ]);
        }
    }
}
