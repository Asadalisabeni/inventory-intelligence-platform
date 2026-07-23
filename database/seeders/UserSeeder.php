<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the users table.
     */
    public function run(): void
    {
        $email = config('inventory.initial_admin.email');
        $password = config('inventory.initial_admin.password');

        if (! is_string($email) || ! is_string($password) || $email === '' || $password === '') {
            throw new \RuntimeException(
                'Set INITIAL_ADMIN_EMAIL and INITIAL_ADMIN_PASSWORD before seeding the application.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Default Administrator
        |--------------------------------------------------------------------------
        */

        User::updateOrCreate(
            [
                'email' => $email,
            ],
            [
                'name' => config('inventory.initial_admin.name'),
                'password' => \Illuminate\Support\Facades\Hash::make($password),
                'email_verified_at' => now(),
                'role' => UserRole::ADMIN,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Sample Operational Users
        |--------------------------------------------------------------------------
        */

        User::factory()
            ->count(10)
            ->create();

        User::factory()->create([
            'name' => 'Warehouse Manager',
            'email' => 'manager@inventory.local',
            'role' => UserRole::WAREHOUSE_MANAGER,
        ]);
    }
}
