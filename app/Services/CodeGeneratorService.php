<?php

namespace App\Services;

use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockAdjustment;
use Illuminate\Support\Carbon;

class CodeGeneratorService
{
    public function nextPurchaseInvoice(?Carbon $date = null): string
    {
        $datePart = ($date ?? Carbon::now('Asia/Jakarta'))->format('Ymd');
        $prefix = "PO-{$datePart}-";

        $last = Purchase::query()
            ->where('invoice_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        return $this->incrementCode($prefix, $last);
    }

    public function nextSaleInvoice(?Carbon $date = null): string
    {
        $datePart = ($date ?? Carbon::now('Asia/Jakarta'))->format('Ymd');
        $prefix = "INV-{$datePart}-";

        $last = Sale::query()
            ->where('invoice_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        return $this->incrementCode($prefix, $last);
    }

    public function nextAdjustmentNumber(?Carbon $date = null): string
    {
        $datePart = ($date ?? Carbon::now('Asia/Jakarta'))->format('Ymd');
        $prefix = "ADJ-{$datePart}-";

        $last = StockAdjustment::query()
            ->where('adjustment_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('adjustment_number')
            ->value('adjustment_number');

        return $this->incrementCode($prefix, $last);
    }

    public function nextBatchCode(?Carbon $date = null): string
    {
        $datePart = ($date ?? Carbon::now('Asia/Jakarta'))->format('Ymd');
        $prefix = "BCH-{$datePart}-";

        $last = ProductBatch::query()
            ->where('batch_code', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('batch_code')
            ->value('batch_code');

        return $this->incrementCode($prefix, $last);
    }

    private function incrementCode(string $prefix, ?string $lastCode): string
    {
        $nextNumber = 1;

        if ($lastCode && str_starts_with($lastCode, $prefix)) {
            $suffix = substr($lastCode, strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextNumber = ((int) $suffix) + 1;
            }
        }

        return sprintf('%s%04d', $prefix, $nextNumber);
    }
}
