<?php

use App\Enums\AdjustmentReason;
use App\Enums\BatchStatus;
use App\Enums\ExpiryAlertTier;
use App\Enums\MovementType;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::Admin->value);

    $this->manager = User::factory()->create();
    $this->manager->assignRole(UserRole::Manager->value);

    $this->customer = User::factory()->create();
    $this->customer->assignRole(UserRole::Customer->value);

    $liquidCat = Category::create(['name' => 'Liquid', 'slug' => 'liquid', 'default_has_expiry' => true]);
    $deviceCat = Category::create(['name' => 'Device', 'slug' => 'device', 'default_has_expiry' => false]);
    $brand = Brand::create(['name' => 'Foom', 'slug' => 'foom']);

    $this->liquid = Product::create([
        'sku' => 'LIQ-EXP-01',
        'category_id' => $liquidCat->id,
        'brand_id' => $brand->id,
        'name' => 'Liquid Expiry Test 30ml',
        'has_expiry' => true,
        'buy_price' => 75000,
        'sell_price' => 110000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $this->device = Product::create([
        'sku' => 'DEV-NOEXP-01',
        'category_id' => $deviceCat->id,
        'brand_id' => $brand->id,
        'name' => 'Device Non-Expiring',
        'has_expiry' => false,
        'buy_price' => 220000,
        'sell_price' => 300000,
        'min_stock_threshold' => 3,
        'is_active' => true,
    ]);
});

it('runs scheduled expiry scanner with 6-month tiering, auto-expires overdue batches, prevents spam, and escalates cleanly', function (): void {
    $today = Carbon::today('Asia/Jakarta');

    $safeBatch = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-SAFE',
        'expired_date' => $today->copy()->addDays(220)->toDateString(),
        'qty_initial' => 10,
        'qty_remaining' => 10,
        'unit_cost' => 75000,
        'received_at' => now(),
        'status' => BatchStatus::Active,
    ]);

    $sixMonthBatch = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-6M',
        'expired_date' => $today->copy()->addDays(150)->toDateString(),
        'qty_initial' => 5,
        'qty_remaining' => 5,
        'unit_cost' => 75000,
        'received_at' => now(),
        'status' => BatchStatus::Active,
    ]);

    $oneMonthBatch = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-1M',
        'expired_date' => $today->copy()->addDays(20)->toDateString(),
        'qty_initial' => 4,
        'qty_remaining' => 4,
        'unit_cost' => 75000,
        'received_at' => now(),
        'status' => BatchStatus::Active,
    ]);

    $overdueBatch = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-OVERDUE',
        'expired_date' => $today->toDateString(),
        'qty_initial' => 3,
        'qty_remaining' => 3,
        'unit_cost' => 75000,
        'received_at' => now()->subMonths(6),
        'status' => BatchStatus::Active,
    ]);

    // Non-expiring batch tidak boleh disentuh scanner
    ProductBatch::create([
        'product_id' => $this->device->id,
        'batch_code' => 'BCH-DEV-NOEXP',
        'expired_date' => null,
        'qty_initial' => 5,
        'qty_remaining' => 5,
        'unit_cost' => 220000,
        'received_at' => now(),
        'status' => BatchStatus::Active,
    ]);

    // Pindai ke-1: 3 batch masuk horizon (6M, 1M, Overdue) -> masing-masing kirim ke Admin & Manager (3 notifikasi/user)
    $this->artisan('inventory:check-expiring-batches')->assertSuccessful();

    expect($safeBatch->fresh()->last_alert_tier)->toBe(ExpiryAlertTier::None)
        ->and($sixMonthBatch->fresh()->last_alert_tier)->toBe(ExpiryAlertTier::SixMonths)
        ->and($oneMonthBatch->fresh()->last_alert_tier)->toBe(ExpiryAlertTier::OneMonth)
        ->and($overdueBatch->fresh()->last_alert_tier)->toBe(ExpiryAlertTier::Expired)
        ->and($overdueBatch->fresh()->status)->toBe(BatchStatus::Expired)
        ->and($this->admin->unreadNotifications()->count())->toBe(3)
        ->and($this->manager->unreadNotifications()->count())->toBe(3)
        ->and($this->customer->notifications()->count())->toBe(0);

    // Pindai ke-2 di hari yang sama: anti-spam wajib 0 notifikasi tambahan!
    $this->artisan('inventory:check-expiring-batches')->assertSuccessful();

    expect($this->admin->unreadNotifications()->count())->toBe(3)
        ->and($this->manager->unreadNotifications()->count())->toBe(3);

    // Maju 70 hari:
    // - BCH-6M (150 - 70 = 80 hari) naik ke tier 3_months (+1 notif)
    // - BCH-1M (20 - 70 = -50 hari) naik ke tier expired & status jadi expired (+1 notif)
    // - BCH-SAFE (220 - 70 = 150 hari) masuk tier 6_months (+1 notif)
    $this->travel(70)->days();
    $this->artisan('inventory:check-expiring-batches')->assertSuccessful();

    expect($sixMonthBatch->fresh()->last_alert_tier)->toBe(ExpiryAlertTier::ThreeMonths)
        ->and($oneMonthBatch->fresh()->status)->toBe(BatchStatus::Expired)
        ->and($safeBatch->fresh()->last_alert_tier)->toBe(ExpiryAlertTier::SixMonths)
        ->and($this->admin->unreadNotifications()->count())->toBe(6)
        ->and($this->manager->unreadNotifications()->count())->toBe(6);

    // Manager dapat menandai notifikasi dibaca
    $firstNotif = $this->manager->unreadNotifications()->firstOrFail();
    $this->actingAs($this->manager)
        ->post(route('inventory.notifications.read', $firstNotif->id))
        ->assertRedirect();
    expect($this->manager->unreadNotifications()->count())->toBe(5);

    $this->actingAs($this->manager)
        ->post(route('inventory.notifications.read-all'))
        ->assertRedirect();
    expect($this->manager->unreadNotifications()->count())->toBe(0);
});

it('records stock opname surplus, deficit, damaged adjustments and expired write-off with accurate cost impact', function (): void {
    $today = Carbon::today('Asia/Jakarta');

    $activeBatch = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-OPN-01',
        'expired_date' => $today->copy()->addMonths(8)->toDateString(),
        'qty_initial' => 5,
        'qty_remaining' => 5,
        'unit_cost' => 70000,
        'received_at' => now(),
        'status' => BatchStatus::Active,
    ]);

    $expiredBatch = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-WO-01',
        'expired_date' => $today->copy()->subDays(2)->toDateString(),
        'qty_initial' => 4,
        'qty_remaining' => 4,
        'unit_cost' => 75000,
        'received_at' => now()->subMonths(12),
        'status' => BatchStatus::Expired,
    ]);

    // 1. Opname Surplus +3 (memastikan qty_initial ikut naik ke 8 agar tetap valid CHECK qty_remaining <= qty_initial)
    $this->actingAs($this->admin)
        ->post(route('inventory.adjustments.store'), [
            'product_batch_id' => $activeBatch->id,
            'reason_type' => AdjustmentReason::OpnameSurplus->value,
            'qty' => 3,
            'notes' => 'Ditemukan 3 botol terselip di gudang belakang',
        ])
        ->assertSessionHas('success');

    expect($activeBatch->fresh()->qty_remaining)->toBe(8)
        ->and($activeBatch->fresh()->qty_initial)->toBe(8);

    // 2. Opname Deficit -2 (dampak biaya negatif -140.000)
    $this->actingAs($this->admin)
        ->post(route('inventory.adjustments.store'), [
            'product_batch_id' => $activeBatch->id,
            'reason_type' => AdjustmentReason::OpnameDeficit->value,
            'qty' => 2,
            'notes' => 'Selisih kurang hitung fisik opname bulanan',
        ])
        ->assertSessionHas('success');

    $deficitAdj = StockAdjustment::query()->where('reason_type', AdjustmentReason::OpnameDeficit->value)->firstOrFail();
    expect($activeBatch->fresh()->qty_remaining)->toBe(6)
        ->and($deficitAdj->qty_adjusted)->toBe(-2)
        ->and((float) $deficitAdj->cost_impact)->toBe(-140000.0);

    // 3. Barang Rusak -6 (menghabiskan batch -> status depleted)
    $this->actingAs($this->admin)
        ->post(route('inventory.adjustments.store'), [
            'product_batch_id' => $activeBatch->id,
            'reason_type' => AdjustmentReason::Damaged->value,
            'qty' => 6,
            'notes' => 'Dus jatuh saat penataan rak, botol pecah',
        ])
        ->assertSessionHas('success');

    expect($activeBatch->fresh()->qty_remaining)->toBe(0)
        ->and($activeBatch->fresh()->status)->toBe(BatchStatus::Depleted);

    // 4. Expired Write-Off pada batch kedaluwarsa (4 * 75.000 = kerugian -300.000)
    $this->actingAs($this->admin)
        ->post(route('inventory.adjustments.write-off'), [
            'product_batch_id' => $expiredBatch->id,
            'notes' => 'Pemusnahan fisik 4 botol liquid kedaluwarsa',
        ])
        ->assertSessionHas('success');

    $writeOffAdj = StockAdjustment::query()->where('reason_type', AdjustmentReason::ExpiredWriteOff->value)->firstOrFail();

    expect($expiredBatch->fresh()->qty_remaining)->toBe(0)
        ->and($expiredBatch->fresh()->status)->toBe(BatchStatus::WrittenOff)
        ->and($writeOffAdj->qty_adjusted)->toBe(-4)
        ->and((float) $writeOffAdj->cost_impact)->toBe(-300000.0)
        ->and(StockMovement::query()->where('type', MovementType::ExpiredWriteOff->value)->where('product_batch_id', $expiredBatch->id)->exists())->toBeTrue();

    // 5. Blokir Expired Write-Off pada batch yang BELUM kedaluwarsa
    $validBatch = ProductBatch::create([
        'product_id' => $this->liquid->id,
        'batch_code' => 'BCH-NOT-EXP',
        'expired_date' => $today->copy()->addMonths(4)->toDateString(),
        'qty_initial' => 5,
        'qty_remaining' => 5,
        'unit_cost' => 75000,
        'received_at' => now(),
        'status' => BatchStatus::Active,
    ]);

    $this->actingAs($this->admin)
        ->post(route('inventory.adjustments.write-off'), [
            'product_batch_id' => $validBatch->id,
            'notes' => 'Coba write-off batch masih layak jual',
        ])
        ->assertSessionHas('error');

    expect($validBatch->fresh()->status)->toBe(BatchStatus::Active)
        ->and($validBatch->fresh()->qty_remaining)->toBe(5);
});

it('enforces RBAC on expiry monitoring and stock adjustment routes', function (): void {
    $this->actingAs($this->manager)->get(route('inventory.expiry.index'))->assertOk();
    $this->actingAs($this->manager)->get(route('inventory.adjustments.index'))->assertOk();

    // Manager tidak boleh pindai manual, buat adjustment, atau write-off
    $this->actingAs($this->manager)->post(route('inventory.expiry.scan'))->assertForbidden();
    $this->actingAs($this->manager)->post(route('inventory.adjustments.store'), [])->assertForbidden();
    $this->actingAs($this->manager)->post(route('inventory.adjustments.write-off'), [])->assertForbidden();

    // Customer dilarang semua rute
    $this->actingAs($this->customer)->get(route('inventory.expiry.index'))->assertForbidden();
    $this->actingAs($this->customer)->get(route('inventory.adjustments.index'))->assertForbidden();
});
