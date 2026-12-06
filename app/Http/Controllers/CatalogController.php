<?php

namespace App\Http\Controllers;

use App\Http\Resources\PublicProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $categorySlug = trim((string) $request->string('category'));
        $brandSlug = trim((string) $request->string('brand'));
        $availability = (string) $request->string('availability', 'all');

        $query = Product::query()
            ->with(['category:id,name,slug', 'brand:id,name,slug'])
            ->withSellableStock()
            ->where('is_active', true)
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('product_type', 'like', "%{$search}%")
                        ->orWhere('variant', 'like', "%{$search}%");
                });
            })
            ->when($categorySlug !== '', function (Builder $q) use ($categorySlug): void {
                $q->whereHas('category', fn (Builder $cat) => $cat->where('slug', $categorySlug));
            })
            ->when($brandSlug !== '', function (Builder $q) use ($brandSlug): void {
                $q->whereHas('brand', fn (Builder $b) => $b->where('slug', $brandSlug));
            })
            ->when($availability === 'in_stock', function (Builder $q): void {
                $q->whereHas('sellableBatches');
            })
            ->orderBy('name');

        $products = $query
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Product $product) => (new PublicProductResource($product))->resolve());

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'categories' => Category::query()
                ->select(['id', 'name', 'slug'])
                ->orderBy('name')
                ->get(),
            'brands' => Brand::query()
                ->select(['id', 'name', 'slug'])
                ->orderBy('name')
                ->get(),
            'filters' => [
                'search' => $search,
                'category' => $categorySlug,
                'brand' => $brandSlug,
                'availability' => $availability,
            ],
        ]);
    }

    public function show(Product $product): Response
    {
        abort_unless($product->is_active, 404);

        $product->load(['category:id,name,slug', 'brand:id,name,slug'])
            ->loadSum('sellableBatches as sellable_stock', 'qty_remaining');

        return Inertia::render('Catalog/Show', [
            'product' => (new PublicProductResource($product))->resolve(),
        ]);
    }
}
