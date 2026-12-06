<?php

namespace App\Services;

use App\Repositories\ReportRepository;
use Illuminate\Support\Carbon;

class ReportService
{
    public function __construct(
        private readonly ReportRepository $reportRepository,
    ) {}

    /** @return array{0: string, 1: string} */
    public function resolveDateRange(?string $dateFrom, ?string $dateTo): array
    {
        $todayWib = Carbon::today('Asia/Jakarta');

        $from = ! empty($dateFrom)
            ? Carbon::parse($dateFrom, 'Asia/Jakarta')->toDateString()
            : $todayWib->copy()->startOfMonth()->toDateString();

        $to = ! empty($dateTo)
            ? Carbon::parse($dateTo, 'Asia/Jakarta')->toDateString()
            : $todayWib->toDateString();

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    /** @return array<string, mixed> */
    public function purchaseReport(
        ?string $dateFrom,
        ?string $dateTo,
        ?int $supplierId = null,
        string $status = 'completed',
    ): array {
        [$from, $to] = $this->resolveDateRange($dateFrom, $dateTo);

        return [
            'period' => ['date_from' => $from, 'date_to' => $to],
            ...$this->reportRepository->getPurchaseReport($from, $to, $supplierId, $status),
        ];
    }

    /** @return array<string, mixed> */
    public function saleReport(
        ?string $dateFrom,
        ?string $dateTo,
        ?int $customerId = null,
        string $status = 'completed',
        bool $includeProfit = false,
    ): array {
        [$from, $to] = $this->resolveDateRange($dateFrom, $dateTo);

        return [
            'period' => ['date_from' => $from, 'date_to' => $to],
            ...$this->reportRepository->getSaleReport($from, $to, $customerId, $status, $includeProfit),
        ];
    }

    /** @return array<string, mixed> */
    public function profitLossReport(?string $dateFrom, ?string $dateTo): array
    {
        [$from, $to] = $this->resolveDateRange($dateFrom, $dateTo);

        return [
            'period' => ['date_from' => $from, 'date_to' => $to],
            ...$this->reportRepository->getProfitLossReport($from, $to),
        ];
    }

    /** @return array<string, mixed> */
    public function currentMonthDashboardMetrics(bool $includeProfit): array
    {
        [$from, $to] = $this->resolveDateRange(null, null);

        $sales = $this->reportRepository->getSaleReport($from, $to, null, 'completed', $includeProfit);
        $purchases = $this->reportRepository->getPurchaseReport($from, $to, null, 'completed');

        $metrics = [
            'period_label' => Carbon::today('Asia/Jakarta')->translatedFormat('F Y'),
            'monthly_sales_count' => $sales['summary']['completed_count'],
            'monthly_sales_qty' => $sales['summary']['total_qty'],
            'monthly_revenue' => $sales['summary']['total_amount'],
            'monthly_purchases_count' => $purchases['summary']['completed_count'],
            'monthly_purchases_total' => $purchases['summary']['total_amount'],
        ];

        if ($includeProfit) {
            $pl = $this->reportRepository->getProfitLossReport($from, $to);
            $metrics['monthly_cogs'] = $pl['summary']['total_cogs'];
            $metrics['monthly_gross_profit'] = $pl['summary']['gross_profit'];
            $metrics['monthly_gross_margin'] = $pl['summary']['gross_margin_percent'];
            $metrics['monthly_stock_loss'] = $pl['summary']['total_stock_loss'];
            $metrics['monthly_net_profit'] = $pl['summary']['net_operating_profit'];
        }

        return [
            'metrics' => $metrics,
            'daily_trend' => $this->reportRepository->getDailySalesTrend(7, $includeProfit),
            'top_products' => $this->reportRepository->getTopSellingProducts($from, $to, 5),
        ];
    }
}
