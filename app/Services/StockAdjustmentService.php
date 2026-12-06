<?php

namespace App\Services;

use App\DTOs\ExpiredWriteOffData;
use App\DTOs\InitialStockData;
use App\DTOs\StockAdjustmentData;
use App\Enums\AdjustmentReason;
use App\Enums\BatchStatus;
use App\Enums\ExpiryAlertTier;
use App\Enums\MovementType;
use App\Exceptions\DomainRuleException;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockAdjustmentService
{
    public function __construct(
        private readonly CodeGeneratorService $codeGenerator,
        private readonly ExpiryAlertService $expiryAlertService,
    ) {}

    /**
     * Mencatat Saldo Awal Stok (Go-Live) langsung ke product_batches + stock_adjustments
     * tanpa membuat record transaksi purchases fiktif (Edge Case #11).
     */
    public function recordInitialStock(InitialStockData $data): StockAdjustment
    {
        return DB::transaction(function () use ($data): StockAdjustment {
            /** @var Product $product */
            $product = Product::query()->findOrFail($data->productId);

            if ($data->qty <= 0) {
                throw new DomainRuleException('Jumlah saldo awal stok harus lebih dari 0.');
            }

            if ($data->unitCost < 0) {
                throw new DomainRuleException('Harga modal awal tidak boleh negatif.');
            }

            $todayWib = Carbon::today('Asia/Jakarta');
            $receivedAt = $data->receivedAt
                ? Carbon::parse($data->receivedAt, 'Asia/Jakarta')
                : Carbon::now('Asia/Jakarta');

            $expiredDate = null;
            if ($product->has_expiry) {
                if (empty($data->expiredDate)) {
                    throw new DomainRuleException("Produk {$product->name} memiliki masa kedaluwarsa sehingga tanggal expired wajib diisi.");
                }

                $parsedExpiry = Carbon::parse($data->expiredDate, 'Asia/Jakarta')->startOfDay();
                if ($parsedExpiry->lessThanOrEqualTo($todayWib)) {
                    throw new DomainRuleException('Tanggal kedaluwarsa saldo awal harus lebih besar dari hari ini.');
                }

                $expiredDate = $parsedExpiry;
            }

            $batchCode = $data->batchCode ? trim($data->batchCode) : $this->codeGenerator->nextBatchCode($receivedAt);

            if (ProductBatch::query()->where('batch_code', $batchCode)->exists()) {
                throw new DomainRuleException("Kode batch {$batchCode} sudah digunakan.");
            }

            $unitCost = round($data->unitCost, 2);

            $batch = ProductBatch::create([
                'product_id' => $product->id,
                'purchase_item_id' => null,
                'batch_code' => $batchCode,
                'expired_date' => $expiredDate?->toDateString(),
                'qty_initial' => $data->qty,
                'qty_remaining' => $data->qty,
                'unit_cost' => $unitCost,
                'received_at' => $receivedAt,
                'status' => BatchStatus::Active,
                'last_alert_tier' => ExpiryAlertTier::None,
                'last_notified_at' => null,
            ]);

            $adjustment = StockAdjustment::create([
                'adjustment_number' => $this->codeGenerator->nextAdjustmentNumber($receivedAt),
                'product_batch_id' => $batch->id,
                'reason_type' => AdjustmentReason::InitialStock,
                'qty_adjusted' => $data->qty,
                'cost_impact' => round($data->qty * $unitCost, 2),
                'user_id' => $data->userId,
                'notes' => trim($data->notes),
            ]);

            StockMovement::create([
                'product_id' => $product->id,
                'product_batch_id' => $batch->id,
                'type' => MovementType::AdjustmentIn,
                'qty_change' => $data->qty,
                'qty_before' => 0,
                'qty_after' => $data->qty,
                'unit_cost' => $unitCost,
                'reference_type' => StockAdjustment::class,
                'reference_id' => $adjustment->id,
                'user_id' => $data->userId,
                'notes' => "Saldo awal stok ({$adjustment->adjustment_number}): {$adjustment->notes}",
                'created_at' => $receivedAt,
            ]);

            if ((float) $product->buy_price <= 0 && $unitCost > 0) {
                $product->update(['buy_price' => $unitCost]);
            }

            if ($expiredDate !== null) {
                $this->expiryAlertService->evaluateBatch($batch, todayWib: $todayWib);
            }

            return $adjustment->load(['batch.product', 'user']);
        });
    }

    /**
     * Mencatat penyesuaian stok opname (surplus/defisit) atau barang rusak/bocor pada batch spesifik.
     */
    public function recordAdjustment(StockAdjustmentData $data): StockAdjustment
    {
        if (! in_array($data->reasonType, [
            AdjustmentReason::OpnameSurplus,
            AdjustmentReason::OpnameDeficit,
            AdjustmentReason::Damaged,
        ], true)) {
            throw new DomainRuleException('Jenis penyesuaian tidak didukung pada formulir ini.');
        }

        if ($data->qty <= 0) {
            throw new DomainRuleException('Jumlah penyesuaian harus lebih dari 0.');
        }

        return DB::transaction(function () use ($data): StockAdjustment {
            /** @var ProductBatch $batch */
            $batch = ProductBatch::query()
                ->with('product')
                ->whereKey($data->productBatchId)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($batch->status, [BatchStatus::Voided, BatchStatus::WrittenOff], true)) {
                throw new DomainRuleException("Batch {$batch->batch_code} berstatus {$batch->status->label()} dan tidak dapat disesuaikan.");
            }

            $nowWib = Carbon::now('Asia/Jakarta');
            $todayWib = Carbon::today('Asia/Jakarta');
            $qtyBefore = (int) $batch->qty_remaining;
            $unitCost = round((float) $batch->unit_cost, 2);

            if ($data->reasonType === AdjustmentReason::OpnameSurplus) {
                if ($batch->isExpired() || $batch->status === BatchStatus::Expired) {
                    throw new DomainRuleException("Tidak dapat menambah surplus pada batch {$batch->batch_code} yang sudah kedaluwarsa.");
                }

                $qtyChange = $data->qty;
                $qtyAfter = $qtyBefore + $qtyChange;
                $newQtyInitial = max((int) $batch->qty_initial, $qtyAfter);
                $movementType = MovementType::AdjustmentIn;
                $newStatus = BatchStatus::Active;
            } else {
                if ($data->qty > $qtyBefore) {
                    throw new DomainRuleException(
                        "Jumlah pengurangan ({$data->qty} pcs) melebihi sisa stok batch {$batch->batch_code} ({$qtyBefore} pcs).",
                    );
                }

                $qtyChange = -$data->qty;
                $qtyAfter = $qtyBefore - $data->qty;
                $newQtyInitial = (int) $batch->qty_initial;
                $movementType = MovementType::AdjustmentOut;
                $newStatus = $qtyAfter === 0
                    ? BatchStatus::Depleted
                    : ($batch->isExpired() ? BatchStatus::Expired : BatchStatus::Active);
            }

            $batch->update([
                'qty_initial' => $newQtyInitial,
                'qty_remaining' => $qtyAfter,
                'status' => $newStatus,
            ]);

            $adjustment = StockAdjustment::create([
                'adjustment_number' => $this->codeGenerator->nextAdjustmentNumber($nowWib),
                'product_batch_id' => $batch->id,
                'reason_type' => $data->reasonType,
                'qty_adjusted' => $qtyChange,
                'cost_impact' => round($qtyChange * $unitCost, 2),
                'user_id' => $data->userId,
                'notes' => trim($data->notes),
            ]);

            StockMovement::create([
                'product_id' => $batch->product_id,
                'product_batch_id' => $batch->id,
                'type' => $movementType,
                'qty_change' => $qtyChange,
                'qty_before' => $qtyBefore,
                'qty_after' => $qtyAfter,
                'unit_cost' => $unitCost,
                'reference_type' => StockAdjustment::class,
                'reference_id' => $adjustment->id,
                'user_id' => $data->userId,
                'notes' => "{$data->reasonType->label()} ({$adjustment->adjustment_number}): {$adjustment->notes}",
                'created_at' => $nowWib,
            ]);

            if ($newStatus === BatchStatus::Active && $batch->expired_date !== null) {
                $this->expiryAlertService->evaluateBatch($batch->fresh(), todayWib: $todayWib);
            }

            return $adjustment->load(['batch.product', 'user']);
        });
    }

    /**
     * Memusnahkan (Expired Write-Off) seluruh sisa stok pada batch yang sudah kedaluwarsa.
     * Mencatat kerugian biaya modal (cost_impact negatif) untuk laporan Laba & Rugi.
     */
    public function writeOffExpiredBatch(ExpiredWriteOffData $data): StockAdjustment
    {
        return DB::transaction(function () use ($data): StockAdjustment {
            /** @var ProductBatch $batch */
            $batch = ProductBatch::query()
                ->with('product')
                ->whereKey($data->productBatchId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($batch->status === BatchStatus::WrittenOff) {
                throw new DomainRuleException("Batch {$batch->batch_code} sudah pernah dimusnahkan (Write-Off).");
            }

            if ($batch->qty_remaining <= 0) {
                throw new DomainRuleException("Batch {$batch->batch_code} tidak memiliki sisa stok untuk dimusnahkan.");
            }

            $todayWib = Carbon::today('Asia/Jakarta');
            $isExpired = $batch->status === BatchStatus::Expired
                || ($batch->expired_date !== null && $batch->expired_date->lessThanOrEqualTo($todayWib));

            if (! $isExpired) {
                throw new DomainRuleException(
                    "Batch {$batch->batch_code} belum kedaluwarsa. Expired Write-Off hanya berlaku untuk batch yang sudah melewati tanggal kedaluwarsa.",
                );
            }

            $nowWib = Carbon::now('Asia/Jakarta');
            $qtyRemoved = (int) $batch->qty_remaining;
            $unitCost = round((float) $batch->unit_cost, 2);
            $costImpact = round(-$qtyRemoved * $unitCost, 2);

            $batch->update([
                'qty_remaining' => 0,
                'status' => BatchStatus::WrittenOff,
                'last_alert_tier' => ExpiryAlertTier::Expired,
            ]);

            $adjustment = StockAdjustment::create([
                'adjustment_number' => $this->codeGenerator->nextAdjustmentNumber($nowWib),
                'product_batch_id' => $batch->id,
                'reason_type' => AdjustmentReason::ExpiredWriteOff,
                'qty_adjusted' => -$qtyRemoved,
                'cost_impact' => $costImpact,
                'user_id' => $data->userId,
                'notes' => trim($data->notes),
            ]);

            StockMovement::create([
                'product_id' => $batch->product_id,
                'product_batch_id' => $batch->id,
                'type' => MovementType::ExpiredWriteOff,
                'qty_change' => -$qtyRemoved,
                'qty_before' => $qtyRemoved,
                'qty_after' => 0,
                'unit_cost' => $unitCost,
                'reference_type' => StockAdjustment::class,
                'reference_id' => $adjustment->id,
                'user_id' => $data->userId,
                'notes' => "Pemusnahan expired ({$adjustment->adjustment_number}): {$adjustment->notes}",
                'created_at' => $nowWib,
            ]);

            return $adjustment->load(['batch.product', 'user']);
        });
    }
}
