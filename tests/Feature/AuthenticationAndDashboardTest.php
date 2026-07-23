<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_sign_in_and_reach_the_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.test',
            'password' => Hash::make('a-secure-test-password'),
            'role' => UserRole::WAREHOUSE_STAFF,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'a-secure-test-password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_only_managers_can_record_inventory_or_reverse_transactions(): void
    {
        $manager = User::factory()->create(['role' => UserRole::WAREHOUSE_MANAGER]);
        $admin = User::factory()->create(['role' => UserRole::ADMIN]);

        $this->assertTrue($manager->can('record-inventory'));
        $this->assertTrue($manager->can('reverse-inventory'));
        $this->assertTrue($manager->can('override-negative-stock'));
        $this->assertTrue($admin->can('record-inventory'));
        $this->assertFalse($admin->can('reverse-inventory'));
    }
}
