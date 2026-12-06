<?php

namespace App\Services;

use App\DTOs\CreatePurchaseData;
use App\Enums\BatchStatus;
use App\Enums\ExpiryAlertTier;
use App\Enums\MovementType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Exceptions\DomainRuleException;
use App\Exceptions\InvalidVoidOperationException;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        private readonly CodeGeneratorService $codeGenerator,
        private readonly ExpiryAlertService $expiryAlertService,
    ) {}

    public function create(CreatePurchaseData $data): Purchase
    {
        if (count($data->items) === 0) {
            throw new DomainRuleException('Transaksi pembelian harus memiliki minimal 1 item produk.');
        }

        return DB::transaction(function () use ($data): Purchase {
            $nowWib = Carbon::now('Asia/Jakarta');
            $todayWib = Carbon::today('Asia/Jakarta');
            $purchaseDate = Carbon::parse($data->purchaseDate, 'Asia/Jakarta');

            $productIds = array_values(array_unique(array_map(fn ($item) => $item->productId, $data->items)));
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->get()
                ->keyBy('id');

            $preparedItems = [];
            $totalAmount = 0.0;

            foreach ($data->items as $item) {
                /** @var Product|null $product */
                $product = $products->get($item->productId);

                if (! $product) {
                    throw new DomainRuleException("Produk dengan ID {$item->productId} tidak ditemukan.");
                }

                if ($item->qty <= 0) {
                    throw new DomainRuleException("Jumlah beli produk {$product->name} harus lebih dari 0.");
                }

                if ($item->unitCost < 0) {
                    throw new DomainRuleException("Harga beli produk {$product->name} tidak boleh negatif.");
                }

                $expiredDate = null;
                if ($product->has_expiry) {
                    if (empty($item->expiredDate)) {
                        throw new DomainRuleException("Produk {$product->name} wajib mencantumkan tanggal kedaluwarsa.");
                    }

                    $parsedExpiry = Carbon::parse($item->expiredDate, 'Asia/Jakarta')->startOfDay();
                    if ($parsedExpiry->lessThanOrEqualTo($todayWib)) {
                        throw new DomainRuleException("Tanggal kedaluwarsa produk {$product->name} harus lebih besar dari hari ini.");
                    }

                    $expiredDate = $parsedExpiry;
                }

                $subtotal = round($item->qty * $item->unitCost, 2);
                $totalAmount = round($totalAmount + $subtotal, 2);

                $preparedItems[] = [
                    'product' => $product,
                    'qty' => $item->qty,
                    'unit_cost' => round($item->unitCost, 2),
                    'subtotal' => $subtotal,
                    'expired_date' => $expiredDate,
                    'custom_batch_code' => $item->batchCode ? trim($item->batchCode) : null,
                ];
            }

            $purchase = Purchase::create([
                'invoice_number' => $this->codeGenerator->nextPurchaseInvoice($purchaseDate),
                'supplier_invoice_ref' => $data->supplierInvoiceRef ?: null,
                'supplier_id' => $data->supplierId,
                'user_id' => $data->userId,
                'purchase_date' => $purchaseDate->toDateString(),
                'total_amount' => $totalAmount,
                'payment_method' => PaymentMethod::Cash,
                'payment_status' => PaymentStatus::Paid,
                'paid_at' => $nowWib,
                'status' => TransactionStatus::Completed,
                'notes' => $data->notes ?: null,
            ]);

            foreach ($preparedItems as $row) {
                /** @var Product $product */
                $product = $row['product'];
                /** @var Carbon|null $expiredDate */
                $expiredDate = $row['expired_date'];

                $batchCode = $row['custom_batch_code'] ?: $this->codeGenerator->nextBatchCode($purchaseDate);

                if (ProductBatch::query()->where('batch_code', $batchCode)->exists()) {
                    throw new DomainRuleException("Kode batch {$batchCode} sudah digunakan. Gunakan kode unik lain atau biarkan kosong untuk auto-generate.");
                }

                $purchaseItem = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'batch_code' => $batchCode,
                    'expired_date' => $expiredDate?->toDateString(),
                    'qty' => $row['qty'],
                    'unit_cost' => $row['unit_cost'],
                    'subtotal' => $row['subtotal'],
                ]);

                $batch = ProductBatch::create([
                    'product_id' => $product->id,
                    'purchase_item_id' => $purchaseItem->id,
                    'batch_code' => $batchCode,
                    'expired_date' => $expiredDate?->toDateString(),
                    'qty_initial' => $row['qty'],
                    'qty_remaining' => $row['qty'],
                    'unit_cost' => $row['unit_cost'],
                    'received_at' => $nowWib,
                    'status' => BatchStatus::Active,
                    'last_alert_tier' => ExpiryAlertTier::None,
                    'last_notified_at' => null,
                ]);

                if ($expiredDate !== null) {
                    $this->expiryAlertService->evaluateBatch($batch, todayWib: $todayWib);
                }

                StockMovement::create([
                    'product_id' => $product->id,
                    'product_batch_id' => $batch->id,
                    'type' => MovementType::PurchaseIn,
                    'qty_change' => $row['qty'],
                    'qty_before' => 0,
                    'qty_after' => $row['qty'],
                    'unit_cost' => $row['unit_cost'],
                    'reference_type' => Purchase::class,
                    'reference_id' => $purchase->id,
                    'user_id' => $data->userId,
                    'notes' => "Stock-In dari pembelian {$purchase->invoice_number}",
                    'created_at' => $nowWib,
                ]);

                // Perbarui referensi harga beli terakhir pada Master Produk (tidak mengubah batch lama)
                $product->update([
                    'buy_price' => $row['unit_cost'],
                ]);
            }

            return $purchase->load(['supplier', 'user', 'items.product', 'items.batch']);
        });
    }

    public function canVoid(Purchase $purchase): bool
    {
        if ($purchase->status !== TransactionStatus::Completed) {
            return false;
        }

        $purchase->loadMissing('items.batch');

        foreach ($purchase->items as $item) {
            $batch = $item->batch;
            if (! $batch) {
                return false;
            }

            if ($batch->status !== BatchStatus::Active || $batch->qty_remaining !== $batch->qty_initial) {
                return false;
            }

            if ($batch->saleItemBatches()->exists() || $batch->stockAdjustments()->exists()) {
                return false;
            }
        }

        return true;
    }

    public function void(Purchase $purchase, int $userId, string $reason): Purchase
    {
        return DB::transaction(function () use ($purchase, $userId, $reason): Purchase {
            /** @var Purchase $lockedPurchase */
            $lockedPurchase = Purchase::query()
                ->whereKey($purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchase->status !== TransactionStatus::Completed) {
                throw new InvalidVoidOperationException('Transaksi pembelian ini sudah dibatalkan (void) sebelumnya.');
            }

            $items = PurchaseItem::query()
                ->where('purchase_id', $lockedPurchase->id)
                ->with('product')
                ->get();

            $batchIds = ProductBatch::query()
                ->whereIn('purchase_item_id', $items->pluck('id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('purchase_item_id');

            foreach ($items as $item) {
                /** @var ProductBatch|null $batch */
                $batch = $batchIds->get($item->id);

                if (! $batch) {
                    throw new InvalidVoidOperationException("Batch untuk item {$item->batch_code} tidak ditemukan.");
                }

                if (
                    $batch->status !== BatchStatus::Active
                    || $batch->qty_remaining !== $batch->qty_initial
                    || $batch->saleItemBatches()->exists()
                    || $batch->stockAdjustments()->exists()
                ) {
                    throw new InvalidVoidOperationException(
                        "Pembelian tidak dapat di-void karena stok pada batch {$batch->batch_code} sudah sebagian/seluruhnya terjual atau disesuaikan. Gunakan menu Penyesuaian Stok untuk koreksi sisa stok.",
                    );
                }
            }

            $nowWib = Carbon::now('Asia/Jakarta');

            foreach ($items as $item) {
                /** @var ProductBatch $batch */
                $batch = $batchIds->get($item->id);
                $qtyBefore = $batch->qty_remaining;

                $batch->update([
                    'qty_remaining' => 0,
                    'status' => BatchStatus::Voided,
                ]);

                StockMovement::create([
                    'product_id' => $batch->product_id,
                    'product_batch_id' => $batch->id,
                    'type' => MovementType::PurchaseVoidOut,
                    'qty_change' => -$qtyBefore,
                    'qty_before' => $qtyBefore,
                    'qty_after' => 0,
                    'unit_cost' => $batch->unit_cost,
                    'reference_type' => Purchase::class,
                    'reference_id' => $lockedPurchase->id,
                    'user_id' => $userId,
                    'notes' => "Void pembelian {$lockedPurchase->invoice_number}: {$reason}",
                    'created_at' => $nowWib,
                ]);
            }

            $lockedPurchase->update([
                'status' => TransactionStatus::Voided,
                'voided_at' => $nowWib,
                'void_reason' => trim($reason),
            ]);

            return $lockedPurchase->fresh(['supplier', 'user', 'items.product', 'items.batch']);
        });
    }
}
