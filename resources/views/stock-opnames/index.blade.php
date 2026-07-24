@extends('layouts.app', ['title' => 'Stock Opname'])
@section('content')
<div class="page-heading"><div><p class="eyebrow">Inventory</p><h1>Stock Opname</h1><p>Physical counts with system variance and linked adjustment evidence.</p></div><a class="btn-primary" href="{{ route('stock-opnames.create') }}">Record count</a></div>
<div class="table-shell"><div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Opname</th><th>Warehouse / product</th><th>System</th><th>Physical</th><th>Variance</th><th>Ledger</th></tr></thead><tbody>
@forelse($opnames as $opname)<tr><td><strong>{{ $opname->opname_number }}</strong><p class="text-xs text-slate-500">{{ $opname->opname_date->format('d M Y H:i') }}</p></td><td>{{ $opname->warehouse->code }} · {{ $opname->product->product_name }}</td><td>{{ $opname->system_quantity }}</td><td>{{ $opname->physical_quantity }}</td><td class="font-bold {{ (float)$opname->difference < 0 ? 'text-rose-600' : ((float)$opname->difference > 0 ? 'text-emerald-600' : 'text-slate-500') }}">{{ (float)$opname->difference > 0 ? '+' : '' }}{{ $opname->difference }}</td><td>@if($opname->transaction)<a class="font-semibold text-sky-600" href="{{ route('inventory-transactions.show', $opname->transaction) }}">View adjustment</a>@else<span class="status-badge">Matched</span>@endif</td></tr>
@empty<tr><td colspan="6" class="py-12 text-center text-slate-500">No stock opname records yet.</td></tr>@endforelse
</tbody></table></div><div class="border-t border-slate-100 px-5 py-3">{{ $opnames->links() }}</div></div>
@endsection
