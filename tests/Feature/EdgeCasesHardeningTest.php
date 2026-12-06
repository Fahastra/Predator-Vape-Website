<?php

use App\Enums\BatchStatus;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::Admin->value);

    $this->manager = User::factory()->create();
    $this->manager->assignRole(UserRole::Manager->value);

    $this->podCategory = Category::create([
        'name' => 'Pod',
        'slug' => 'pod',
        'default_has_expiry' => false,
    ]);

    $this->brand = Brand::create(['name' => 'Relx', 'slug' => 'relx']);

    $this->supplier = Supplier::create([
        'code' => 'SUP-HARD-01',
        'name' => 'PT Hardening Supplier',
        'phone' => '08123456789',
        'is_active' => true,
    ]);
});

it('preserves historical sale and profit-loss snapshots when master product prices change later (Edge Case #9)', function (): void {
    $today = Carbon::today('Asia/Jakarta');

    $product = Product::create([
        'sku' => 'POD-SNAP-01',
        'category_id' => $this->podCategory->id,
        'brand_id' => $this->brand->id,
        'name' => 'Relx Pod Menthol',
        'has_expiry' => true,
        'buy_price' => 40000,
        'sell_price' => 60000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);

    ProductBatch::create([
        'product_id' => $product->id,
        'batch_code' => 'BCH-SNAP-01',
        'expired_date' => $today->copy()->addMonths(8)->toDateString(),
        'qty_initial' => 10,
        'qty_remaining' => 10,
        'unit_cost' => 40000,
        'received_at' => now()->subDays(5),
        'status' => BatchStatus::Active,
    ]);

    // Jual 2 pcs @ Rp 60.000 (HPP 80.000, Profit 40.000)
    $this->actingAs($this->admin)->post(route('inventory.sales.store'), [
        'cash_received' => 150000,
        'items' => [['product_id' => $product->id, 'qty' => 2]],
    ]);

    // Ubah harga jual & harga beli di Master Produk hari ini
    $this->actingAs($this->admin)->put(route('master.products.update', $product), [
        'sku' => $product->sku,
        'category_id' => $product->category_id,
        'brand_id' => $product->brand_id,
        'name' => $product->name,
        'has_expiry' => true,
        'buy_price' => 52000,
        'sell_price' => 85000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ])->assertSessionHas('success');

    $sale = Sale::query()->firstOrFail();

    expect((float) $sale->total_amount)->toBe(120000.0)
        ->and((float) $sale->total_cogs)->toBe(80000.0)
        ->and((float) $sale->gross_profit)->toBe(40000.0);

    // Laporan Laba Rugi tetap menampilkan angka historis 120.000 / 80.000 / 40.000
    $this->actingAs($this->manager)
        ->get(route('reports.profit-loss', ['date_from' => $today->toDateString(), 'date_to' => $today->toDateString()]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('report.summary.total_revenue', 120000)
            ->where('report.summary.total_cogs', 80000)
            ->where('report.summary.gross_profit', 40000)
        );
});

it('handles expiring prefilled pod and non-expiring empty pod independently within the same category (Edge Case #3)', function (): void {
    $today = Carbon::today('Asia/Jakarta');

    $prefilledPod = Product::create([
        'sku' => 'POD-PREFILLED',
        'category_id' => $this->podCategory->id,
        'brand_id' => $this->brand->id,
        'name' => 'Relx Prefilled Pod',
        'has_expiry' => true, // override kategori Pod (default false)
        'buy_price' => 38000,
        'sell_price' => 55000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $emptyPod = Product::create([
        'sku' => 'POD-EMPTY',
        'category_id' => $this->podCategory->id,
        'brand_id' => $this->brand->id,
        'name' => 'Relx Empty Refillable Pod',
        'has_expiry' => false,
        'buy_price' => 25000,
        'sell_price' => 40000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);

    // Prefilled Pod tanpa expired_date wajib gagal validasi
    $this->actingAs($this->admin)->post(route('inventory.purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => $today->toDateString(),
        'items' => [
            ['product_id' => $prefilledPod->id, 'qty' => 5, 'unit_cost' => 38000, 'expired_date' => null],
        ],
    ])->assertSessionHasErrors('items.0.expired_date');

    // Pembelian gabungan Prefilled (punya expired) + Empty (tanpa expired) berhasil sekaligus
    $this->actingAs($this->admin)->post(route('inventory.purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => $today->toDateString(),
        'items' => [
            [
                'product_id' => $prefilledPod->id,
                'qty' => 5,
                'unit_cost' => 38000,
                'expired_date' => $today->copy()->addMonths(7)->toDateString(),
            ],
            [
                'product_id' => $emptyPod->id,
                'qty' => 5,
                'unit_cost' => 25000,
                'expired_date' => null,
            ],
        ],
    ])->assertRedirect();

    expect(ProductBatch::query()->where('product_id', $prefilledPod->id)->firstOrFail()->expired_date)->not->toBeNull()
        ->and(ProductBatch::query()->where('product_id', $emptyPod->id)->firstOrFail()->expired_date)->toBeNull();
});

it('merges duplicate cart items safely and rolls back completely when cash received is insufficient', function (): void {
    $product = Product::create([
        'sku' => 'POD-ROLLBACK',
        'category_id' => $this->podCategory->id,
        'brand_id' => $this->brand->id,
        'name' => 'Pod Rollback Test',
        'has_expiry' => false,
        'buy_price' => 30000,
        'sell_price' => 50000,
        'min_stock_threshold' => 2,
        'is_active' => true,
    ]);

    $batch = ProductBatch::create([
        'product_id' => $product->id,
        'batch_code' => 'BCH-RB-01',
        'expired_date' => null,
        'qty_initial' => 5,
        'qty_remaining' => 5,
        'unit_cost' => 30000,
        'received_at' => now(),
        'status' => BatchStatus::Active,
    ]);

    // Uang tunai kurang dari total (3 * 50.000 = 150.000, bayar 100.000) -> wajib rollback penuh
    $this->actingAs($this->admin)->post(route('inventory.sales.store'), [
        'cash_received' => 100000,
        'items' => [
            ['product_id' => $product->id, 'qty' => 1],
            ['product_id' => $product->id, 'qty' => 2],
        ],
    ])->assertSessionHas('error');

    expect(Sale::query()->count())->toBe(0)
        ->and($batch->fresh()->qty_remaining)->toBe(5);

    // Bayar cukup 200.000 untuk item duplikat (1 + 2 = 3 pcs) -> digabung menjadi 1 sale_item qty 3
    $this->actingAs($this->admin)->post(route('inventory.sales.store'), [
        'cash_received' => 200000,
        'items' => [
            ['product_id' => $product->id, 'qty' => 1],
            ['product_id' => $product->id, 'qty' => 2],
        ],
    ])->assertRedirect();

    $sale = Sale::query()->firstOrFail();
    expect((float) $sale->total_amount)->toBe(150000.0)
        ->and((float) $sale->change_amount)->toBe(50000.0)
        ->and($sale->items()->count())->toBe(1)
        ->and($sale->items()->firstOrFail()->qty)->toBe(3)
        ->and($batch->fresh()->qty_remaining)->toBe(2);
});

it('attaches HTTP security headers and renders branded Inertia error pages for forbidden routes', function (): void {
    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $this->actingAs($this->admin)
        ->get(route('reports.profit-loss'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Errors/Error')
            ->where('status', 403)
        );
});
