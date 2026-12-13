<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Auth\Enums\UserRole;
use Illuminate\Database\Seeder;

/**
 * Clean starter staff accounts (Admin, Manager, Rider) with zero fake orders,
 * zero fake customers, and zero fake GPS trails — ready for real delivery work.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@gas.com'], [
            'name' => 'Admin',
            'phone' => '01700000001',
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'is_active' => true,
            'password' => '123456',
        ]);

        User::updateOrCreate(['email' => 'manager@gas.com'], [
            'name' => 'Manager',
            'phone' => '01700000002',
            'role' => UserRole::Manager,
            'email_verified_at' => now(),
            'is_active' => true,
            'password' => '123456',
        ]);

        User::updateOrCreate(['email' => 'rider@gas.com'], [
            'name' => 'Rider',
            'phone' => '01700000003',
            'role' => UserRole::Rider,
            'email_verified_at' => now(),
            'is_active' => true,
            'is_on_duty' => false,
            'password' => '123456',
        ]);
    }
}
