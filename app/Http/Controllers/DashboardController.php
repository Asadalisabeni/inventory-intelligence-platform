<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\InventoryTransaction;
use App\Models\BusinessRecord;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $products = Product::query()->with('inventoryStocks')->get();
        $lowStockProducts = $products->filter(
            static fn (Product $product): bool => $product->needsReorder(
                (int) floor((float) $product->inventoryStocks->sum('quantity'))
            )
        );
        $start = CarbonImmutable::now()->startOfDay()->subDays(6);
        $activity = InventoryTransaction::query()
            ->where('transaction_date', '>=', $start)
            ->get()
            ->groupBy(fn (InventoryTransaction $transaction): string => $transaction->transaction_date->format('Y-m-d'));
        $activityByDay = collect(range(0, 6))->map(function (int $offset) use ($start, $activity): array {
            $date = $start->addDays($offset);
            $transactions = $activity->get($date->format('Y-m-d'), collect());

            return [
                'label' => $date->format('D'),
                'in' => (float) $transactions->filter(fn ($item) => $item->movement_direction->isInbound())->sum('quantity'),
                'out' => (float) $transactions->reject(fn ($item) => $item->movement_direction->isInbound())->sum('quantity'),
            ];
        });
        $activityMaximum = max(1, (float) $activityByDay->max(fn (array $day): float => max($day['in'], $day['out'])));

        return view('dashboard', [
            'productCount' => $products->count(),
            'activeSupplierCount' => Supplier::query()->where('status', 'ACTIVE')->count(),
            'customerCount' => BusinessRecord::query()->where('type', 'customer')->count(),
            'openPurchaseOrders' => PurchaseOrder::query()->whereNotIn('status', ['RECEIVED', 'CLOSED', 'CANCELLED'])->count(),
            'totalStock' => $products->sum(fn (Product $product): float => (float) $product->inventoryStocks->sum('quantity')),
            'lowStockProducts' => $lowStockProducts,
            'activityByDay' => $activityByDay,
            'activityMaximum' => $activityMaximum,
            'recentTransactions' => InventoryTransaction::query()
                ->with(['product', 'warehouse', 'createdBy'])
                ->latestTransaction()
                ->limit(8)
                ->get(),
        ]);
    }
}
