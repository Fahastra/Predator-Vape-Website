<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreProductRequest;
use App\Http\Requests\Master\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim((string) $request->string('search'));
        $categoryId = $request->integer('category_id') ?: null;
        $brandId = $request->integer('brand_id') ?: null;
        $expiryFilter = (string) $request->string('has_expiry', 'all');

        $products = Product::query()
            ->with(['category:id,name,slug,default_has_expiry', 'brand:id,name,slug'])
            ->withSellableStock()
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('product_type', 'like', "%{$search}%")
                        ->orWhere('variant', 'like', "%{$search}%");
                });
            })
            ->when($categoryId, fn (Builder $q) => $q->where('category_id', $categoryId))
            ->when($brandId, fn (Builder $q) => $q->where('brand_id', $brandId))
            ->when($expiryFilter === 'yes', fn (Builder $q) => $q->where('has_expiry', true))
            ->when($expiryFilter === 'no', fn (Builder $q) => $q->where('has_expiry', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Product $product) => (new ProductResource($product))->resolve());

        return Inertia::render('Master/Products/Index', [
            'products' => $products,
            'categories' => Category::query()
                ->select(['id', 'name', 'default_has_expiry'])
                ->orderBy('name')
                ->get(),
            'brands' => Brand::query()
                ->select(['id', 'name'])
                ->orderBy('name')
                ->get(),
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'has_expiry' => $expiryFilter,
            ],
        ]);
    }

    public function show(Product $product): Response
    {
        Gate::authorize('view', $product);

        $product->load(['category:id,name,slug,default_has_expiry', 'brand:id,name,slug'])
            ->loadSum('sellableBatches as sellable_stock', 'qty_remaining');

        $today = Carbon::today('Asia/Jakarta');

        $batches = $product->batches()
            ->orderByRaw('CASE WHEN expired_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expired_date')
            ->orderBy('received_at')
            ->orderBy('id')
            ->get()
            ->map(function (ProductBatch $batch) use ($today): array {
                $daysLeft = $batch->expired_date
                    ? (int) $today->diffInDays($batch->expired_date, false)
                    : null;

                return [
                    'id' => $batch->id,
                    'batch_code' => $batch->batch_code,
                    'expired_date' => $batch->expired_date?->format('Y-m-d'),
                    'expired_date_formatted' => $batch->expired_date?->format('d M Y'),
                    'days_left' => $daysLeft,
                    'qty_initial' => (int) $batch->qty_initial,
                    'qty_remaining' => (int) $batch->qty_remaining,
                    'unit_cost' => (float) $batch->unit_cost,
                    'received_at' => $batch->received_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                    'status' => $batch->status->value,
                    'status_label' => $batch->status->label(),
                    'alert_tier' => $batch->last_alert_tier->value,
                ];
            })
            ->all();

        return Inertia::render('Master/Products/Show', [
            'product' => (new ProductResource($product))->resolve(),
            'batches' => $batches,
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $product = Product::create($request->validated());

        return back()->with('success', "Produk {$product->name} ({$product->sku}) berhasil ditambahkan.");
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $data = $request->validated();

        if ((bool) $data['has_expiry'] !== (bool) $product->has_expiry && $product->hasAnyRemainingStock()) {
            return back()->with(
                'error',
                'Status kedaluwarsa (has_expiry) tidak dapat diubah selama produk masih memiliki stok batch tersisa.',
            );
        }

        $product->update($data);

        return back()->with('success', "Produk {$product->name} berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        if ($product->hasAnyRemainingStock()) {
            return back()->with(
                'error',
                'Produk tidak dapat dihapus karena masih memiliki stok tersisa di batch. Lakukan penjualan atau penyesuaian/write-off terlebih dahulu.',
            );
        }

        $name = $product->name;
        $product->delete();

        return back()->with('success', "Produk {$name} berhasil dinonaktifkan (soft delete).");
    }
}
