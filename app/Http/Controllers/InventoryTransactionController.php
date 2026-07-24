<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Inventory\Exceptions\InvalidInventoryTransaction;
use App\Enums\InventoryTransactionType;
use App\Http\Requests\ReverseInventoryTransactionRequest;
use App\Http\Requests\StoreInventoryTransactionRequest;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\InventoryTransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryTransactionController extends Controller
{
    public function __construct(private readonly InventoryTransactionService $transactions)
    {
    }

    public function index(): View
    {
        return view('inventory-transactions.index', [
            'transactions' => $this->transactions->paginate(),
        ]);
    }

    public function create(): View
    {
        return view('inventory-transactions.create', [
            'products' => Product::query()->where('status', 'ACTIVE')->orderBy('product_name')->get(),
            'suppliers' => Supplier::query()->where('status', 'ACTIVE')->orderBy('company_name')->get(),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
            'types' => array_filter(
                InventoryTransactionType::cases(),
                static fn (InventoryTransactionType $type): bool => ! in_array($type, [
                    InventoryTransactionType::REVERSAL,
                    InventoryTransactionType::STOCK_TRANSFER,
                ], true),
            ),
        ]);
    }

    public function store(StoreInventoryTransactionRequest $request): RedirectResponse
    {
        $type = InventoryTransactionType::from($request->string('transaction_type')->toString());
        Gate::authorize(match ($type) {
            InventoryTransactionType::INITIAL_STOCK,
            InventoryTransactionType::GOODS_RECEIPT => 'inventory.stock-in',
            InventoryTransactionType::GOODS_ISSUE => 'inventory.stock-out',
            InventoryTransactionType::STOCK_ADJUSTMENT => 'inventory.adjustment',
            default => 'inventory.view',
        });

        try {
            $transaction = $this->transactions->create(
                $request->validated(),
                $request->user(),
                Gate::forUser($request->user())->allows('inventory.override-negative'),
            );
        } catch (InvalidInventoryTransaction $exception) {
            return back()->withInput()->withErrors(['transaction' => $exception->getMessage()]);
        }

        return redirect()
            ->route('inventory-transactions.show', $transaction)
            ->with('success', 'Inventory transaction recorded successfully.');
    }

    public function show(InventoryTransaction $inventoryTransaction): View
    {
        return view('inventory-transactions.show', [
            'transaction' => $this->transactions->findById($inventoryTransaction->getKey()),
        ]);
    }

    public function reverse(
        ReverseInventoryTransactionRequest $request,
        InventoryTransaction $inventoryTransaction,
    ): RedirectResponse {
        try {
            $reversal = $this->transactions->reverse(
                $inventoryTransaction,
                $request->user(),
                Gate::forUser($request->user())->allows('inventory.override-negative'),
                $request->string('notes')->toString(),
            );
        } catch (InvalidInventoryTransaction $exception) {
            return back()->withErrors(['transaction' => $exception->getMessage()]);
        }

        return redirect()
            ->route('inventory-transactions.show', $reversal)
            ->with('success', 'The transaction was reversed successfully.');
    }
}
