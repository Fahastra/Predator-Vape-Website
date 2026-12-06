<?php

use App\Enums\AdjustmentReason;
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

    $this->customer = User::factory()->create();
    $this->customer->assignRole(UserRole::Customer->value);

    $liquidCat = Category::create(['name' => 'Liquid', 'slug' => 'liquid', 'default_has_expiry' => true]);
    $brand = Brand::create(['name' => 'Foom', 'slug' => 'foom']);

    $this->supplier = Supplier::create([
        'code' => 'SUP-RPT-01',
        'name' => 'PT Laporan Distributor',
        'phone' => '08123456789',
        'is_active' => true,
    ]);

    $this->liquid = Product::create([
        'sku' => 'LIQ-RPT-01',
        'category_id' => $liquidCat->id,
        'brand_id' => $brand->id,
        'name' => 'Foom Report Berry 30ml',
        'has_expiry' => true,
        'buy_price' => 75000,
        'sell_price' => 110000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);
});

it('computes exact profit and loss across multi-batch COGS, stock losses, and excludes voided sales', function (): void {
    $today = Carbon::today('Asia/Jakarta');

    // Batch A: 3 pcs @ 72.000 (exp lebih dekat)
    ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-PL-A',
        'expired_date' => $today->copy()->addMonths(2)->toDateString(),
        'qty_initial' => 3,
        'qty_remaining' => 3,
        'unit_cost' => 72000,
        'received_at' => now()->subDays(20),
        'status' => BatchStatus::Active,
    ]);

    // Batch B: 10 pcs @ 78.000
    $batchB = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-PL-B',
        'expired_date' => $today->copy()->addMonths(6)->toDateString(),
        'qty_initial' => 10,
        'qty_remaining' => 10,
        'unit_cost' => 78000,
        'received_at' => now()->subDays(10),
        'status' => BatchStatus::Active,
    ]);

    // Batch Expired: 2 pcs @ 70.000 -> akan di-write-off (-140.000)
    $batchExp = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-PL-EXP',
        'expired_date' => $today->copy()->subDays(3)->toDateString(),
        'qty_initial' => 2,
        'qty_remaining' => 2,
        'unit_cost' => 70000,
        'received_at' => now()->subMonths(12),
        'status' => BatchStatus::Expired,
    ]);

    // Penjualan #1 (Selesai): 5 botol @ 110.000 -> Revenue 550.000, COGS 372.000, Gross Profit 178.000
    $this->actingAs($this->admin)->post(route('inventory.sales.store'), [
        'cash_received' => 600000,
        'items' => [['product_id' => $this->liquid->id, 'qty' => 5]],
    ]);

    // Penjualan #2 lalu di-Void: wajib tidak masuk hitungan Laba Rugi!
    $this->actingAs($this->admin)->post(route('inventory.sales.store'), [
        'cash_received' => 300000,
        'items' => [['product_id' => $this->liquid->id, 'qty' => 2]],
    ]);
    $sale2 = Sale::query()->latest('id')->firstOrFail();
    $this->actingAs($this->admin)->post(route('inventory.sales.void', $sale2), [
        'void_reason' => 'Batal beli untuk uji eksklusi laporan',
    ]);

    // Write-Off Expired: 2 * 70.000 = 140.000
    $this->actingAs($this->admin)->post(route('inventory.adjustments.write-off'), [
        'product_batch_id' => $batchExp->id,
        'notes' => 'Pemusnahan batch kedaluwarsa',
    ]);

    // Barang Rusak: 1 * 78.000 = 78.000
    $this->actingAs($this->admin)->post(route('inventory.adjustments.store'), [
        'product_batch_id' => $batchB->id,
        'reason_type' => AdjustmentReason::Damaged->value,
        'qty' => 1,
        'notes' => 'Botol pecah saat penataan display',
    ]);

    $dateStr = $today->toDateString();

    $this->actingAs($this->manager)
        ->get(route('reports.profit-loss', ['date_from' => $dateStr, 'date_to' => $dateStr]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Reports/ProfitLoss')
            ->where('report.summary.transactions_count', 1)
            ->where('report.summary.total_revenue', 550000)
            ->where('report.summary.total_cogs', 372000)
            ->where('report.summary.gross_profit', 178000)
            ->where('report.summary.loss_expired_write_off', 140000)
            ->where('report.summary.loss_damaged', 78000)
            ->where('report.summary.total_stock_loss', 218000)
            ->where('report.summary.net_operating_profit', -40000)
            ->has('report.product_breakdown', 1)
            ->has('report.loss_events', 2)
        );
});

it('exports purchase, sales, and profit-loss reports cleanly as PDF and Excel xlsx', function (): void {
    $today = Carbon::today('Asia/Jakarta')->toDateString();

    // Buat 1 pembelian agar laporan pembelian berisi data
    $this->actingAs($this->admin)->post(route('inventory.purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => $today,
        'items' => [
            [
                'product_id' => $this->liquid->id,
                'qty' => 5,
                'unit_cost' => 75000,
                'expired_date' => Carbon::today('Asia/Jakarta')->addMonths(8)->toDateString(),
            ],
        ],
    ]);

    // Buat 1 penjualan
    $this->actingAs($this->admin)->post(route('inventory.sales.store'), [
        'cash_received' => 250000,
        'items' => [['product_id' => $this->liquid->id, 'qty' => 2]],
    ]);

    $xlsxMime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    // Admin export Pembelian & Penjualan (PDF & Excel)
    $this->actingAs($this->admin)->get(route('reports.purchases.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($this->admin)->get(route('reports.purchases.excel'))->assertOk()->assertHeader('content-type', $xlsxMime);
    $this->actingAs($this->admin)->get(route('reports.sales.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($this->admin)->get(route('reports.sales.excel'))->assertOk()->assertHeader('content-type', $xlsxMime);

    // Manager export Laba Rugi (PDF & Excel)
    $this->actingAs($this->manager)->get(route('reports.profit-loss.pdf'))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->actingAs($this->manager)->get(route('reports.profit-loss.excel'))->assertOk()->assertHeader('content-type', $xlsxMime);
});

it('strictly enforces RBAC on profit-loss, sales profit masking, and audit trail viewer', function (): void {
    // Admin melihat Laporan Penjualan TANPA HPP / Laba Kotor
    $this->actingAs($this->admin)
        ->get(route('reports.sales'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewProfit', false)
            ->missing('report.summary.total_cogs')
            ->missing('report.summary.gross_profit')
        );

    // Keputusan #3: Admin DILARANG 403 mengakses Laba Rugi & Audit Trail
    $this->actingAs($this->admin)->get(route('reports.profit-loss'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('reports.profit-loss.pdf'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('reports.profit-loss.excel'))->assertForbidden();
    $this->actingAs($this->admin)->get(route('audit.index'))->assertForbidden();

    // Customer DILARANG 403 semua laporan & audit trail
    $this->actingAs($this->customer)->get(route('reports.purchases'))->assertForbidden();
    $this->actingAs($this->customer)->get(route('reports.sales'))->assertForbidden();
    $this->actingAs($this->customer)->get(route('reports.profit-loss'))->assertForbidden();
    $this->actingAs($this->customer)->get(route('audit.index'))->assertForbidden();

    // Lakukan perubahan harga produk oleh Admin lalu audit oleh Manager di /audit-trail
    $this->actingAs($this->admin)->put(route('master.products.update', $this->liquid), [
        'sku' => $this->liquid->sku,
        'category_id' => $this->liquid->category_id,
        'brand_id' => $this->liquid->brand_id,
        'name' => $this->liquid->name,
        'has_expiry' => true,
        'buy_price' => 75000,
        'sell_price' => 125000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $this->actingAs($this->manager)
        ->get(route('audit.index', ['log_name' => 'product', 'event' => 'updated']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Audit/Index')
            ->where('logs.data.0.has_diff', true)
            ->where('logs.data.0.causer_name', $this->admin->name)
        );

    // Dashboard Manager menampilkan KPI profitabilitas & tren 7 hari
    $this->actingAs($this->manager)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewProfit', true)
            ->has('dailyTrend', 7)
            ->has('monthlyMetrics.monthly_net_profit')
        );
});
