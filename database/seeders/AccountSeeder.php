<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => '1100', 'name' => 'Cash on Hand', 'type' => 'ASSET', 'is_cash' => true],
            ['code' => '1110', 'name' => 'Bank Account', 'type' => 'ASSET', 'is_cash' => true],
            ['code' => '1200', 'name' => 'Accounts Receivable', 'type' => 'ASSET', 'is_cash' => false],
            ['code' => '1300', 'name' => 'Inventory', 'type' => 'ASSET', 'is_cash' => false],
            ['code' => '2100', 'name' => 'Accounts Payable', 'type' => 'LIABILITY', 'is_cash' => false],
            ['code' => '3100', 'name' => 'Owner Equity', 'type' => 'EQUITY', 'is_cash' => false],
            ['code' => '4100', 'name' => 'Sales Revenue', 'type' => 'REVENUE', 'is_cash' => false],
            ['code' => '5100', 'name' => 'Cost of Goods Sold', 'type' => 'EXPENSE', 'is_cash' => false],
            ['code' => '5200', 'name' => 'Payroll Expense', 'type' => 'EXPENSE', 'is_cash' => false],
        ] as $account) {
            Account::query()->updateOrCreate(
                ['code' => $account['code']],
                [...$account, 'is_active' => true],
            );
        }
    }
}
