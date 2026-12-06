<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@vapevault.test'],
            [
                'name' => 'Admin Operasional',
                'phone' => '081200000001',
                'password' => 'password',
                'is_active' => true,
            ],
        );
        $admin->syncRoles([UserRole::Admin->value]);

        $manager = User::updateOrCreate(
            ['email' => 'manager@vapevault.test'],
            [
                'name' => 'Manager Owner',
                'phone' => '081200000002',
                'password' => 'password',
                'is_active' => true,
            ],
        );
        $manager->syncRoles([UserRole::Manager->value]);

        $customerUser = User::updateOrCreate(
            ['email' => 'pelanggan@vapevault.test'],
            [
                'name' => 'Raka Pratama',
                'phone' => '081200000003',
                'password' => 'password',
                'is_active' => true,
            ],
        );
        $customerUser->syncRoles([UserRole::Customer->value]);

        Customer::updateOrCreate(
            ['code' => 'CUST-0001'],
            [
                'user_id' => $customerUser->id,
                'name' => $customerUser->name,
                'phone' => $customerUser->phone,
                'email' => $customerUser->email,
                'address' => 'Jl. Jenderal Sudirman No. 45, Purwokerto',
                'notes' => 'Pelanggan member terdaftar akun web.',
                'is_active' => true,
            ],
        );
    }
}
