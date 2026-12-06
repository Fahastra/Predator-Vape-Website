<?php

namespace App\Http\Controllers\Inventory;

use App\DTOs\InitialStockData;
use App\Enums\AdjustmentReason;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreInitialStockRequest;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InitialStockController extends Controller
{
    public function __construct(
        private readonly StockAdjustmentService $adjustmentService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', StockAdjustment::class);

        $search = trim((string) $request->string('search'));

        $adjustments = StockAdjustment::query()
            ->with(['batch.product:id,sku,name,variant,has_expiry', 'user:id,name'])
            ->where('reason_type', AdjustmentReason::InitialStock->value)
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('adjustment_number', 'like', "%{$search}%")
                        ->orWhereHas('batch', function (Builder $b) use ($search): void {
                            $b->where('batch_code', 'like', "%{$search}%")
                                ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
                        });
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (StockAdjustment $adj) => [
                'id' => $adj->id,
                'adjustment_number' => $adj->adjustment_number,
                'batch_code' => $adj->batch?->batch_code,
                'product_id' => $adj->batch?->product_id,
                'sku' => $adj->batch?->product?->sku,
                'product_name' => $adj->batch?->product?->name,
                'variant' => $adj->batch?->product?->variant,
                'expired_date' => $adj->batch?->expired_date?->format('d M Y'),
                'qty_adjusted' => (int) $adj->qty_adjusted,
                'qty_remaining' => (int) ($adj->batch?->qty_remaining ?? 0),
                'unit_cost' => (float) ($adj->batch?->unit_cost ?? 0),
                'cost_impact' => (float) $adj->cost_impact,
                'user_name' => $adj->user?->name,
                'notes' => $adj->notes,
                'created_at' => $adj->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
            ]);

        return Inertia::render('Inventory/InitialStock/Index', [
            'adjustments' => $adjustments,
            'today' => Carbon::today('Asia/Jakarta')->toDateString(),
            'sixMonthsDate' => Carbon::today('Asia/Jakarta')->addDays(180)->toDateString(),
            'products' => Product::query()
                ->with(['category:id,name', 'brand:id,name'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'sku' => $p->sku,
                    'name' => $p->name,
                    'variant' => $p->variant,
                    'category_name' => $p->category?->name,
                    'has_expiry' => (bool) $p->has_expiry,
                    'buy_price' => (float) $p->buy_price,
                ])
                ->all(),
            'filters' => ['search' => $search],
        ]);
    }

    public function store(StoreInitialStockRequest $request): RedirectResponse
    {
        Gate::authorize('create', StockAdjustment::class);

        $validated = $request->validated();

        $dto = new InitialStockData(
            productId: (int) $validated['product_id'],
            userId: (int) $request->user()->id,
            qty: (int) $validated['qty'],
            unitCost: (float) $validated['unit_cost'],
            expiredDate: $validated['expired_date'] ?? null,
            batchCode: $validated['batch_code'] ?? null,
            receivedAt: $validated['received_at'] ?? null,
            notes: (string) $validated['notes'],
        );

        try {
            $adjustment = $this->adjustmentService->recordInitialStock($dto);
        } catch (DomainRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "Saldo awal stok {$adjustment->adjustment_number} (Batch {$adjustment->batch?->batch_code}) berhasil dicatat.");
    }
}
