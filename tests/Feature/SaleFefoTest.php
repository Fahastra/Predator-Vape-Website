<?php

use App\Enums\BatchStatus;
use App\Enums\MovementType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\SaleItemBatch;
use App\Models\StockMovement;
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

    $this->customerUser = User::factory()->create();
    $this->customerUser->assignRole(UserRole::Customer->value);

    $this->customer = Customer::create([
        'user_id' => $this->customerUser->id,
        'code' => 'CUST-FEFO-01',
        'name' => 'Raka Vaper',
        'phone' => '081234567890',
        'email' => $this->customerUser->email,
        'is_active' => true,
    ]);

    $liquidCat = Category::create(['name' => 'Liquid', 'slug' => 'liquid', 'default_has_expiry' => true]);
    $deviceCat = Category::create(['name' => 'Device', 'slug' => 'device', 'default_has_expiry' => false]);
    $brand = Brand::create(['name' => 'Foom', 'slug' => 'foom']);

    $this->liquid = Product::create([
        'sku' => 'LIQ-FEFO-01',
        'category_id' => $liquidCat->id,
        'brand_id' => $brand->id,
        'name' => 'Foom Iced Berry 30ml',
        'has_expiry' => true,
        'buy_price' => 78000,
        'sell_price' => 110000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $this->device = Product::create([
        'sku' => 'DEV-FIFO-01',
        'category_id' => $deviceCat->id,
        'brand_id' => $brand->id,
        'name' => 'Oxva Xlim Pro 2',
        'has_expiry' => false,
        'buy_price' => 240000,
        'sell_price' => 310000,
        'min_stock_threshold' => 2,
        'is_active' => true,
    ]);
});

it('executes FEFO multi-batch split prioritizing earliest expired_date even if received later, and computes exact actual batch COGS', function (): void {
    $today = Carbon::today('Asia/Jakarta');

    // Batch B: datang LEBIH LAMA (30 hari lalu), tapi expired LEBIH JAUH (6 bulan lagi), modal Rp 78.000
    $batchLaterExpiry = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-LATER-EXP',
        'expired_date' => $today->copy()->addMonths(6)->toDateString(),
        'qty_initial' => 10,
        'qty_remaining' => 10,
        'unit_cost' => 78000,
        'received_at' => now()->subDays(30),
        'status' => BatchStatus::Active,
    ]);

    // Batch A: datang BARU (2 hari lalu), tapi expired LEBIH DEKAT (2 bulan lagi), modal Rp 72.000 (Edge Case #5!)
    $batchEarlierExpiry = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-EARLIER-EXP',
        'expired_date' => $today->copy()->addMonths(2)->toDateString(),
        'qty_initial' => 3,
        'qty_remaining' => 3,
        'unit_cost' => 72000,
        'received_at' => now()->subDays(2),
        'status' => BatchStatus::Active,
    ]);

    // Tahap 1: Live FEFO preview untuk 5 botol wajib pecah 3 (BCH-EARLIER-EXP) + 2 (BCH-LATER-EXP)
    $this->actingAs($this->admin)
        ->postJson(route('inventory.sales.preview-fefo'), [
            'items' => [['product_id' => $this->liquid->id, 'qty' => 5]],
        ])
        ->assertOk()
        ->assertJsonPath("allocations.{$this->liquid->id}.method", 'FEFO')
        ->assertJsonPath("allocations.{$this->liquid->id}.is_multi_batch", true)
        ->assertJsonPath("allocations.{$this->liquid->id}.slices.0.batch_code", 'BCH-EARLIER-EXP')
        ->assertJsonPath("allocations.{$this->liquid->id}.slices.0.qty_deducted", 3)
        ->assertJsonPath("allocations.{$this->liquid->id}.slices.1.batch_code", 'BCH-LATER-EXP')
        ->assertJsonPath("allocations.{$this->liquid->id}.slices.1.qty_deducted", 2);

    // Tahap 2: Eksekusi Penjualan Tunai (Cash = Rp 600.000, Total = 5 * Rp 110.000 = Rp 550.000)
    $response = $this->actingAs($this->admin)->post(route('inventory.sales.store'), [
        'customer_id' => $this->customer->id,
        'cash_received' => 600000,
        'notes' => 'Beli 5 botol saltnic',
        'items' => [['product_id' => $this->liquid->id, 'qty' => 5]],
    ]);

    $sale = Sale::query()->firstOrFail();
    $response->assertRedirect(route('inventory.sales.show', $sale));

    // Verifikasi hasil finansial persis simulasi PRD Section 5.3:
    // Revenue = 550.000, COGS = (3 * 72.000) + (2 * 78.000) = 216.000 + 156.000 = 372.000, Gross Profit = 178.000
    expect($sale->invoice_number)->toStartWith('INV-')
        ->and((float) $sale->total_amount)->toBe(550000.0)
        ->and((float) $sale->total_cogs)->toBe(372000.0)
        ->and((float) $sale->gross_profit)->toBe(178000.0)
        ->and((float) $sale->cash_received)->toBe(600000.0)
        ->and((float) $sale->change_amount)->toBe(50000.0)
        ->and($sale->payment_method)->toBe(PaymentMethod::Cash)
        ->and($sale->payment_status)->toBe(PaymentStatus::Paid)
        ->and($sale->status)->toBe(TransactionStatus::Completed)
        ->and($sale->items()->count())->toBe(1) // 1 baris rapi di struk
        ->and(SaleItemBatch::query()->count())->toBe(2); // 2 baris audit alokasi batch

    // Verifikasi status & sisa batch
    expect($batchEarlierExpiry->fresh()->qty_remaining)->toBe(0)
        ->and($batchEarlierExpiry->fresh()->status)->toBe(BatchStatus::Depleted)
        ->and($batchLaterExpiry->fresh()->qty_remaining)->toBe(8)
        ->and($batchLaterExpiry->fresh()->status)->toBe(BatchStatus::Active)
        ->and(StockMovement::query()->where('type', MovementType::SaleOut->value)->count())->toBe(2);
});

it('hard-blocks selling expired batches even if status is still active and rolls back cleanly', function (): void {
    $today = Carbon::today('Asia/Jakarta');

    // Batch expired hari ini namun cron belum sempat mengubah statusnya
    $expiredBatch = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-EXP-TODAY',
        'expired_date' => $today->toDateString(),
        'qty_initial' => 10,
        'qty_remaining' => 10,
        'unit_cost' => 70000,
        'received_at' => now()->subMonths(6),
        'status' => BatchStatus::Active,
    ]);

    // Hanya 2 pcs layak jual
    $validBatch = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-VALID-2',
        'expired_date' => $today->copy()->addMonths(5)->toDateString(),
        'qty_initial' => 2,
        'qty_remaining' => 2,
        'unit_cost' => 75000,
        'received_at' => now()->subDays(5),
        'status' => BatchStatus::Active,
    ]);

    // Mencoba menjual 3 pcs -> harus ditolak karena hanya 2 pcs yang layak jual!
    $this->actingAs($this->admin)
        ->post(route('inventory.sales.store'), [
            'cash_received' => 500000,
            'items' => [['product_id' => $this->liquid->id, 'qty' => 3]],
        ])
        ->assertSessionHas('error');

    expect(Sale::query()->count())->toBe(0)
        ->and($expiredBatch->fresh()->qty_remaining)->toBe(10)
        ->and($validBatch->fresh()->qty_remaining)->toBe(2);
});

it('deducts non-expiring products using FIFO order and calculates exact COGS', function (): void {
    $batchOld = ProductBatch::create([
        'product_id' => $this->device->id,
        'batch_code' => 'BCH-DEV-OLD',
        'expired_date' => null,
        'qty_initial' => 2,
        'qty_remaining' => 2,
        'unit_cost' => 220000,
        'received_at' => now()->subDays(20),
        'status' => BatchStatus::Active,
    ]);

    $batchNew = ProductBatch::create([
        'product_id' => $this->device->id,
        'batch_code' => 'BCH-DEV-NEW',
        'expired_date' => null,
        'qty_initial' => 5,
        'qty_remaining' => 5,
        'unit_cost' => 240000,
        'received_at' => now()->subDays(2),
        'status' => BatchStatus::Active,
    ]);

    $this->actingAs($this->admin)
        ->post(route('inventory.sales.store'), [
            'cash_received' => 1000000,
            'items' => [['product_id' => $this->device->id, 'qty' => 3]],
        ])
        ->assertRedirect();

    $sale = Sale::query()->firstOrFail();

    // Revenue = 3 * 310.000 = 930.000; COGS = (2 * 220.000) + (1 * 240.000) = 680.000; Profit = 250.000
    expect((float) $sale->total_amount)->toBe(930000.0)
        ->and((float) $sale->total_cogs)->toBe(680000.0)
        ->and((float) $sale->gross_profit)->toBe(250000.0)
        ->and($batchOld->fresh()->qty_remaining)->toBe(0)
        ->and($batchOld->fresh()->status)->toBe(BatchStatus::Depleted)
        ->and($batchNew->fresh()->qty_remaining)->toBe(4);
});

it('voids a sale restoring exact original batches and locks batch as expired if expiry passed before void', function (): void {
    $today = Carbon::today('Asia/Jakarta');

    $batchA = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-VOID-A',
        'expired_date' => $today->copy()->addDays(2)->toDateString(),
        'qty_initial' => 2,
        'qty_remaining' => 2,
        'unit_cost' => 70000,
        'received_at' => now()->subDays(10),
        'status' => BatchStatus::Active,
    ]);

    $batchB = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-VOID-B',
        'expired_date' => $today->copy()->addMonths(4)->toDateString(),
        'qty_initial' => 5,
        'qty_remaining' => 5,
        'unit_cost' => 75000,
        'received_at' => now()->subDays(5),
        'status' => BatchStatus::Active,
    ]);

    $this->actingAs($this->admin)->post(route('inventory.sales.store'), [
        'cash_received' => 500000,
        'items' => [['product_id' => $this->liquid->id, 'qty' => 4]],
    ]);

    $sale = Sale::query()->firstOrFail();
    expect($batchA->fresh()->status)->toBe(BatchStatus::Depleted)
        ->and($batchB->fresh()->qty_remaining)->toBe(3);

    // Simulasikan waktu maju 3 hari sehingga Batch A sudah melewati expired_date saat Void!
    $this->travel(3)->days();

    $this->actingAs($this->admin)
        ->post(route('inventory.sales.void', $sale), [
            'void_reason' => 'Pelanggan membatalkan transaksi karena salah varian',
        ])
        ->assertSessionHas('success');

    // Batch A kembali 2 pcs NAMUN statusnya wajib Expired (Edge Case #7)!
    // Batch B kembali 5 pcs dan statusnya tetap Active!
    expect($sale->fresh()->status)->toBe(TransactionStatus::Voided)
        ->and($batchA->fresh()->qty_remaining)->toBe(2)
        ->and($batchA->fresh()->status)->toBe(BatchStatus::Expired)
        ->and($batchB->fresh()->qty_remaining)->toBe(5)
        ->and($batchB->fresh()->status)->toBe(BatchStatus::Active)
        ->and(StockMovement::query()->where('type', MovementType::SaleVoidIn->value)->count())->toBe(2);
});

it('streams PDF receipt, hides COGS/profit from admin, shows them to manager, and enforces RBAC', function (): void {
    ProductBatch::create([
        'product_id' => $this->device->id,
        'batch_code' => 'BCH-PDF-01',
        'expired_date' => null,
        'qty_initial' => 5,
        'qty_remaining' => 5,
        'unit_cost' => 230000,
        'received_at' => now()->subDays(5),
        'status' => BatchStatus::Active,
    ]);

    $this->actingAs($this->admin)->post(route('inventory.sales.store'), [
        'customer_id' => $this->customer->id,
        'cash_received' => 350000,
        'items' => [['product_id' => $this->device->id, 'qty' => 1]],
    ]);

    $sale = Sale::query()->firstOrFail();

    // Admin dapat cetak struk PDF & lihat detail TANPA field total_cogs / gross_profit
    $this->actingAs($this->admin)
        ->get(route('inventory.sales.receipt', $sale))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($this->admin)
        ->get(route('inventory.sales.show', $sale))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewProfit', false)
            ->missing('sale.total_cogs')
            ->missing('sale.gross_profit')
        );

    // Manager dapat lihat detail DENGAN total_cogs & gross_profit, cetak PDF, namun 403 untuk kasir/store/void
    $this->actingAs($this->manager)
        ->get(route('inventory.sales.show', $sale))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewProfit', true)
            ->where('sale.total_cogs', 230000)
            ->where('sale.gross_profit', 80000)
        );

    $this->actingAs($this->manager)->get(route('inventory.sales.create'))->assertForbidden();
    $this->actingAs($this->manager)->post(route('inventory.sales.store'), [])->assertForbidden();
    $this->actingAs($this->manager)->post(route('inventory.sales.void', $sale), ['void_reason' => 'Tidak boleh'])->assertForbidden();

    // Pelanggan diblokir 403 dari rute penjualan namun melihat transaksinya di profil pelanggan
    $this->actingAs($this->customerUser)->get(route('inventory.sales.index'))->assertForbidden();
    $this->actingAs($this->customerUser)
        ->get(route('customer.profile'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('recentSales', 1)
            ->where('recentSales.0.invoice_number', $sale->invoice_number)
        );
});
