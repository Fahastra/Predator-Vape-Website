<?php

namespace App\Http\Controllers;

use App\Enums\BatchStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Supplier;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $canViewProfit = $user->can('reports.profit_loss.view');
        $today = Carbon::today('Asia/Jakarta');
        $sixMonthsLater = $today->copy()->addDays(180);

        $productsWithStock = Product::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->withSellableStock()
            ->where('is_active', true)
            ->get();

        $totalProducts = $productsWithStock->count();
        $expiringProductCount = $productsWithStock->where('has_expiry', true)->count();
        $totalSellableUnits = (int) $productsWithStock->sum(fn (Product $p) => (int) ($p->sellable_stock ?? 0));

        $lowStockProducts = $productsWithStock
            ->filter(fn (Product $p) => (int) ($p->sellable_stock ?? 0) <= (int) $p->min_stock_threshold)
            ->sortBy(fn (Product $p) => (int) ($p->sellable_stock ?? 0))
            ->take(6)
            ->values()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'sku' => $p->sku,
                'name' => $p->name,
                'variant' => $p->variant,
                'category' => $p->category?->name,
                'sellable_stock' => (int) ($p->sellable_stock ?? 0),
                'min_stock_threshold' => (int) $p->min_stock_threshold,
            ])
            ->all();

        $inventoryAssetValue = (float) ProductBatch::query()
            ->sellable()
            ->selectRaw('COALESCE(SUM(qty_remaining * unit_cost), 0) as total_value')
            ->value('total_value');

        $expiringBatches = ProductBatch::query()
            ->with(['product:id,sku,name,variant,category_id', 'product.category:id,name'])
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Expired->value])
            ->where('qty_remaining', '>', 0)
            ->whereNotNull('expired_date')
            ->whereDate('expired_date', '<=', $sixMonthsLater->toDateString())
            ->orderBy('expired_date')
            ->limit(8)
            ->get()
            ->map(function (ProductBatch $batch) use ($today): array {
                $daysLeft = (int) $today->diffInDays($batch->expired_date, false);

                return [
                    'id' => $batch->id,
                    'batch_code' => $batch->batch_code,
                    'product_id' => $batch->product_id,
                    'product_name' => $batch->product?->name,
                    'product_variant' => $batch->product?->variant,
                    'sku' => $batch->product?->sku,
                    'qty_remaining' => (int) $batch->qty_remaining,
                    'expired_date' => $batch->expired_date?->format('d M Y'),
                    'days_left' => $daysLeft,
                    'is_expired' => $daysLeft <= 0,
                    'severity' => match (true) {
                        $daysLeft <= 0 => 'expired',
                        $daysLeft <= 30 => '1_month',
                        $daysLeft <= 90 => '3_months',
                        default => '6_months',
                    },
                ];
            })
            ->all();

        $recentActivities = [];
        if ($user->can('audit_logs.view')) {
            $recentActivities = Activity::query()
                ->with('causer:id,name')
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (Activity $log) => [
                    'id' => $log->id,
                    'log_name' => $log->log_name,
                    'event' => $log->event,
                    'description' => $log->description,
                    'causer_name' => $log->causer?->name ?? 'Sistem',
                    'created_at' => $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                ])
                ->all();
        }

        $monthlyAnalytics = $this->reportService->currentMonthDashboardMetrics($canViewProfit);

        return Inertia::render('Dashboard/Index', [
            'canViewProfit' => $canViewProfit,
            'stats' => [
                'total_products' => $totalProducts,
                'expiring_products' => $expiringProductCount,
                'non_expiring_products' => $totalProducts - $expiringProductCount,
                'total_sellable_units' => $totalSellableUnits,
                'inventory_asset_value' => $inventoryAssetValue,
                'total_suppliers' => Supplier::query()->where('is_active', true)->count(),
                'total_customers' => Customer::query()->where('is_active', true)->count(),
                'low_stock_count' => count($lowStockProducts),
            ],
            'monthlyMetrics' => $monthlyAnalytics['metrics'],
            'dailyTrend' => $monthlyAnalytics['daily_trend'],
            'topProducts' => $monthlyAnalytics['top_products'],
            'lowStockProducts' => $lowStockProducts,
            'expiringBatches' => $expiringBatches,
            'recentActivities' => $recentActivities,
        ]);
    }
}
