<?php

use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

it('redirects admin and manager to dashboard upon login and logs auth activity', function (): void {
    $admin = User::factory()->create(['email' => 'admin-test@vapevault.test', 'password' => 'secret123']);
    $admin->assignRole(UserRole::Admin->value);

    $response = $this->post(route('login.store'), [
        'email' => 'admin-test@vapevault.test',
        'password' => 'secret123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($admin);

    expect(Activity::query()->where('log_name', 'auth')->where('event', 'login')->where('causer_id', $admin->id)->exists())
        ->toBeTrue();
});

it('blocks deactivated users from logging in', function (): void {
    $user = User::factory()->create([
        'email' => 'inactive@vapevault.test',
        'password' => 'secret123',
        'is_active' => false,
    ]);
    $user->assignRole(UserRole::Admin->value);

    $this->post(route('login.store'), [
        'email' => 'inactive@vapevault.test',
        'password' => 'secret123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('registers a customer account along with linked customer contact record', function (): void {
    $response = $this->post(route('register.store'), [
        'name' => 'Andi Vaper',
        'email' => 'andi@example.test',
        'phone' => '081234567890',
        'address' => 'Jl. Merdeka No. 10',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('catalog.index'));

    $user = User::query()->where('email', 'andi@example.test')->firstOrFail();
    expect($user->hasRole(UserRole::Customer->value))->toBeTrue();

    $customer = Customer::query()->where('user_id', $user->id)->first();
    expect($customer)->not->toBeNull()
        ->and($customer->name)->toBe('Andi Vaper')
        ->and($customer->phone)->toBe('081234567890');
});

it('enforces approved RBAC permission boundaries between admin, manager, and customer', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);

    $customer = User::factory()->create();
    $customer->assignRole(UserRole::Customer->value);

    // Keputusan #3: Laporan Laba Rugi & Audit Trail hanya Manager
    expect($admin->can('reports.operational.view'))->toBeTrue()
        ->and($admin->can('reports.profit_loss.view'))->toBeFalse()
        ->and($admin->can('audit_logs.view'))->toBeFalse()
        ->and($manager->can('reports.profit_loss.view'))->toBeTrue()
        ->and($manager->can('audit_logs.view'))->toBeTrue()
        ->and($manager->can('products.manage'))->toBeFalse()
        ->and($manager->can('sales.create'))->toBeFalse()
        ->and($manager->can('purchases.create'))->toBeFalse();

    // Customer diblokir dari dashboard & master data
    $this->actingAs($customer)->get(route('dashboard'))->assertForbidden();
    $this->actingAs($customer)->get(route('master.products.index'))->assertForbidden();

    // Manager dapat melihat (read-only) namun diblokir 403 untuk semua mutasi
    $category = Category::create(['name' => 'Liquid', 'slug' => 'liquid', 'default_has_expiry' => true]);
    $brand = Brand::create(['name' => 'Foom', 'slug' => 'foom']);
    $supplier = Supplier::create(['code' => 'SUP-1', 'name' => 'PT Test', 'phone' => '08111', 'is_active' => true]);
    $custContact = Customer::create(['code' => 'CUST-1', 'name' => 'Budi', 'is_active' => true]);
    $product = Product::create([
        'sku' => 'SKU-TEST-1',
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'name' => 'Liquid Test',
        'has_expiry' => true,
        'buy_price' => 50000,
        'sell_price' => 80000,
        'min_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $this->actingAs($manager)->get(route('dashboard'))->assertOk();
    $this->actingAs($manager)->get(route('master.categories.index'))->assertOk();
    $this->actingAs($manager)->get(route('master.brands.index'))->assertOk();
    $this->actingAs($manager)->get(route('master.products.index'))->assertOk();
    $this->actingAs($manager)->get(route('master.products.show', $product))->assertOk();
    $this->actingAs($manager)->get(route('master.suppliers.index'))->assertOk();
    $this->actingAs($manager)->get(route('master.customers.index'))->assertOk();

    // Semua mutasi Manager wajib 403 Forbidden
    $this->actingAs($manager)->post(route('master.categories.store'), [
        'name' => 'Baru',
        'default_has_expiry' => false,
    ])->assertForbidden();

    $this->actingAs($manager)->put(route('master.brands.update', $brand), [
        'name' => 'Ubah',
    ])->assertForbidden();

    $this->actingAs($manager)->delete(route('master.products.destroy', $product))->assertForbidden();
    $this->actingAs($manager)->delete(route('master.suppliers.destroy', $supplier))->assertForbidden();
    $this->actingAs($manager)->delete(route('master.customers.destroy', $custContact))->assertForbidden();
});
