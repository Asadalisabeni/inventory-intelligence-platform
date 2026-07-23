<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $minimumStock = fake()->numberBetween(5, 20);

        $maximumStock = fake()->numberBetween(
            $minimumStock + 30,
            500
        );

        $reorderPoint = fake()->numberBetween(
            $minimumStock,
            min($minimumStock + 20, $maximumStock)
        );

        return [

            /*
            |--------------------------------------------------------------------------
            | Product Identity
            |--------------------------------------------------------------------------
            */

            'product_code' => 'PRD-' . fake()->unique()->numerify('######'),

            'product_name' => fake()->words(
                fake()->numberBetween(2, 4),
                true
            ),

            /*
            |--------------------------------------------------------------------------
            | Product Information
            |--------------------------------------------------------------------------
            */

            'description' => fake()->optional()->sentence(),

            'category' => fake()->randomElement([
                'Electrical',
                'Mechanical',
                'Hydraulic',
                'Safety',
                'General',
            ]),

            'brand' => fake()->company(),

            'unit' => fake()->randomElement([
                'PCS',
                'BOX',
                'SET',
                'ROLL',
                'KG',
                'LTR',
            ]),

            /*
            |--------------------------------------------------------------------------
            | Inventory Policy
            |--------------------------------------------------------------------------
            */

            'minimum_stock' => $minimumStock,

            'maximum_stock' => $maximumStock,

            'reorder_point' => $reorderPoint,

            /*
            |--------------------------------------------------------------------------
            | Status
            |--------------------------------------------------------------------------
            */

            'status' => ProductStatus::ACTIVE,
        ];
    }
}
