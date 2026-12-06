<?php

namespace App\Repositories;

use App\Enums\BatchStatus;
use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class BatchRepository
{
    /**
     * Mengambil daftar batch layak jual sesuai metode FEFO (produk berkedaluwarsa)
     * atau FIFO (produk non-kedaluwarsa). Saat $lockForUpdate = true, MySQL InnoDB
     * mengunci baris dengan SELECT ... FOR UPDATE untuk mencegah overselling.
     *
     * @return Collection<int, ProductBatch>
     */
    public function getSellableBatchesForProduct(Product $product, bool $lockForUpdate = false): Collection
    {
        $query = ProductBatch::query()
            ->where('product_id', $product->id)
            ->where('status', BatchStatus::Active->value)
            ->where('qty_remaining', '>', 0);

        if ($product->has_expiry) {
            $todayWib = Carbon::today('Asia/Jakarta')->toDateString();

            $query
                ->whereNotNull('expired_date')
                ->whereDate('expired_date', '>', $todayWib)
                ->orderBy('expired_date')
                ->orderBy('received_at')
                ->orderBy('id');
        } else {
            $query
                ->orderBy('received_at')
                ->orderBy('id');
        }

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }
}
