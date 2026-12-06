<?php

use App\Enums\BatchStatus;
use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(UserRole::Admin->value);
});

it('allows admin to create, update, and soft delete master data with activity audit diff', function (): void {
    $this->actingAs($this->admin)
        ->post(route('master.categories.store'), [
            'name' => 'Liquid',
            'default_has_expiry' => true,
            'description' => 'Produk e-liquid',
        ])
        ->assertRedirect();

    $category = Category::query()->where('name', 'Liquid')->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('master.brands.store'), [
            'name' => 'Foom',
            'description' => 'Brand lokal',
        ])
        ->assertRedirect();

    $brand = Brand::query()->where('name', 'Foom')->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('master.products.store'), [
            'sku' => 'LIQ-FOOM-01',
            'barcode' => '8991234567890',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Foom Mango 30ml',
            'product_type' => 'Saltnic',
            'variant' => 'Mango 30mg',
            'has_expiry' => true,
            'buy_price' => 70000,
            'sell_price' => 110000,
            'min_stock_threshold' => 5,
            'notes' => 'Varian dingin',
            'is_active' => true,
        ])
        ->assertRedirect();

    $product = Product::query()->where('sku', 'LIQ-FOOM-01')->firstOrFail();

    $this->actingAs($this->admin)
        ->put(route('master.products.update', $product), [
            'sku' => 'LIQ-FOOM-01',
            'barcode' => '8991234567890',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Foom Mango 30ml',
            'product_type' => 'Saltnic',
            'variant' => 'Mango 30mg',
            'has_expiry' => true,
            'buy_price' => 70000,
            'sell_price' => 115000,
            'min_stock_threshold' => 5,
            'notes' => 'Harga baru',
            'is_active' => true,
        ])
        ->assertRedirect();

    $product->refresh();
    expect((float) $product->sell_price)->toBe(115000.0);

    $updateLog = Activity::query()
        ->where('log_name', 'product')
        ->where('event', 'updated')
        ->where('subject_id', $product->id)
        ->latest('id')
        ->first();

    expect($updateLog)->not->toBeNull()
        ->and($updateLog->causer_id)->toBe($this->admin->id)
        ->and((float) data_get($updateLog->attribute_changes, 'old.sell_price'))->toBe(110000.0)
        ->and((float) data_get($updateLog->attribute_changes, 'attributes.sell_price'))->toBe(115000.0);

    // Supplier CRUD & soft delete
    $this->actingAs($this->admin)
        ->post(route('master.suppliers.store'), [
            'code' => 'SUP-900',
            'name' => 'PT Vapor Sejahtera',
            'phone' => '0812999888',
            'is_active' => true,
        ])
        ->assertRedirect();

    $supplier = Supplier::query()->where('code', 'SUP-900')->firstOrFail();

    $this->actingAs($this->admin)
        ->delete(route('master.suppliers.destroy', $supplier))
        ->assertRedirect();

    expect(Supplier::query()->find($supplier->id))->toBeNull()
        ->and(Supplier::withTrashed()->find($supplier->id))->not->toBeNull();
});

it('blocks deleting product or toggling has_expiry while batch stock remains', function (): void {
    $category = Category::create(['name' => 'Liquid', 'slug' => 'liquid', 'default_has_expiry' => true]);
    $brand = Brand::create(['name' => 'Foom', 'slug' => 'foom']);
    $product = Product::create([
        'sku' => 'LIQ-LOCK-01',
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'name' => 'Locked Liquid',
        'has_expiry' => true,
        'buy_price' => 70000,
        'sell_price' => 110000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $batch = ProductBatch::create([
        'product_id' => $product->id,
        'batch_code' => 'BCH-LOCK-01',
        'expired_date' => now('Asia/Jakarta')->addMonths(8)->toDateString(),
        'qty_initial' => 10,
        'qty_remaining' => 4,
        'unit_cost' => 70000,
        'received_at' => now(),
        'status' => BatchStatus::Active,
    ]);

    // Tidak boleh hapus selama masih ada stok tersisa
    $this->actingAs($this->admin)
        ->delete(route('master.products.destroy', $product))
        ->assertSessionHas('error');

    expect(Product::query()->find($product->id))->not->toBeNull();

    // Tidak boleh toggle has_expiry selama masih ada stok tersisa
    $this->actingAs($this->admin)
        ->put(route('master.products.update', $product), [
            'sku' => 'LIQ-LOCK-01',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Locked Liquid',
            'has_expiry' => false,
            'buy_price' => 70000,
            'sell_price' => 110000,
            'min_stock_threshold' => 5,
            'is_active' => true,
        ])
        ->assertSessionHas('error');

    expect($product->fresh()->has_expiry)->toBeTrue();

    // Setelah stok 0, produk boleh di-soft-delete
    $batch->update(['qty_remaining' => 0, 'status' => BatchStatus::Depleted]);

    $this->actingAs($this->admin)
        ->delete(route('master.products.destroy', $product))
        ->assertSessionHas('success');

    expect(Product::query()->find($product->id))->toBeNull()
        ->and(Product::withTrashed()->find($product->id))->not->toBeNull();
});
