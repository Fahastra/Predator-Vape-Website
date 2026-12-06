<?php

use App\Enums\AdjustmentReason;
use App\Enums\BatchStatus;
use App\Enums\ExpiryAlertTier;
use App\Enums\MovementType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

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

    $this->supplier = Supplier::create([
        'code' => 'SUP-TEST-01',
        'name' => 'PT Distributor Vapor',
        'phone' => '08123456789',
        'is_active' => true,
    ]);

    $this->liquid = Product::create([
        'sku' => 'LIQ-TEST-01',
        'category_id' => $liquidCat->id,
        'brand_id' => $brand->id,
        'name' => 'Liquid Berry 30ml',
        'has_expiry' => true,
        'buy_price' => 65000,
        'sell_price' => 110000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $this->device = Product::create([
        'sku' => 'DEV-TEST-01',
        'category_id' => $deviceCat->id,
        'brand_id' => $brand->id,
        'name' => 'Pod Device X',
        'has_expiry' => false,
        'buy_price' => 200000,
        'sell_price' => 280000,
        'min_stock_threshold' => 3,
        'is_active' => true,
    ]);
});

it('records a cash paid purchase, auto-generates FEFO and FIFO batches, logs movements, and updates reference buy_price', function (): void {
    $today = Carbon::today('Asia/Jakarta');
    $expiryDate = $today->copy()->addDays(120)->toDateString();

    $response = $this->actingAs($this->admin)->post(route('inventory.purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => $today->toDateString(),
        'supplier_invoice_ref' => 'SUP-INV-99',
        'notes' => 'Restock mingguan',
        'items' => [
            [
                'product_id' => $this->liquid->id,
                'qty' => 10,
                'unit_cost' => 72000,
                'expired_date' => $expiryDate,
                'batch_code' => null,
            ],
            [
                'product_id' => $this->device->id,
                'qty' => 3,
                'unit_cost' => 230000,
                'expired_date' => $expiryDate, // harus dipaksa NULL karena has_expiry = false
                'batch_code' => null,
            ],
        ],
    ]);

    $purchase = Purchase::query()->firstOrFail();
    $response->assertRedirect(route('inventory.purchases.show', $purchase));

    expect($purchase->invoice_number)->toStartWith('PO-')
        ->and((float) $purchase->total_amount)->toBe(1410000.0)
        ->and($purchase->payment_method)->toBe(PaymentMethod::Cash)
        ->and($purchase->payment_status)->toBe(PaymentStatus::Paid)
        ->and($purchase->status)->toBe(TransactionStatus::Completed)
        ->and($purchase->items()->count())->toBe(2);

    $liquidBatch = ProductBatch::query()->where('product_id', $this->liquid->id)->firstOrFail();
    $deviceBatch = ProductBatch::query()->where('product_id', $this->device->id)->firstOrFail();

    expect($liquidBatch->batch_code)->toStartWith('BCH-')
        ->and($liquidBatch->expired_date?->toDateString())->toBe($expiryDate)
        ->and($liquidBatch->qty_initial)->toBe(10)
        ->and($liquidBatch->qty_remaining)->toBe(10)
        ->and((float) $liquidBatch->unit_cost)->toBe(72000.0)
        ->and($liquidBatch->status)->toBe(BatchStatus::Active)
        ->and($liquidBatch->last_alert_tier)->toBe(ExpiryAlertTier::SixMonths);

    expect($deviceBatch->batch_code)->not->toBe($liquidBatch->batch_code)
        ->and($deviceBatch->expired_date)->toBeNull()
        ->and($deviceBatch->qty_initial)->toBe(3)
        ->and($deviceBatch->qty_remaining)->toBe(3)
        ->and($deviceBatch->last_alert_tier)->toBe(ExpiryAlertTier::None);

    expect(StockMovement::query()->where('type', MovementType::PurchaseIn->value)->count())->toBe(2)
        ->and((float) $this->liquid->fresh()->buy_price)->toBe(72000.0)
        ->and((float) $this->device->fresh()->buy_price)->toBe(230000.0)
        ->and(Activity::query()->where('log_name', 'purchase')->where('subject_id', $purchase->id)->exists())->toBeTrue();
});

it('rejects purchase when expiring product lacks expired_date or uses today/past date', function (): void {
    $today = Carbon::today('Asia/Jakarta');

    // Missing expired_date
    $this->actingAs($this->admin)->post(route('inventory.purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => $today->toDateString(),
        'items' => [
            [
                'product_id' => $this->liquid->id,
                'qty' => 5,
                'unit_cost' => 70000,
                'expired_date' => null,
            ],
        ],
    ])->assertSessionHasErrors('items.0.expired_date');

    // Expired date <= today
    $this->actingAs($this->admin)->post(route('inventory.purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => $today->toDateString(),
        'items' => [
            [
                'product_id' => $this->liquid->id,
                'qty' => 5,
                'unit_cost' => 70000,
                'expired_date' => $today->toDateString(),
            ],
        ],
    ])->assertSessionHasErrors('items.0.expired_date');

    expect(Purchase::query()->count())->toBe(0);
});

it('allows voiding untouched purchase and blocks voiding when batch is partially consumed', function (): void {
    $today = Carbon::today('Asia/Jakarta');
    $expiry = $today->copy()->addMonths(8)->toDateString();

    // Purchase 1: untouched -> boleh void
    $this->actingAs($this->admin)->post(route('inventory.purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => $today->toDateString(),
        'items' => [
            [
                'product_id' => $this->liquid->id,
                'qty' => 6,
                'unit_cost' => 70000,
                'expired_date' => $expiry,
            ],
        ],
    ]);

    $purchase1 = Purchase::query()->latest('id')->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('inventory.purchases.void', $purchase1), [
            'void_reason' => 'Salah input harga modal dari faktur supplier',
        ])
        ->assertSessionHas('success');

    $purchase1->refresh();
    $batch1 = $purchase1->items()->firstOrFail()->batch;

    expect($purchase1->status)->toBe(TransactionStatus::Voided)
        ->and($purchase1->void_reason)->toBe('Salah input harga modal dari faktur supplier')
        ->and($batch1->status)->toBe(BatchStatus::Voided)
        ->and($batch1->qty_remaining)->toBe(0)
        ->and(StockMovement::query()->where('type', MovementType::PurchaseVoidOut->value)->where('product_batch_id', $batch1->id)->exists())->toBeTrue();

    // Purchase 2: sebagian terjual (qty_remaining < qty_initial) -> wajib ditolak!
    $this->actingAs($this->admin)->post(route('inventory.purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => $today->toDateString(),
        'items' => [
            [
                'product_id' => $this->liquid->id,
                'qty' => 8,
                'unit_cost' => 70000,
                'expired_date' => $expiry,
            ],
        ],
    ]);

    $purchase2 = Purchase::query()->latest('id')->firstOrFail();
    $batch2 = $purchase2->items()->firstOrFail()->batch;
    $batch2->update(['qty_remaining' => 5]);

    $this->actingAs($this->admin)
        ->post(route('inventory.purchases.void', $purchase2), [
            'void_reason' => 'Coba void padahal sudah terjual sebagian',
        ])
        ->assertSessionHas('error');

    expect($purchase2->fresh()->status)->toBe(TransactionStatus::Completed)
        ->and($batch2->fresh()->qty_remaining)->toBe(5);
});

it('records initial stock via stock_adjustments without creating purchase invoices', function (): void {
    $expiry = Carbon::today('Asia/Jakarta')->addMonths(9)->toDateString();

    $this->actingAs($this->admin)
        ->post(route('inventory.initial-stock.store'), [
            'product_id' => $this->liquid->id,
            'qty' => 12,
            'unit_cost' => 68000,
            'expired_date' => $expiry,
            'batch_code' => 'BCH-MIGRASI-001',
            'notes' => 'Stok rak lama saat go-live',
        ])
        ->assertSessionHas('success');

    $batch = ProductBatch::query()->where('batch_code', 'BCH-MIGRASI-001')->firstOrFail();
    $adjustment = StockAdjustment::query()->where('product_batch_id', $batch->id)->firstOrFail();

    expect(Purchase::query()->count())->toBe(0)
        ->and($batch->purchase_item_id)->toBeNull()
        ->and($batch->qty_initial)->toBe(12)
        ->and($batch->qty_remaining)->toBe(12)
        ->and($adjustment->reason_type)->toBe(AdjustmentReason::InitialStock)
        ->and((float) $adjustment->cost_impact)->toBe(816000.0)
        ->and(StockMovement::query()->where('product_batch_id', $batch->id)->where('type', MovementType::AdjustmentIn->value)->exists())->toBeTrue();
});

it('enforces RBAC so manager is strictly read-only and customer is forbidden across inventory routes', function (): void {
    $today = Carbon::today('Asia/Jakarta')->toDateString();
    $expiry = Carbon::today('Asia/Jakarta')->addMonths(8)->toDateString();

    $this->actingAs($this->admin)->post(route('inventory.purchases.store'), [
        'supplier_id' => $this->supplier->id,
        'purchase_date' => $today,
        'items' => [
            [
                'product_id' => $this->liquid->id,
                'qty' => 4,
                'unit_cost' => 70000,
                'expired_date' => $expiry,
            ],
        ],
    ]);

    $purchase = Purchase::query()->firstOrFail();

    // Manager dapat melihat seluruh halaman read-only
    $this->actingAs($this->manager)->get(route('inventory.purchases.index'))->assertOk();
    $this->actingAs($this->manager)->get(route('inventory.purchases.show', $purchase))->assertOk();
    $this->actingAs($this->manager)->get(route('inventory.initial-stock.index'))->assertOk();
    $this->actingAs($this->manager)->get(route('inventory.batches.index'))->assertOk();
    $this->actingAs($this->manager)->get(route('inventory.movements.index'))->assertOk();

    // Manager dilarang keras melakukan aksi tulis (403)
    $this->actingAs($this->manager)->get(route('inventory.purchases.create'))->assertForbidden();
    $this->actingAs($this->manager)->post(route('inventory.purchases.store'), [])->assertForbidden();
    $this->actingAs($this->manager)->post(route('inventory.purchases.void', $purchase), ['void_reason' => 'Alasan tidak sah'])->assertForbidden();
    $this->actingAs($this->manager)->post(route('inventory.initial-stock.store'), [])->assertForbidden();

    // Pelanggan dilarang mengakses semua rute inventaris (403)
    $this->actingAs($this->customer)->get(route('inventory.purchases.index'))->assertForbidden();
    $this->actingAs($this->customer)->get(route('inventory.initial-stock.index'))->assertForbidden();
    $this->actingAs($this->customer)->get(route('inventory.batches.index'))->assertForbidden();
    $this->actingAs($this->customer)->get(route('inventory.movements.index'))->assertForbidden();
});
