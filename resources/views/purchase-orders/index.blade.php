@extends('layouts.app', ['title' => 'Purchase Orders'])
@section('content')
<div class="page-heading"><div><p class="eyebrow">Purchasing</p><h1>Purchase Orders</h1><p>Supplier orders and receipt progress.</p></div><a class="btn-primary" href="{{ route('purchase-orders.create') }}">New purchase order</a></div>
<div class="table-shell"><div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Order</th><th>Supplier</th><th>Product</th><th>Ordered / received</th><th>Total</th><th>Status</th></tr></thead><tbody>
@forelse($orders as $order)<tr><td><strong>{{ $order->order_number }}</strong><p class="text-xs text-slate-500">{{ $order->order_date->format('d M Y') }}</p></td><td>{{ $order->supplier->getDisplayName() }}</td><td>{{ $order->product->product_name }}</td><td>{{ $order->quantity }} / {{ $order->received_quantity }} {{ $order->unit }}</td><td>{{ number_format((float)$order->total_amount, 2) }}</td><td><form method="POST" action="{{ route('purchase-orders.update', $order) }}">@csrf @method('PUT')<select name="status" onchange="this.form.submit()" class="py-1.5 text-xs">@foreach(['DRAFT','APPROVED','ORDERED','PARTIALLY_RECEIVED','RECEIVED','CLOSED','CANCELLED'] as $status)<option @selected($order->status===$status)>{{ $status }}</option>@endforeach</select></form></td></tr>
@empty<tr><td colspan="6" class="py-12 text-center text-slate-500">No purchase orders yet.</td></tr>@endforelse
</tbody></table></div><div class="border-t border-slate-100 px-5 py-3">{{ $orders->links() }}</div></div>
@endsection
