<?php

namespace App\Http\Controllers\Inventory;

use App\DTOs\CreateSaleData;
use App\DTOs\SaleItemData;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreSaleRequest;
use App\Http\Requests\Inventory\VoidSaleRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\InventoryFefoService;
use App\Services\SaleService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SaleController extends Controller
{
    public function __construct(
        private readonly SaleService $saleService,
        private readonly InventoryFefoService $fefoService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Sale::class);

        $user = $request->user();
        $canViewProfit = $user->can('reports.profit_loss.view');

        $search = trim((string) $request->string('search'));
        $customerId = $request->integer('customer_id') ?: null;
        $status = (string) $request->string('status', 'all');
        $dateFrom = trim((string) $request->string('date_from'));
        $dateTo = trim((string) $request->string('date_to'));

        $sales = Sale::query()
            ->with(['customer:id,code,name', 'user:id,name'])
            ->withCount('items')
            ->withSum('items as total_qty', 'qty')
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($customerId, fn (Builder $q) => $q->where('customer_id', $customerId))
            ->when(in_array($status, ['completed', 'voided'], true), fn (Builder $q) => $q->where('status', $status))
            ->when($dateFrom !== '', fn (Builder $q) => $q->whereDate('sale_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $q) => $q->whereDate('sale_date', '<=', $dateTo))
            ->latest('sale_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Sale $sale) use ($canViewProfit): array {
                $row = [
                    'id' => $sale->id,
                    'invoice_number' => $sale->invoice_number,
                    'sale_date' => $sale->sale_date?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                    'customer_name' => $sale->customer?->name ?? 'Pelanggan Walk-In',
                    'user_name' => $sale->user?->name,
                    'items_count' => (int) $sale->items_count,
                    'total_qty' => (int) ($sale->total_qty ?? 0),
                    'total_amount' => (float) $sale->total_amount,
                    'payment_status_label' => $sale->payment_status->label(),
                    'status' => $sale->status->value,
                    'status_label' => $sale->status->label(),
                ];

                if ($canViewProfit) {
                    $row['total_cogs'] = (float) $sale->total_cogs;
                    $row['gross_profit'] = (float) $sale->gross_profit;
                }

                return $row;
            });

        return Inertia::render('Inventory/Sales/Index', [
            'sales' => $sales,
            'canViewProfit' => $canViewProfit,
            'customers' => Customer::query()
                ->select(['id', 'code', 'name'])
                ->orderBy('name')
                ->get(),
            'filters' => [
                'search' => $search,
                'customer_id' => $customerId,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Sale::class);

        return Inertia::render('Inventory/Sales/Create', [
            'categories' => Category::query()
                ->select(['id', 'name', 'slug'])
                ->orderBy('name')
                ->get(),
            'customers' => Customer::query()
                ->where('is_active', true)
                ->select(['id', 'code', 'name', 'phone'])
                ->orderBy('name')
                ->get(),
            'products' => Product::query()
                ->with(['category:id,name', 'brand:id,name'])
                ->withSellableStock()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'sku' => $p->sku,
                    'barcode' => $p->barcode,
                    'name' => $p->name,
                    'product_type' => $p->product_type,
                    'variant' => $p->variant,
                    'category_id' => $p->category_id,
                    'category_name' => $p->category?->name,
                    'brand_name' => $p->brand?->name,
                    'has_expiry' => (bool) $p->has_expiry,
                    'sell_price' => (float) $p->sell_price,
                    'sellable_stock' => (int) ($p->sellable_stock ?? 0),
                ])
                ->all(),
        ]);
    }

    /**
     * Endpoint simulasi read-only alokasi FEFO/FIFO untuk panduan kasir mengambil barang fisik di rak.
     */
    public function previewFefo(Request $request): JsonResponse
    {
        Gate::authorize('create', Sale::class);

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $productIds = array_values(array_unique(array_column($validated['items'], 'product_id')));
        $products = Product::query()->whereIn('id', $productIds)->get()->keyBy('id');

        $allocations = [];
        foreach ($validated['items'] as $line) {
            /** @var Product|null $product */
            $product = $products->get((int) $line['product_id']);
            if (! $product) {
                continue;
            }

            $allocations[$product->id] = $this->fefoService
                ->previewAllocation($product, (int) $line['qty'])
                ->toPreviewArray();
        }

        return response()->json([
            'allocations' => $allocations,
        ]);
    }

    public function store(StoreSaleRequest $request): RedirectResponse
    {
        Gate::authorize('create', Sale::class);

        $validated = $request->validated();

        $dto = new CreateSaleData(
            customerId: ! empty($validated['customer_id']) ? (int) $validated['customer_id'] : null,
            userId: (int) $request->user()->id,
            cashReceived: (float) $validated['cash_received'],
            notes: $validated['notes'] ?? null,
            items: array_map(
                fn (array $item) => new SaleItemData(
                    productId: (int) $item['product_id'],
                    qty: (int) $item['qty'],
                ),
                $validated['items'],
            ),
        );

        try {
            $sale = $this->saleService->create($dto);
        } catch (DomainRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('inventory.sales.show', $sale)
            ->with('success', "Transaksi {$sale->invoice_number} berhasil diproses dengan metode FEFO (Tunai / Paid).");
    }

    public function show(Request $request, Sale $sale): Response
    {
        Gate::authorize('view', $sale);

        $canViewProfit = $request->user()->can('reports.profit_loss.view');

        $sale->load([
            'customer:id,code,name,phone',
            'user:id,name',
            'items.product:id,sku,name,variant,has_expiry',
            'items.batches.batch:id,batch_code,expired_date,status',
        ]);

        $saleData = [
            'id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'sale_date' => $sale->sale_date?->timezone('Asia/Jakarta')->format('d M Y H:i'),
            'paid_at' => $sale->paid_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
            'total_amount' => (float) $sale->total_amount,
            'payment_method' => $sale->payment_method->label(),
            'payment_status' => $sale->payment_status->value,
            'payment_status_label' => $sale->payment_status->label(),
            'cash_received' => (float) $sale->cash_received,
            'change_amount' => (float) $sale->change_amount,
            'status' => $sale->status->value,
            'status_label' => $sale->status->label(),
            'voided_at' => $sale->voided_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
            'void_reason' => $sale->void_reason,
            'notes' => $sale->notes,
            'customer' => $sale->customer ? [
                'code' => $sale->customer->code,
                'name' => $sale->customer->name,
                'phone' => $sale->customer->phone,
            ] : null,
            'user_name' => $sale->user?->name,
            'items' => $sale->items->map(function ($item) use ($canViewProfit): array {
                $row = [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'sku' => $item->product?->sku,
                    'product_name' => $item->product?->name,
                    'variant' => $item->product?->variant,
                    'has_expiry' => (bool) $item->product?->has_expiry,
                    'qty' => (int) $item->qty,
                    'unit_sell_price' => (float) $item->unit_sell_price,
                    'subtotal' => (float) $item->subtotal,
                    'batches' => $item->batches->map(function ($slice) use ($canViewProfit): array {
                        $batchRow = [
                            'id' => $slice->id,
                            'batch_code' => $slice->batch?->batch_code,
                            'expired_date' => $slice->batch?->expired_date?->format('d M Y'),
                            'qty_deducted' => (int) $slice->qty_deducted,
                        ];

                        if ($canViewProfit) {
                            $batchRow['unit_cost'] = (float) $slice->unit_cost;
                            $batchRow['cogs_subtotal'] = (float) $slice->cogs_subtotal;
                        }

                        return $batchRow;
                    })->all(),
                ];

                if ($canViewProfit) {
                    $row['total_cogs'] = (float) $item->total_cogs;
                    $row['gross_profit'] = round((float) $item->subtotal - (float) $item->total_cogs, 2);
                }

                return $row;
            })->all(),
        ];

        if ($canViewProfit) {
            $saleData['total_cogs'] = (float) $sale->total_cogs;
            $saleData['gross_profit'] = (float) $sale->gross_profit;
            $saleData['gross_margin_percent'] = (float) $sale->total_amount > 0
                ? round(((float) $sale->gross_profit / (float) $sale->total_amount) * 100, 2)
                : 0.0;
        }

        return Inertia::render('Inventory/Sales/Show', [
            'sale' => $saleData,
            'canViewProfit' => $canViewProfit,
        ]);
    }

    public function receiptPdf(Sale $sale): HttpResponse
    {
        Gate::authorize('view', $sale);

        $sale->load([
            'customer:id,code,name,phone',
            'user:id,name',
            'items.product:id,sku,name,variant',
        ]);

        $pdf = Pdf::loadView('pdf.sale-receipt', [
            'sale' => $sale,
            'storeName' => config('app.name', 'Predator Vape Store'),
        ])->setPaper('a5', 'portrait');

        return $pdf->stream("struk-{$sale->invoice_number}.pdf");
    }

    public function void(VoidSaleRequest $request, Sale $sale): RedirectResponse
    {
        Gate::authorize('void', $sale);

        try {
            $this->saleService->void(
                sale: $sale,
                userId: (int) $request->user()->id,
                reason: (string) $request->validated('void_reason'),
            );
        } catch (DomainRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Penjualan {$sale->invoice_number} berhasil dibatalkan (Void) dan stok telah dikembalikan ke batch asal.");
    }
}
