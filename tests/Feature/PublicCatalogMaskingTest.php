<?php

use App\Enums\BatchStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

it('serves public catalog without login, masks sensitive fields, and excludes expired stock', function (): void {
    $liquidCat = Category::create(['name' => 'Liquid', 'slug' => 'liquid', 'default_has_expiry' => true]);
    $deviceCat = Category::create(['name' => 'Device', 'slug' => 'device', 'default_has_expiry' => false]);
    $brand = Brand::create(['name' => 'Foom', 'slug' => 'foom']);

    $liquid = Product::create([
        'sku' => 'LIQ-PUB-01',
        'category_id' => $liquidCat->id,
        'brand_id' => $brand->id,
        'name' => 'Foom Berry Public',
        'product_type' => 'Saltnic',
        'variant' => '30mg / 30ml',
        'has_expiry' => true,
        'buy_price' => 70000,
        'sell_price' => 110000,
        'min_stock_threshold' => 3,
        'is_active' => true,
    ]);

    $today = Carbon::today('Asia/Jakarta');

    // Batch 1: aktif & layak jual (5 pcs)
    ProductBatch::create([
        'product_id' => $liquid->id,
        'batch_code' => 'BCH-SELLABLE',
        'expired_date' => $today->copy()->addMonths(4)->toDateString(),
        'qty_initial' => 5,
        'qty_remaining' => 5,
        'unit_cost' => 70000,
        'received_at' => now(),
        'status' => BatchStatus::Active,
    ]);

    // Batch 2: expired hari ini walau status masih active (cron belum jalan) — HARUS dikecualikan!
    ProductBatch::create([
        'product_id' => $liquid->id,
        'batch_code' => 'BCH-EXPIRED-TODAY',
        'expired_date' => $today->toDateString(),
        'qty_initial' => 9,
        'qty_remaining' => 9,
        'unit_cost' => 65000,
        'received_at' => now()->subMonths(6),
        'status' => BatchStatus::Active,
    ]);

    // Produk non-aktif — tidak boleh muncul di katalog publik
    $hiddenProduct = Product::create([
        'sku' => 'DEV-HIDDEN',
        'category_id' => $deviceCat->id,
        'brand_id' => $brand->id,
        'name' => 'Produk Nonaktif',
        'has_expiry' => false,
        'buy_price' => 100000,
        'sell_price' => 150000,
        'min_stock_threshold' => 2,
        'is_active' => false,
    ]);

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->has('products.data', 1)
            ->where('products.data.0.name', 'Foom Berry Public')
            ->where('products.data.0.sellable_stock', 5)
            ->where('products.data.0.stock_status', 'available')
            ->missing('products.data.0.buy_price')
            ->missing('products.data.0.unit_cost')
            ->missing('products.data.0.batches')
            ->missing('products.data.0.expired_date')
            ->where('alerts', null)
        );

    $this->get(route('catalog.show', $liquid))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Show')
            ->where('product.sellable_stock', 5)
            ->missing('product.buy_price')
            ->missing('product.batches')
        );

    $this->get(route('catalog.show', $hiddenProduct))->assertNotFound();
});
