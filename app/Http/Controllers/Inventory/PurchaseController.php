<?php

namespace App\Http\Controllers\Inventory;

use App\DTOs\CreatePurchaseData;
use App\DTOs\PurchaseItemData;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StorePurchaseRequest;
use App\Http\Requests\Inventory\VoidPurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    public function __construct(
        private readonly PurchaseService $purchaseService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Purchase::class);

        $search = trim((string) $request->string('search'));
        $supplierId = $request->integer('supplier_id') ?: null;
        $status = (string) $request->string('status', 'all');
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $purchases = Purchase::query()
            ->with(['supplier:id,code,name', 'user:id,name'])
            ->withCount('items')
            ->withSum('items as total_qty', 'qty')
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('supplier_invoice_ref', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn (Builder $s) => $s->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($supplierId, fn (Builder $q) => $q->where('supplier_id', $supplierId))
            ->when(in_array($status, ['completed', 'voided'], true), fn (Builder $q) => $q->where('status', $status))
            ->when($dateFrom !== '', fn (Builder $q) => $q->whereDate('purchase_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $q) => $q->whereDate('purchase_date', '<=', $dateTo))
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Purchase $purchase) => [
                'id' => $purchase->id,
                'invoice_number' => $purchase->invoice_number,
                'supplier_invoice_ref' => $purchase->supplier_invoice_ref,
                'purchase_date' => $purchase->purchase_date?->format('d M Y'),
                'supplier_name' => $purchase->supplier?->name,
                'user_name' => $purchase->user?->name,
                'items_count' => (int) $purchase->items_count,
                'total_qty' => (int) ($purchase->total_qty ?? 0),
                'total_amount' => (float) $purchase->total_amount,
                'payment_method' => $purchase->payment_method->label(),
                'payment_status' => $purchase->payment_status->value,
                'payment_status_label' => $purchase->payment_status->label(),
                'status' => $purchase->status->value,
                'status_label' => $purchase->status->label(),
            ]);

        return Inertia::render('Inventory/Purchases/Index', [
            'purchases' => $purchases,
            'suppliers' => Supplier::query()
                ->select(['id', 'code', 'name'])
                ->orderBy('name')
                ->get(),
            'filters' => [
                'search' => $search,
                'supplier_id' => $supplierId,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Purchase::class);

        return Inertia::render('Inventory/Purchases/Create', [
            'today' => Carbon::today('Asia/Jakarta')->toDateString(),
            'sixMonthsDate' => Carbon::today('Asia/Jakarta')->addDays(180)->toDateString(),
            'suppliers' => Supplier::query()
                ->where('is_active', true)
                ->select(['id', 'code', 'name'])
                ->orderBy('name')
                ->get(),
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
                    'brand_name' => $p->brand?->name,
                    'has_expiry' => (bool) $p->has_expiry,
                    'buy_price' => (float) $p->buy_price,
                ])
                ->all(),
        ]);
    }

    public function store(StorePurchaseRequest $request): RedirectResponse
    {
        Gate::authorize('create', Purchase::class);

        $validated = $request->validated();

        $dto = new CreatePurchaseData(
            supplierId: (int) $validated['supplier_id'],
            userId: (int) $request->user()->id,
            purchaseDate: (string) $validated['purchase_date'],
            supplierInvoiceRef: $validated['supplier_invoice_ref'] ?? null,
            notes: $validated['notes'] ?? null,
            items: array_map(
                fn (array $item) => new PurchaseItemData(
                    productId: (int) $item['product_id'],
                    qty: (int) $item['qty'],
                    unitCost: (float) $item['unit_cost'],
                    expiredDate: $item['expired_date'] ?? null,
                    batchCode: $item['batch_code'] ?? null,
                ),
                $validated['items'],
            ),
        );

        try {
            $purchase = $this->purchaseService->create($dto);
        } catch (DomainRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('inventory.purchases.show', $purchase)
            ->with('success', "Pembelian {$purchase->invoice_number} (Tunai / Paid) berhasil dicatat dan stok batch telah ditambahkan.");
    }

    public function show(Purchase $purchase): Response
    {
        Gate::authorize('view', $purchase);

        $purchase->load([
            'supplier:id,code,name,phone,contact_person',
            'user:id,name',
            'items.product:id,sku,name,variant,has_expiry',
            'items.batch',
        ]);

        $todayWib = Carbon::today('Asia/Jakarta');

        return Inertia::render('Inventory/Purchases/Show', [
            'purchase' => [
                'id' => $purchase->id,
                'invoice_number' => $purchase->invoice_number,
                'supplier_invoice_ref' => $purchase->supplier_invoice_ref,
                'purchase_date' => $purchase->purchase_date?->format('d M Y'),
                'paid_at' => $purchase->paid_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'total_amount' => (float) $purchase->total_amount,
                'payment_method' => $purchase->payment_method->label(),
                'payment_status' => $purchase->payment_status->value,
                'payment_status_label' => $purchase->payment_status->label(),
                'status' => $purchase->status->value,
                'status_label' => $purchase->status->label(),
                'voided_at' => $purchase->voided_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'void_reason' => $purchase->void_reason,
                'notes' => $purchase->notes,
                'supplier' => $purchase->supplier ? [
                    'code' => $purchase->supplier->code,
                    'name' => $purchase->supplier->name,
                    'phone' => $purchase->supplier->phone,
                    'contact_person' => $purchase->supplier->contact_person,
                ] : null,
                'user_name' => $purchase->user?->name,
                'can_void' => $this->purchaseService->canVoid($purchase),
                'items' => $purchase->items->map(function ($item) use ($todayWib): array {
                    $batch = $item->batch;
                    $daysLeft = $batch?->expired_date
                        ? (int) $todayWib->diffInDays($batch->expired_date, false)
                        : null;

                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'sku' => $item->product?->sku,
                        'product_name' => $item->product?->name,
                        'variant' => $item->product?->variant,
                        'has_expiry' => (bool) $item->product?->has_expiry,
                        'batch_code' => $item->batch_code,
                        'expired_date' => $item->expired_date?->format('d M Y'),
                        'days_left' => $daysLeft,
                        'qty' => (int) $item->qty,
                        'qty_remaining' => $batch ? (int) $batch->qty_remaining : 0,
                        'batch_status' => $batch?->status->value,
                        'batch_status_label' => $batch?->status->label(),
                        'unit_cost' => (float) $item->unit_cost,
                        'subtotal' => (float) $item->subtotal,
                    ];
                })->all(),
            ],
        ]);
    }

    public function void(VoidPurchaseRequest $request, Purchase $purchase): RedirectResponse
    {
        Gate::authorize('void', $purchase);

        try {
            $this->purchaseService->void(
                purchase: $purchase,
                userId: (int) $request->user()->id,
                reason: (string) $request->validated('void_reason'),
            );
        } catch (DomainRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pembelian {$purchase->invoice_number} berhasil dibatalkan (Void) dan batch terkait telah dinonaktifkan.");
    }
}
