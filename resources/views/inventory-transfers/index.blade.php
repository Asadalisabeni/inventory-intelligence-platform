@extends('layouts.app', ['title' => 'Stock Transfer'])
@section('content')
<div class="page-heading"><div><p class="eyebrow">Inventory</p><h1>Stock Transfer</h1><p>Atomic movements between warehouses with paired ledger entries.</p></div><a class="btn-primary" href="{{ route('inventory-transfers.create') }}">New transfer</a></div>
<div class="table-shell"><div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Transfer</th><th>Route</th><th>Product</th><th>Quantity</th><th>Recorded by</th></tr></thead><tbody>
@forelse($transfers as $transfer)<tr><td><strong>{{ $transfer->transfer_number }}</strong><p class="text-xs text-slate-500">{{ $transfer->transfer_date->format('d M Y H:i') }}</p></td><td>{{ $transfer->sourceWarehouse->code }} <span class="text-sky-500">→</span> {{ $transfer->destinationWarehouse->code }}</td><td>{{ $transfer->product->product_name }}</td><td class="font-bold">{{ $transfer->quantity }} {{ $transfer->unit }}</td><td>{{ $transfer->createdBy?->name ?? 'System' }}</td></tr>
@empty<tr><td colspan="5" class="py-12 text-center text-slate-500">No stock transfers yet.</td></tr>@endforelse
</tbody></table></div><div class="border-t border-slate-100 px-5 py-3">{{ $transfers->links() }}</div></div>
@endsection
