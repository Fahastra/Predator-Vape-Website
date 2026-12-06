<?php

namespace App\Services;

use App\DTOs\CreateSaleData;
use App\DTOs\FefoAllocationResult;
use App\Enums\MovementType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Exceptions\DomainRuleException;
use App\Exceptions\InvalidVoidOperationException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleItemBatch;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function __construct(
        private readonly InventoryFefoService $fefoService,
        private readonly CodeGeneratorService $codeGenerator,
    ) {}

    public function create(CreateSaleData $data): Sale
    {
        if (count($data->items) === 0) {
            throw new DomainRuleException('Keranjang penjualan tidak boleh kosong.');
        }

        // Gabungkan item produk duplikat & urutkan product_id ASC untuk mencegah circular deadlock
        $groupedQty = [];
        foreach ($data->items as $item) {
            if ($item->qty <= 0) {
                throw new DomainRuleException('Jumlah pembelian setiap item harus minimal 1.');
            }

            $groupedQty[$item->productId] = ($groupedQty[$item->productId] ?? 0) + $item->qty;
        }
        ksort($groupedQty);

        return DB::transaction(function () use ($data, $groupedQty): Sale {
            $nowWib = Carbon::now('Asia/Jakarta');
            $saleDate = $data->saleDate
                ? Carbon::parse($data->saleDate, 'Asia/Jakarta')
                : $nowWib;

            $products = Product::query()
                ->whereIn('id', array_keys($groupedQty))
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            $totalAmount = 0.0;
            foreach ($groupedQty as $productId => $qty) {
                /** @var Product|null $product */
                $product = $products->get($productId);
                if (! $product) {
                    throw new DomainRuleException("Produk dengan ID {$productId} tidak ditemukan atau tidak aktif.");
                }

                // Harga jual selalu mengikuti Master Produk (tanpa diskon)
                $totalAmount = round($totalAmount + ($qty * (float) $product->sell_price), 2);
            }

            $cashReceived = round($data->cashReceived, 2);
            if ($cashReceived < $totalAmount) {
                throw new DomainRuleException(
                    'Nominal uang tunai diterima kurang dari total belanja (Rp '.number_format($totalAmount, 0, ',', '.').').',
                );
            }

            $changeAmount = round($cashReceived - $totalAmount, 2);

            // Tahap 1: Potong stok FEFO/FIFO secara atomik dengan SELECT ... FOR UPDATE terlebih dahulu
            /** @var array<int, array{product: Product, qty: int, allocation: FefoAllocationResult}> $deductedItems */
            $deductedItems = [];
            $grandCogs = 0.0;

            foreach ($groupedQty as $productId => $qty) {
                /** @var Product $product */
                $product = $products->get($productId);
                $allocation = $this->fefoService->deductStock($product, $qty);

                $deductedItems[] = [
                    'product' => $product,
                    'qty' => $qty,
                    'allocation' => $allocation,
                ];
                $grandCogs = round($grandCogs + $allocation->totalCogs, 2);
            }

            $grossProfit = round($totalAmount - $grandCogs, 2);

            // Tahap 2: Simpan header Sale sekali dengan nilai final eksak (audit log langsung akurat)
            $sale = Sale::create([
                'invoice_number' => $this->codeGenerator->nextSaleInvoice($saleDate),
                'customer_id' => $data->customerId,
                'user_id' => $data->userId,
                'sale_date' => $saleDate,
                'total_amount' => $totalAmount,
                'total_cogs' => $grandCogs,
                'gross_profit' => $grossProfit,
                'payment_method' => PaymentMethod::Cash,
                'payment_status' => PaymentStatus::Paid,
                'cash_received' => $cashReceived,
                'change_amount' => $changeAmount,
                'paid_at' => $nowWib,
                'status' => TransactionStatus::Completed,
                'notes' => $data->notes ?: null,
            ]);

            // Tahap 3: Simpan sale_items, rincian sale_item_batches & immutable stock_movements
            foreach ($deductedItems as $row) {
                $product = $row['product'];
                $qty = $row['qty'];
                $allocation = $row['allocation'];

                $unitSellPrice = round((float) $product->sell_price, 2);
                $lineSubtotal = round($qty * $unitSellPrice, 2);

                $saleItem = SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'unit_sell_price' => $unitSellPrice,
                    'subtotal' => $lineSubtotal,
                    'total_cogs' => $allocation->totalCogs,
                ]);

                foreach ($allocation->slices as $slice) {
                    SaleItemBatch::create([
                        'sale_item_id' => $saleItem->id,
                        'product_batch_id' => $slice->batchId,
                        'qty_deducted' => $slice->qtyDeducted,
                        'unit_cost' => $slice->unitCost,
                        'cogs_subtotal' => $slice->cogsSubtotal,
                    ]);

                    StockMovement::create([
                        'product_id' => $product->id,
                        'product_batch_id' => $slice->batchId,
                        'type' => MovementType::SaleOut,
                        'qty_change' => -$slice->qtyDeducted,
                        'qty_before' => $slice->qtyBefore,
                        'qty_after' => $slice->qtyAfter,
                        'unit_cost' => $slice->unitCost,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'user_id' => $data->userId,
                        'notes' => "Penjualan FEFO {$sale->invoice_number}",
                        'created_at' => $nowWib,
                    ]);
                }
            }

            return $sale->load(['customer', 'user', 'items.product', 'items.batches.batch']);
        });
    }

    public function void(Sale $sale, int $userId, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $userId, $reason): Sale {
            /** @var Sale $lockedSale */
            $lockedSale = Sale::query()
                ->whereKey($sale->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSale->status !== TransactionStatus::Completed) {
                throw new InvalidVoidOperationException('Transaksi penjualan ini sudah dibatalkan (void) sebelumnya.');
            }

            $trimmedReason = trim($reason);

            $this->fefoService->restoreFromSale($lockedSale, $userId, $trimmedReason);

            $lockedSale->update([
                'status' => TransactionStatus::Voided,
                'voided_at' => Carbon::now('Asia/Jakarta'),
                'void_reason' => $trimmedReason,
            ]);

            return $lockedSale->fresh(['customer', 'user', 'items.product', 'items.batches.batch']);
        });
    }
}
