<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the products table.
     */
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Random Products
        |--------------------------------------------------------------------------
        */

        Product::factory()
            ->count(100)
            ->create();

        /*
        |--------------------------------------------------------------------------
        | Master Products
        |--------------------------------------------------------------------------
        */

        Product::updateOrCreate(
            ['product_code' => 'PRD-000001'],
            [
                'product_name' => 'Hydraulic Filter',
                'description' => 'Hydraulic oil filter for heavy equipment.',
                'category' => 'Hydraulic',
                'brand' => 'Donaldson',
                'unit' => 'PCS',
                'minimum_stock' => 10,
                'maximum_stock' => 100,
                'reorder_point' => 20,
                'status' => ProductStatus::ACTIVE,
            ]
        );

        Product::updateOrCreate(
            ['product_code' => 'PRD-000002'],
            [
                'product_name' => 'Engine Oil 15W-40',
                'description' => 'Heavy-duty diesel engine oil.',
                'category' => 'Lubricant',
                'brand' => 'Shell',
                'unit' => 'LTR',
                'minimum_stock' => 20,
                'maximum_stock' => 200,
                'reorder_point' => 40,
                'status' => ProductStatus::ACTIVE,
            ]
        );

        Product::updateOrCreate(
            ['product_code' => 'PRD-000003'],
            [
                'product_name' => 'Fuel Filter',
                'description' => 'Fuel filtration component for diesel engines.',
                'category' => 'Mechanical',
                'brand' => 'Fleetguard',
                'unit' => 'PCS',
                'minimum_stock' => 15,
                'maximum_stock' => 150,
                'reorder_point' => 30,
                'status' => ProductStatus::ACTIVE,
            ]
        );

        Product::updateOrCreate(
            ['product_code' => 'PRD-000004'],
            [
                'product_name' => 'Safety Helmet',
                'description' => 'Industrial safety helmet complying with safety standards.',
                'category' => 'Safety',
                'brand' => 'MSA',
                'unit' => 'PCS',
                'minimum_stock' => 25,
                'maximum_stock' => 250,
                'reorder_point' => 50,
                'status' => ProductStatus::ACTIVE,
            ]
        );

        Product::updateOrCreate(
            ['product_code' => 'PRD-000005'],
            [
                'product_name' => 'Bearing 6205',
                'description' => 'Deep groove ball bearing.',
                'category' => 'Mechanical',
                'brand' => 'SKF',
                'unit' => 'PCS',
                'minimum_stock' => 30,
                'maximum_stock' => 300,
                'reorder_point' => 60,
                'status' => ProductStatus::ACTIVE,
            ]
        );
    }
}