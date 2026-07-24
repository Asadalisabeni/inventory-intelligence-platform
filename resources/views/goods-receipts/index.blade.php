@extends('layouts.app', ['title' => 'Goods Receipts'])
@section('content')
<div class="page-heading"><div><p class="eyebrow">Purchasing</p><h1>Goods Receipts</h1><p>Received PO quantities posted directly to inventory.</p></div><a class="btn-primary" href="{{ route('goods-receipts.create') }}">Receive goods</a></div>
<div class="table-shell"><div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Receipt</th><th>Purchase order</th><th>Warehouse</th><th>Product / supplier</th><th>Quantity</th></tr></thead><tbody>
@forelse($receipts as $receipt)<tr><td><a class="font-bold text-sky-600" href="{{ route('inventory-transactions.show',$receipt) }}">{{ $receipt->transaction_number }}</a><p class="text-xs text-slate-500">{{ $receipt->transaction_date->format('d M Y H:i') }}</p></td><td>{{ $receipt->reference_number }}</td><td>{{ $receipt->warehouse?->code }}</td><td>{{ $receipt->product->product_name }}<p class="text-xs text-slate-500">{{ $receipt->supplier?->getDisplayName() }}</p></td><td class="font-bold text-emerald-600">+{{ $receipt->quantity }} {{ $receipt->unit }}</td></tr>
@empty<tr><td colspan="5" class="py-12 text-center text-slate-500">No PO goods receipts yet.</td></tr>@endforelse
</tbody></table></div><div class="border-t border-slate-100 px-5 py-3">{{ $receipts->links() }}</div></div>
@endsection
