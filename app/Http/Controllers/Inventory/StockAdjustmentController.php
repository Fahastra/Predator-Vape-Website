<?php

namespace App\Http\Controllers\Inventory;

use App\DTOs\ExpiredWriteOffData;
use App\DTOs\StockAdjustmentData;
use App\Enums\AdjustmentReason;
use App\Enums\BatchStatus;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreExpiredWriteOffRequest;
use App\Http\Requests\Inventory\StoreStockAdjustmentRequest;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StockAdjustmentController extends Controller
{
    public function __construct(
        private readonly StockAdjustmentService $adjustmentService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', StockAdjustment::class);

        $search = trim((string) $request->string('search'));
        $reasonType = (string) $request->string('reason_type', 'all');
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $adjustments = StockAdjustment::query()
            ->with(['batch.product:id,sku,name,variant', 'user:id,name'])
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('adjustment_number', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('batch', function (Builder $b) use ($search): void {
                            $b->where('batch_code', 'like', "%{$search}%")
                                ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                        });
                });
            })
            ->when(
                $reasonType !== 'all' && AdjustmentReason::tryFrom($reasonType) !== null,
                fn (Builder $q) => $q->where('reason_type', $reasonType),
            )
            ->when($dateFrom !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (StockAdjustment $adj) => [
                'id' => $adj->id,
                'adjustment_number' => $adj->adjustment_number,
                'reason_type' => $adj->reason_type->value,
                'reason_label' => $adj->reason_type->label(),
                'is_stock_loss' => $adj->reason_type->isStockLoss(),
                'batch_code' => $adj->batch?->batch_code,
                'product_id' => $adj->batch?->product_id,
                'sku' => $adj->batch?->product?->sku,
                'product_name' => $adj->batch?->product?->name,
                'variant' => $adj->batch?->product?->variant,
                'qty_adjusted' => (int) $adj->qty_adjusted,
                'cost_impact' => (float) $adj->cost_impact,
                'user_name' => $adj->user?->name ?? 'Sistem',
                'notes' => $adj->notes,
                'created_at' => $adj->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
            ]);

        $todayWib = Carbon::today('Asia/Jakarta');

        $adjustableBatches = ProductBatch::query()
            ->with('product:id,sku,name,variant')
            ->whereIn('status', [BatchStatus::Active->value, BatchStatus::Expired->value])
            ->where('qty_remaining', '>', 0)
            ->orderByRaw('CASE WHEN expired_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expired_date')
            ->orderBy('id')
            ->get()
            ->map(function (ProductBatch $batch) use ($todayWib): array {
                $isExpired = $batch->status === BatchStatus::Expired
                    || ($batch->expired_date !== null && $batch->expired_date->lessThanOrEqualTo($todayWib));

                return [
                    'id' => $batch->id,
                    'batch_code' => $batch->batch_code,
                    'sku' => $batch->product?->sku,
                    'product_name' => $batch->product?->name,
                    'variant' => $batch->product?->variant,
                    'qty_remaining' => (int) $batch->qty_remaining,
                    'unit_cost' => (float) $batch->unit_cost,
                    'expired_date' => $batch->expired_date?->format('d M Y'),
                    'is_expired' => $isExpired,
                ];
            })
            ->all();

        return Inertia::render('Inventory/Adjustments/Index', [
            'adjustments' => $adjustments,
            'adjustableBatches' => $adjustableBatches,
            'reasonTypes' => array_map(
                fn (AdjustmentReason $r) => ['value' => $r->value, 'label' => $r->label()],
                AdjustmentReason::cases(),
            ),
            'filters' => [
                'search' => $search,
                'reason_type' => $reasonType,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function store(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        Gate::authorize('create', StockAdjustment::class);

        $validated = $request->validated();

        $dto = new StockAdjustmentData(
            productBatchId: (int) $validated['product_batch_id'],
            reasonType: AdjustmentReason::from((string) $validated['reason_type']),
            qty: (int) $validated['qty'],
            userId: (int) $request->user()->id,
            notes: (string) $validated['notes'],
        );

        try {
            $adjustment = $this->adjustmentService->recordAdjustment($dto);
        } catch (DomainRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Penyesuaian stok {$adjustment->adjustment_number} ({$adjustment->reason_type->label()}) berhasil dicatat.",
        );
    }

    public function writeOff(StoreExpiredWriteOffRequest $request): RedirectResponse
    {
        Gate::authorize('create', StockAdjustment::class);

        $validated = $request->validated();

        $dto = new ExpiredWriteOffData(
            productBatchId: (int) $validated['product_batch_id'],
            userId: (int) $request->user()->id,
            notes: (string) $validated['notes'],
        );

        try {
            $adjustment = $this->adjustmentService->writeOffExpiredBatch($dto);
        } catch (DomainRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with(
            'success',
            "Pemusnahan (Expired Write-Off) {$adjustment->adjustment_number} berhasil dicatat. Nilai kerugian modal tercatat untuk Laporan Laba Rugi.",
        );
    }
}
