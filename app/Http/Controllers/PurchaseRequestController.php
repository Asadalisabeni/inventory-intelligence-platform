<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function index(): View
    {
        return view('purchase-requests.index', [
            'requests' => PurchaseRequest::query()->with(['product', 'requestedBy'])
                ->latest('request_date')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('purchase-requests.create', [
            'products' => Product::query()->where('status', 'ACTIVE')->orderBy('product_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'request_date' => ['required', 'date'],
            'needed_date' => ['nullable', 'date', 'after_or_equal:request_date'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'unit' => ['required', 'string', 'max:20'],
            'status' => ['required', 'in:DRAFT,SUBMITTED,APPROVED,REJECTED'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        PurchaseRequest::query()->create([
            ...$data,
            'request_number' => 'PR-'.Str::ulid()->toBase32(),
            'unit' => strtoupper($data['unit']),
            'requested_by' => $request->user()->getKey(),
        ]);

        return redirect()->route('purchase-requests.index')
            ->with('success', 'Purchase request created successfully.');
    }

    public function update(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:DRAFT,SUBMITTED,APPROVED,REJECTED'],
        ]);
        $purchaseRequest->update($data);

        return back()->with('success', 'Purchase request status updated.');
    }
}
