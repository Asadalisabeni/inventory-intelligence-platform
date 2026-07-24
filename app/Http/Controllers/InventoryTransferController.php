<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Inventory\Exceptions\InvalidInventoryTransaction;
use App\Models\InventoryTransfer;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\InventoryTransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryTransferController extends Controller
{
    public function __construct(private readonly InventoryTransactionService $inventory)
    {
    }

    public function index(): View
    {
        return view('inventory-transfers.index', [
            'transfers' => InventoryTransfer::query()
                ->with(['sourceWarehouse', 'destinationWarehouse', 'product', 'createdBy'])
                ->latest('transfer_date')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('inventory-transfers.create', [
            'products' => Product::query()->where('status', 'ACTIVE')->orderBy('product_name')->get(),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'transfer_date' => ['required', 'date', 'before_or_equal:now'],
            'source_warehouse_id' => ['required', 'integer', 'different:destination_warehouse_id', 'exists:warehouses,id'],
            'destination_warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'unit' => ['required', 'string', 'max:20'],
            'notes' => ['required', 'string', 'max:5000'],
        ]);

        try {
            $this->inventory->transfer(
                $data,
                $request->user(),
                Gate::forUser($request->user())->allows('inventory.override-negative'),
            );
        } catch (InvalidInventoryTransaction $exception) {
            return back()->withInput()->withErrors(['transfer' => $exception->getMessage()]);
        }

        return redirect()->route('inventory-transfers.index')
            ->with('success', 'Stock transfer completed and posted to the immutable ledger.');
    }
}
