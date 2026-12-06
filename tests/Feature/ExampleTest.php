<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('loads the public storefront catalog on root URL', function (): void {
    $this->get('/')->assertOk();
});

it('seeds complete initial vape store data cleanly and idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class); // idempotency check

    expect(Category::query()->count())->toBe(6)
        ->and(Product::query()->count())->toBe(7)
        ->and(ProductBatch::query()->count())->toBe(9)
        ->and(User::query()->where('email', 'admin@vapevault.test')->firstOrFail()->hasRole(UserRole::Admin->value))->toBeTrue()
        ->and(User::query()->where('email', 'manager@vapevault.test')->firstOrFail()->hasRole(UserRole::Manager->value))->toBeTrue()
        ->and(User::query()->where('email', 'pelanggan@vapevault.test')->firstOrFail()->hasRole(UserRole::Customer->value))->toBeTrue();
});
