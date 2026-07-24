<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Inventory\Exceptions\InvalidInventoryTransaction;
use App\Enums\InventoryTransactionType;
use App\Models\PurchaseOrder;
use App\Models\Warehouse;
use App\Services\InventoryTransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GoodsReceiptController extends Controller
{
    public function __construct(private readonly InventoryTransactionService $inventory)
    {
    }

    public function index(): View
    {
        return view('goods-receipts.index', [
            'receipts' => \App\Models\InventoryTransaction::query()
                ->ofType(InventoryTransactionType::GOODS_RECEIPT)
                ->where('reference_type', 'PURCHASE_ORDER')
                ->with(['product', 'supplier', 'warehouse', 'createdBy'])
                ->latestTransaction()
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('goods-receipts.create', [
            'orders' => PurchaseOrder::query()
                ->whereIn('status', ['APPROVED', 'ORDERED', 'PARTIALLY_RECEIVED'])
                ->whereColumn('received_quantity', '<', 'quantity')
                ->with(['product', 'supplier'])
                ->orderBy('expected_date')
                ->get(),
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'purchase_order_id' => ['required', 'integer', 'exists:purchase_orders,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'transaction_date' => ['required', 'date', 'before_or_equal:now'],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'notes' => ['required', 'string', 'max:5000'],
        ]);

        try {
            DB::transaction(function () use ($data, $request): void {
                $order = PurchaseOrder::query()->lockForUpdate()->with(['product', 'supplier'])
                    ->findOrFail($data['purchase_order_id']);
                $remaining = round((float) $order->quantity - (float) $order->received_quantity, 3);

                if ((float) $data['quantity'] > $remaining) {
                    throw new InvalidInventoryTransaction("Receipt quantity exceeds the remaining PO quantity ({$remaining}).");
                }

                $this->inventory->create([
                    'transaction_date' => $data['transaction_date'],
                    'warehouse_id' => $data['warehouse_id'],
                    'product_id' => $order->product_id,
                    'supplier_id' => $order->supplier_id,
                    'transaction_type' => InventoryTransactionType::GOODS_RECEIPT->value,
                    'quantity' => $data['quantity'],
                    'unit' => $order->unit,
                    'reference_type' => 'PURCHASE_ORDER',
                    'reference_number' => $order->order_number,
                    'notes' => $data['notes'],
                ], $request->user());

                $received = round((float) $order->received_quantity + (float) $data['quantity'], 3);
                $order->update([
                    'received_quantity' => $received,
                    'status' => $received >= (float) $order->quantity ? 'RECEIVED' : 'PARTIALLY_RECEIVED',
                ]);
            });
        } catch (InvalidInventoryTransaction $exception) {
            return back()->withInput()->withErrors(['receipt' => $exception->getMessage()]);
        }

        return redirect()->route('goods-receipts.index')
            ->with('success', 'Goods receipt posted to inventory.');
    }
}
