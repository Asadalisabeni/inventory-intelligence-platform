<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $products = Product::query()->with('inventoryStock')->get();
        $lowStockProducts = $products->filter(
            static fn (Product $product): bool => $product->needsReorder(
                (int) floor((float) ($product->inventoryStock?->quantity ?? 0))
            )
        );

        return view('dashboard', [
            'productCount' => $products->count(),
            'activeSupplierCount' => Supplier::query()->where('status', 'ACTIVE')->count(),
            'lowStockProducts' => $lowStockProducts,
            'recentTransactions' => InventoryTransaction::query()
                ->with(['product', 'createdBy'])
                ->latestTransaction()
                ->limit(8)
                ->get(),
        ]);
    }
}
