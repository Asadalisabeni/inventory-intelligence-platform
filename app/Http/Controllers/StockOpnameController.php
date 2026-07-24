<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Inventory\Exceptions\InvalidInventoryTransaction;
use App\Enums\InventoryTransactionType;
use App\Models\Product;
use App\Models\StockOpname;
use App\Models\Warehouse;
use App\Services\InventoryTransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function __construct(private readonly InventoryTransactionService $inventory)
    {
    }

    public function index(): View
    {
        return view('stock-opnames.index', [
            'opnames' => StockOpname::query()
                ->with(['warehouse', 'product', 'createdBy', 'transaction'])
                ->latest('opname_date')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('stock-opnames.create', [
            'products' => Product::query()->where('status', 'ACTIVE')->orderBy('product_name')->get(),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'opname_date' => ['required', 'date', 'before_or_equal:now'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'physical_quantity' => ['required', 'numeric', 'min:0', 'decimal:0,3'],
            'unit' => ['required', 'string', 'max:20'],
            'notes' => ['required', 'string', 'max:5000'],
        ]);

        try {
            DB::transaction(function () use ($data, $request): void {
                $systemQuantity = $this->inventory->currentStockForProduct(
                    (int) $data['product_id'],
                    (int) $data['warehouse_id'],
                );
                $difference = round((float) $data['physical_quantity'] - (float) $systemQuantity, 3);
                $opnameNumber = 'OPN-'.Str::ulid()->toBase32();
                $transaction = null;

                if ($difference !== 0.0) {
                    $transaction = $this->inventory->create([
                        'transaction_date' => $data['opname_date'],
                        'warehouse_id' => $data['warehouse_id'],
                        'product_id' => $data['product_id'],
                        'transaction_type' => InventoryTransactionType::STOCK_ADJUSTMENT->value,
                        'physical_quantity' => $data['physical_quantity'],
                        'unit' => $data['unit'],
                        'reference_type' => 'STOCK_OPNAME',
                        'reference_number' => $opnameNumber,
                        'notes' => $data['notes'],
                    ], $request->user(), Gate::forUser($request->user())->allows('inventory.override-negative'));
                }

                StockOpname::query()->create([
                    'opname_number' => $opnameNumber,
                    'opname_date' => $data['opname_date'],
                    'warehouse_id' => $data['warehouse_id'],
                    'product_id' => $data['product_id'],
                    'system_quantity' => $systemQuantity,
                    'physical_quantity' => $data['physical_quantity'],
                    'difference' => number_format($difference, 3, '.', ''),
                    'unit' => strtoupper($data['unit']),
                    'notes' => $data['notes'],
                    'inventory_transaction_id' => $transaction?->getKey(),
                    'created_by' => $request->user()->getKey(),
                ]);
            });
        } catch (InvalidInventoryTransaction $exception) {
            return back()->withInput()->withErrors(['opname' => $exception->getMessage()]);
        }

        return redirect()->route('stock-opnames.index')
            ->with('success', 'Stock opname recorded with complete audit evidence.');
    }
}
