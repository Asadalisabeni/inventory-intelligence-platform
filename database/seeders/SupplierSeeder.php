<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SupplierStatus;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    /**
     * Seed the suppliers table.
     */
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Random Suppliers
        |--------------------------------------------------------------------------
        */

        Supplier::factory()
            ->count(100)
            ->create();

        /*
        |--------------------------------------------------------------------------
        | Master Suppliers
        |--------------------------------------------------------------------------
        */

        $suppliers = [
            [
                'supplier_code' => 'SUP-000001',
                'supplier_name' => 'Donaldson Indonesia',
                'company_name' => 'PT Donaldson Filtration Indonesia',
                'supplier_category' => 'Manufacturer',
            ],
            [
                'supplier_code' => 'SUP-000002',
                'supplier_name' => 'SKF Indonesia',
                'company_name' => 'PT SKF Indonesia',
                'supplier_category' => 'Manufacturer',
            ],
            [
                'supplier_code' => 'SUP-000003',
                'supplier_name' => 'Shell Lubricants',
                'company_name' => 'PT Shell Indonesia',
                'supplier_category' => 'Manufacturer',
            ],
            [
                'supplier_code' => 'SUP-000004',
                'supplier_name' => 'Bosch Rexroth',
                'company_name' => 'Bosch Rexroth AG',
                'supplier_category' => 'Manufacturer',
            ],
            [
                'supplier_code' => 'SUP-000005',
                'supplier_name' => 'Parker Hannifin',
                'company_name' => 'Parker Hannifin Corporation',
                'supplier_category' => 'Manufacturer',
            ],
            [
                'supplier_code' => 'SUP-000006',
                'supplier_name' => 'Eaton',
                'company_name' => 'Eaton Corporation',
                'supplier_category' => 'Manufacturer',
            ],
            [
                'supplier_code' => 'SUP-000007',
                'supplier_name' => 'Schneider Electric',
                'company_name' => 'Schneider Electric',
                'supplier_category' => 'Manufacturer',
            ],
            [
                'supplier_code' => 'SUP-000008',
                'supplier_name' => 'Omron',
                'company_name' => 'Omron Corporation',
                'supplier_category' => 'Manufacturer',
            ],
            [
                'supplier_code' => 'SUP-000009',
                'supplier_name' => 'Fleetguard',
                'company_name' => 'Cummins Filtration',
                'supplier_category' => 'Manufacturer',
            ],
            [
                'supplier_code' => 'SUP-000010',
                'supplier_name' => 'Siemens',
                'company_name' => 'Siemens AG',
                'supplier_category' => 'Manufacturer',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(
                [
                    'supplier_code' => $supplier['supplier_code'],
                ],
                [
                    'supplier_name' => $supplier['supplier_name'],
                    'company_name' => $supplier['company_name'],
                    'tax_identification_number' => null,
                    'supplier_category' => $supplier['supplier_category'],
                    'business_type' => 'Local',
                    'contact_person' => 'Sales Department',
                    'phone_number' => null,
                    'mobile_number' => null,
                    'email' => null,
                    'website' => null,
                    'street_address' => null,
                    'city' => null,
                    'province' => null,
                    'postal_code' => null,
                    'country' => 'Indonesia',
                    'status' => SupplierStatus::ACTIVE,
                ]
            );
        }
    }
}