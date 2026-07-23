<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\InventoryTransactionType;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryTransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class InventoryTransactionSeeder extends Seeder
{
    /**
     * Seed a valid inventory ledger through the domain service.
     */
    public function run(): void
    {
        $products = Product::query()->orderBy('id')->get();
        $suppliers = Supplier::query()->where('status', 'ACTIVE')->get();
        $actor = User::query()->where('role', 'warehouse_manager')->first()
            ?? User::query()->where('role', 'admin')->first();

        if ($products->isEmpty() || $suppliers->isEmpty() || $actor === null) {
            return;
        }

        $service = app(InventoryTransactionService::class);
        $startDate = CarbonImmutable::now()->subYear()->startOfDay();

        foreach ($products as $index => $product) {
            $service->create([
                'transaction_date' => $startDate->addMinutes($index),
                'product_id' => $product->getKey(),
                'transaction_type' => InventoryTransactionType::INITIAL_STOCK,
                'quantity' => (string) fake()->numberBetween(50, 200),
                'unit' => $product->unit,
                'reference_type' => 'INITIAL',
                'reference_number' => 'INIT-'.str_pad((string) $product->getKey(), 6, '0', STR_PAD_LEFT),
                'notes' => 'Initial seeded inventory balance.',
            ], $actor);
        }

        foreach (range(1, 800) as $index) {
            $product = $products->random();
            $currentStock = (float) $service->currentStockForProduct($product->getKey());
            $type = fake()->randomElement([
                InventoryTransactionType::GOODS_RECEIPT,
                InventoryTransactionType::GOODS_ISSUE,
                InventoryTransactionType::STOCK_ADJUSTMENT,
            ]);

            if ($type === InventoryTransactionType::GOODS_ISSUE && $currentStock < 1) {
                $type = InventoryTransactionType::GOODS_RECEIPT;
            }

            $data = [
                'transaction_date' => $startDate->addMinutes(1000 + ($index * 300)),
                'product_id' => $product->getKey(),
                'transaction_type' => $type,
                'unit' => $product->unit,
                'notes' => 'Seeded inventory transaction for local development.',
            ];

            if ($type === InventoryTransactionType::GOODS_RECEIPT) {
                $data['supplier_id'] = $suppliers->random()->getKey();
                $data['quantity'] = (string) fake()->numberBetween(5, 60);
                $data['reference_type'] = 'PURCHASE_ORDER';
                $data['reference_number'] = 'PO-'.fake()->unique()->numerify('######');
            }

            if ($type === InventoryTransactionType::GOODS_ISSUE) {
                $data['quantity'] = (string) fake()->numberBetween(1, max(1, (int) floor(min($currentStock, 30))));
                $data['reference_type'] = 'WORK_ORDER';
                $data['reference_number'] = 'WO-'.fake()->unique()->numerify('######');
            }

            if ($type === InventoryTransactionType::STOCK_ADJUSTMENT) {
                $difference = fake()->numberBetween(-10, 10);

                if ($difference === 0) {
                    $difference = 1;
                }

                $data['physical_quantity'] = (string) max(0, $currentStock + $difference);
                $data['reference_type'] = 'CYCLE_COUNT';
                $data['reference_number'] = 'CC-'.fake()->unique()->numerify('######');
            }

            $service->create($data, $actor);
        }
    }
}
