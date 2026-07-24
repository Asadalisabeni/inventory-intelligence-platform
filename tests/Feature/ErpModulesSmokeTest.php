<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Account;
use App\Models\User;
use Database\Seeders\AccountSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpModulesSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PermissionSeeder::class, AccountSeeder::class]);
    }

    public function test_manager_can_open_every_requested_module_from_the_application(): void
    {
        $manager = User::factory()->create(['role' => UserRole::WAREHOUSE_MANAGER]);
        $this->actingAs($manager);

        $routes = [
            route('dashboard'),
            route('inventory-transactions.index'),
            route('inventory-transfers.index'),
            route('stock-opnames.index'),
            route('warehouses.index'),
            route('purchase-requests.index'),
            route('purchase-orders.index'),
            route('goods-receipts.index'),
            route('suppliers.index'),
            route('business-records.index', 'customer'),
            route('business-records.index', 'lead'),
            route('business-records.index', 'follow-up'),
            route('journals.index'),
            route('accounting.cash-flow'),
            route('accounting.general-ledger'),
            route('accounting.trial-balance'),
            route('business-records.index', 'employee'),
            route('business-records.index', 'attendance'),
            route('business-records.index', 'payroll'),
            route('business-records.index', 'leave'),
            route('users.index'),
            route('permissions.index'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_balanced_journal_can_be_posted(): void
    {
        $manager = User::factory()->create(['role' => UserRole::WAREHOUSE_MANAGER]);
        $cash = Account::query()->where('code', '1100')->firstOrFail();
        $equity = Account::query()->where('code', '3100')->firstOrFail();

        $response = $this->actingAs($manager)->post(route('journals.store'), [
            'journal_date' => today()->format('Y-m-d'),
            'description' => 'Opening capital',
            'lines' => [
                ['account_id' => $cash->id, 'debit' => '1000.00', 'credit' => '0'],
                ['account_id' => $equity->id, 'debit' => '0', 'credit' => '1000.00'],
            ],
        ]);

        $response->assertRedirect(route('journals.index'));
        $this->assertDatabaseHas('journal_entries', ['description' => 'Opening capital']);
        $this->assertDatabaseCount('journal_lines', 2);
    }
}
