<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(): View
    {
        return view('purchase-orders.index', [
            'orders' => PurchaseOrder::query()
                ->with(['supplier', 'product', 'purchaseRequest', 'createdBy'])
                ->latest('order_date')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('purchase-orders.create', [
            'products' => Product::query()->where('status', 'ACTIVE')->orderBy('product_name')->get(),
            'suppliers' => Supplier::query()->where('status', 'ACTIVE')->orderBy('company_name')->get(),
            'purchaseRequests' => PurchaseRequest::query()
                ->whereIn('status', ['SUBMITTED', 'APPROVED'])
                ->with('product')->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'purchase_request_id' => ['nullable', 'integer', 'exists:purchase_requests,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'unit' => ['required', 'string', 'max:20'],
            'unit_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'status' => ['required', 'in:DRAFT,APPROVED,ORDERED'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $order = PurchaseOrder::query()->create([
            ...$data,
            'order_number' => 'PO-'.Str::ulid()->toBase32(),
            'received_quantity' => 0,
            'unit' => strtoupper($data['unit']),
            'total_amount' => round((float) $data['quantity'] * (float) $data['unit_price'], 2),
            'created_by' => $request->user()->getKey(),
        ]);

        if ($order->purchaseRequest) {
            $order->purchaseRequest->update(['status' => 'APPROVED']);
        }

        return redirect()->route('purchase-orders.index')
            ->with('success', 'Purchase order created successfully.');
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:DRAFT,APPROVED,ORDERED,CLOSED,CANCELLED'],
        ]);
        $purchaseOrder->update($data);

        return back()->with('success', 'Purchase order status updated.');
    }
}
