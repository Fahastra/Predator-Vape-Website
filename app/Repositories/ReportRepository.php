<?php

namespace App\Repositories;

use App\Enums\AdjustmentReason;
use App\Enums\TransactionStatus;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockAdjustment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportRepository
{
    /**
     * @return array{
     *   summary: array{completed_count: int, voided_count: int, total_qty: int, total_amount: float},
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public function getPurchaseReport(
        string $dateFrom,
        string $dateTo,
        ?int $supplierId = null,
        string $status = 'completed',
    ): array {
        $baseQuery = Purchase::query()
            ->with(['supplier:id,code,name', 'user:id,name'])
            ->withCount('items')
            ->withSum('items as total_qty', 'qty')
            ->whereDate('purchase_date', '>=', $dateFrom)
            ->whereDate('purchase_date', '<=', $dateTo)
            ->when($supplierId, fn (Builder $q) => $q->where('supplier_id', $supplierId))
            ->when(
                in_array($status, ['completed', 'voided'], true),
                fn (Builder $q) => $q->where('status', $status),
            )
            ->orderByDesc('purchase_date')
            ->orderByDesc('id');

        $purchases = $baseQuery->get();

        $completedCount = 0;
        $voidedCount = 0;
        $totalQty = 0;
        $totalAmount = 0.0;

        $rows = $purchases->map(function (Purchase $p) use (&$completedCount, &$voidedCount, &$totalQty, &$totalAmount): array {
            $isCompleted = $p->status === TransactionStatus::Completed;
            $qty = (int) ($p->total_qty ?? 0);
            $amount = (float) $p->total_amount;

            if ($isCompleted) {
                $completedCount++;
                $totalQty += $qty;
                $totalAmount = round($totalAmount + $amount, 2);
            } else {
                $voidedCount++;
            }

            return [
                'id' => $p->id,
                'invoice_number' => $p->invoice_number,
                'supplier_invoice_ref' => $p->supplier_invoice_ref,
                'purchase_date' => $p->purchase_date?->format('d M Y'),
                'supplier_name' => $p->supplier?->name ?? '-',
                'user_name' => $p->user?->name ?? '-',
                'items_count' => (int) $p->items_count,
                'total_qty' => $qty,
                'total_amount' => $amount,
                'payment_status' => $p->payment_status->label(),
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
            ];
        })->all();

        return [
            'summary' => [
                'completed_count' => $completedCount,
                'voided_count' => $voidedCount,
                'total_qty' => $totalQty,
                'total_amount' => $totalAmount,
            ],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{
     *   summary: array<string, int|float>,
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public function getSaleReport(
        string $dateFrom,
        string $dateTo,
        ?int $customerId = null,
        string $status = 'completed',
        bool $includeProfit = false,
    ): array {
        $startAt = Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
        $endAt = Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();

        $sales = Sale::query()
            ->with(['customer:id,code,name', 'user:id,name'])
            ->withCount('items')
            ->withSum('items as total_qty', 'qty')
            ->whereBetween('sale_date', [$startAt, $endAt])
            ->when($customerId, fn (Builder $q) => $q->where('customer_id', $customerId))
            ->when(
                in_array($status, ['completed', 'voided'], true),
                fn (Builder $q) => $q->where('status', $status),
            )
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        $completedCount = 0;
        $voidedCount = 0;
        $totalQty = 0;
        $totalRevenue = 0.0;
        $totalCogs = 0.0;
        $totalGrossProfit = 0.0;

        $rows = $sales->map(function (Sale $s) use (
            &$completedCount,
            &$voidedCount,
            &$totalQty,
            &$totalRevenue,
            &$totalCogs,
            &$totalGrossProfit,
            $includeProfit,
        ): array {
            $isCompleted = $s->status === TransactionStatus::Completed;
            $qty = (int) ($s->total_qty ?? 0);
            $amount = (float) $s->total_amount;
            $cogs = (float) $s->total_cogs;
            $profit = (float) $s->gross_profit;

            if ($isCompleted) {
                $completedCount++;
                $totalQty += $qty;
                $totalRevenue = round($totalRevenue + $amount, 2);
                $totalCogs = round($totalCogs + $cogs, 2);
                $totalGrossProfit = round($totalGrossProfit + $profit, 2);
            } else {
                $voidedCount++;
            }

            $row = [
                'id' => $s->id,
                'invoice_number' => $s->invoice_number,
                'sale_date' => $s->sale_date?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'customer_name' => $s->customer?->name ?? 'Pelanggan Walk-In',
                'user_name' => $s->user?->name ?? '-',
                'items_count' => (int) $s->items_count,
                'total_qty' => $qty,
                'total_amount' => $amount,
                'payment_status' => $s->payment_status->label(),
                'status' => $s->status->value,
                'status_label' => $s->status->label(),
            ];

            if ($includeProfit) {
                $row['total_cogs'] = $cogs;
                $row['gross_profit'] = $profit;
            }

            return $row;
        })->all();

        $summary = [
            'completed_count' => $completedCount,
            'voided_count' => $voidedCount,
            'total_qty' => $totalQty,
            'total_amount' => $totalRevenue,
        ];

        if ($includeProfit) {
            $summary['total_cogs'] = $totalCogs;
            $summary['gross_profit'] = $totalGrossProfit;
        }

        return [
            'summary' => $summary,
            'rows' => $rows,
        ];
    }

    /**
     * Laporan Laba & Rugi eksak sesuai PRD v1.1 Section 5.3 (tanpa komponen diskon).
     * HPP diambil langsung dari agregasi sale_item_batches.cogs_subtotal untuk transaksi completed.
     *
     * @return array<string, mixed>
     */
    public function getProfitLossReport(string $dateFrom, string $dateTo): array
    {
        $startAt = Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
        $endAt = Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();

        $salesSummary = Sale::query()
            ->where('status', TransactionStatus::Completed->value)
            ->whereBetween('sale_date', [$startAt, $endAt])
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total_amount), 0) as total_revenue')
            ->first();

        $totalTransactions = (int) ($salesSummary->tx_count ?? 0);
        $totalRevenue = round((float) ($salesSummary->total_revenue ?? 0), 2);

        $totalCogs = round((float) DB::table('sale_item_batches')
            ->join('sale_items', 'sale_items.id', '=', 'sale_item_batches.sale_item_id')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', TransactionStatus::Completed->value)
            ->whereBetween('sales.sale_date', [$startAt, $endAt])
            ->sum('sale_item_batches.cogs_subtotal'), 2);

        $grossProfit = round($totalRevenue - $totalCogs, 2);
        $grossMarginPercent = $totalRevenue > 0
            ? round(($grossProfit / $totalRevenue) * 100, 2)
            : 0.0;

        $lossTypes = [
            AdjustmentReason::ExpiredWriteOff->value,
            AdjustmentReason::Damaged->value,
            AdjustmentReason::OpnameDeficit->value,
        ];

        $lossRecords = StockAdjustment::query()
            ->with(['batch.product:id,sku,name,variant', 'user:id,name'])
            ->whereIn('reason_type', $lossTypes)
            ->whereBetween('created_at', [$startAt, $endAt])
            ->orderByDesc('created_at')
            ->get();

        $lossByType = [
            'expired_write_off' => 0.0,
            'damaged' => 0.0,
            'opname_deficit' => 0.0,
        ];

        $lossEvents = $lossRecords->map(function (StockAdjustment $adj) use (&$lossByType): array {
            $lossAmount = round(abs((float) $adj->cost_impact), 2);
            $key = $adj->reason_type->value;
            if (isset($lossByType[$key])) {
                $lossByType[$key] = round($lossByType[$key] + $lossAmount, 2);
            }

            return [
                'id' => $adj->id,
                'adjustment_number' => $adj->adjustment_number,
                'date' => $adj->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'reason_type' => $key,
                'reason_label' => $adj->reason_type->label(),
                'product_name' => $adj->batch?->product?->name ?? '-',
                'sku' => $adj->batch?->product?->sku ?? '-',
                'batch_code' => $adj->batch?->batch_code ?? '-',
                'qty_adjusted' => (int) $adj->qty_adjusted,
                'loss_amount' => $lossAmount,
                'user_name' => $adj->user?->name ?? 'Sistem',
                'notes' => $adj->notes,
            ];
        })->all();

        $totalStockLoss = round(
            $lossByType['expired_write_off'] + $lossByType['damaged'] + $lossByType['opname_deficit'],
            2,
        );

        $netOperatingProfit = round($grossProfit - $totalStockLoss, 2);
        $netMarginPercent = $totalRevenue > 0
            ? round(($netOperatingProfit / $totalRevenue) * 100, 2)
            : 0.0;

        $productBreakdown = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', TransactionStatus::Completed->value)
            ->whereBetween('sales.sale_date', [$startAt, $endAt])
            ->groupBy('products.id', 'products.sku', 'products.name', 'products.variant')
            ->selectRaw('
                products.id as product_id,
                products.sku,
                products.name as product_name,
                products.variant,
                SUM(sale_items.qty) as qty_sold,
                SUM(sale_items.subtotal) as revenue,
                SUM(sale_items.total_cogs) as cogs
            ')
            ->orderByRaw('SUM(sale_items.subtotal) - SUM(sale_items.total_cogs) DESC')
            ->get()
            ->map(function ($row): array {
                $revenue = round((float) $row->revenue, 2);
                $cogs = round((float) $row->cogs, 2);
                $profit = round($revenue - $cogs, 2);
                $margin = $revenue > 0 ? round(($profit / $revenue) * 100, 2) : 0.0;

                return [
                    'product_id' => (int) $row->product_id,
                    'sku' => (string) $row->sku,
                    'product_name' => (string) $row->product_name,
                    'variant' => $row->variant,
                    'qty_sold' => (int) $row->qty_sold,
                    'revenue' => $revenue,
                    'cogs' => $cogs,
                    'gross_profit' => $profit,
                    'margin_percent' => $margin,
                ];
            })
            ->all();

        return [
            'summary' => [
                'transactions_count' => $totalTransactions,
                'total_revenue' => $totalRevenue,
                'total_cogs' => $totalCogs,
                'gross_profit' => $grossProfit,
                'gross_margin_percent' => $grossMarginPercent,
                'loss_expired_write_off' => $lossByType['expired_write_off'],
                'loss_damaged' => $lossByType['damaged'],
                'loss_opname_deficit' => $lossByType['opname_deficit'],
                'total_stock_loss' => $totalStockLoss,
                'net_operating_profit' => $netOperatingProfit,
                'net_margin_percent' => $netMarginPercent,
            ],
            'product_breakdown' => $productBreakdown,
            'loss_events' => $lossEvents,
        ];
    }

    /**
     * Tren penjualan harian N hari terakhir (Asia/Jakarta).
     *
     * @return array<int, array{date: string, label: string, transactions: int, revenue: float, gross_profit?: float}>
     */
    public function getDailySalesTrend(int $days = 7, bool $includeProfit = false): array
    {
        $todayWib = Carbon::today('Asia/Jakarta');
        $startWib = $todayWib->copy()->subDays($days - 1)->startOfDay();
        $endWib = $todayWib->copy()->endOfDay();

        $sales = Sale::query()
            ->where('status', TransactionStatus::Completed->value)
            ->whereBetween('sale_date', [$startWib, $endWib])
            ->get(['sale_date', 'total_amount', 'gross_profit']);

        $grouped = [];
        foreach ($sales as $sale) {
            $key = $sale->sale_date?->timezone('Asia/Jakarta')->toDateString();
            if (! $key) {
                continue;
            }
            if (! isset($grouped[$key])) {
                $grouped[$key] = ['tx' => 0, 'revenue' => 0.0, 'profit' => 0.0];
            }
            $grouped[$key]['tx']++;
            $grouped[$key]['revenue'] = round($grouped[$key]['revenue'] + (float) $sale->total_amount, 2);
            $grouped[$key]['profit'] = round($grouped[$key]['profit'] + (float) $sale->gross_profit, 2);
        }

        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = $todayWib->copy()->subDays($i);
            $key = $d->toDateString();
            $bucket = $grouped[$key] ?? ['tx' => 0, 'revenue' => 0.0, 'profit' => 0.0];

            $item = [
                'date' => $key,
                'label' => $d->format('d M'),
                'transactions' => $bucket['tx'],
                'revenue' => $bucket['revenue'],
            ];

            if ($includeProfit) {
                $item['gross_profit'] = $bucket['profit'];
            }

            $result[] = $item;
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTopSellingProducts(string $dateFrom, string $dateTo, int $limit = 5): array
    {
        $startAt = Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
        $endAt = Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();

        return DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', TransactionStatus::Completed->value)
            ->whereBetween('sales.sale_date', [$startAt, $endAt])
            ->groupBy('products.id', 'products.sku', 'products.name', 'products.variant')
            ->selectRaw('
                products.id as product_id,
                products.sku,
                products.name as product_name,
                products.variant,
                SUM(sale_items.qty) as qty_sold,
                SUM(sale_items.subtotal) as revenue
            ')
            ->orderByDesc('qty_sold')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'product_id' => (int) $row->product_id,
                'sku' => (string) $row->sku,
                'product_name' => (string) $row->product_name,
                'variant' => $row->variant,
                'qty_sold' => (int) $row->qty_sold,
                'revenue' => round((float) $row->revenue, 2),
            ])
            ->all();
    }
}
