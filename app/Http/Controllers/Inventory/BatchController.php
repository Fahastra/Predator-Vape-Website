<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\BatchStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BatchController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim((string) $request->string('search'));
        $status = (string) $request->string('status', 'active');
        $expiryScope = (string) $request->string('expiry_scope', 'all');

        $todayWib = Carbon::today('Asia/Jakarta');
        $sixMonthsLater = $todayWib->copy()->addDays(180);

        $batches = ProductBatch::query()
            ->with(['product:id,sku,name,variant,has_expiry,category_id', 'product.category:id,name'])
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('batch_code', 'like', "%{$search}%")
                        ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                });
            })
            ->when(
                $status !== 'all' && BatchStatus::tryFrom($status) !== null,
                fn (Builder $q) => $q->where('status', $status),
            )
            ->when($expiryScope === 'expiring_6m', function (Builder $q) use ($todayWib, $sixMonthsLater): void {
                $q->whereNotNull('expired_date')
                    ->where('qty_remaining', '>', 0)
                    ->whereDate('expired_date', '>', $todayWib->toDateString())
                    ->whereDate('expired_date', '<=', $sixMonthsLater->toDateString());
            })
            ->when($expiryScope === 'expired', function (Builder $q) use ($todayWib): void {
                $q->whereNotNull('expired_date')
                    ->where('qty_remaining', '>', 0)
                    ->whereDate('expired_date', '<=', $todayWib->toDateString());
            })
            ->when($expiryScope === 'non_expiring', fn (Builder $q) => $q->whereNull('expired_date'))
            ->orderByRaw('CASE WHEN expired_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expired_date')
            ->orderBy('received_at')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString()
            ->through(function (ProductBatch $batch) use ($todayWib): array {
                $daysLeft = $batch->expired_date
                    ? (int) $todayWib->diffInDays($batch->expired_date, false)
                    : null;

                return [
                    'id' => $batch->id,
                    'batch_code' => $batch->batch_code,
                    'product_id' => $batch->product_id,
                    'sku' => $batch->product?->sku,
                    'product_name' => $batch->product?->name,
                    'variant' => $batch->product?->variant,
                    'category_name' => $batch->product?->category?->name,
                    'has_expiry' => (bool) $batch->product?->has_expiry,
                    'source' => $batch->purchase_item_id ? 'Pembelian' : 'Saldo Awal',
                    'expired_date' => $batch->expired_date?->format('d M Y'),
                    'days_left' => $daysLeft,
                    'qty_initial' => (int) $batch->qty_initial,
                    'qty_remaining' => (int) $batch->qty_remaining,
                    'unit_cost' => (float) $batch->unit_cost,
                    'stock_value' => round((int) $batch->qty_remaining * (float) $batch->unit_cost, 2),
                    'received_at' => $batch->received_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                    'status' => $batch->status->value,
                    'status_label' => $batch->status->label(),
                ];
            });

        return Inertia::render('Inventory/Batches/Index', [
            'batches' => $batches,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'expiry_scope' => $expiryScope,
            ],
        ]);
    }
}
