<?php

use Database\Seeders\RolePermissionSeeder;

test('cron endpoint rejects requests when secret is missing or invalid', function (): void {
    config()->set('services.cron.secret', 'rahasia-cron-123');

    $this->get('/cron/check-expiring-batches')
        ->assertForbidden();

    $this->withHeader('Authorization', 'Bearer token-salah')
        ->get('/cron/check-expiring-batches')
        ->assertForbidden();
});

test('cron endpoint rejects requests when CRON_SECRET is not configured', function (): void {
    config()->set('services.cron.secret', null);

    $this->withHeader('Authorization', 'Bearer apapun')
        ->get('/cron/check-expiring-batches')
        ->assertForbidden();
});

test('cron endpoint runs expiry scan command with valid bearer secret', function (): void {
    $this->seed(RolePermissionSeeder::class);
    config()->set('services.cron.secret', 'rahasia-cron-123');

    $this->withHeader('Authorization', 'Bearer rahasia-cron-123')
        ->get('/cron/check-expiring-batches')
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'exit_code' => 0,
        ]);
});
