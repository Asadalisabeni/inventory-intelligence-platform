@extends('layouts.app', ['title' => 'New Stock Transfer'])
@section('content')
<div class="page-heading"><div><p class="eyebrow">Inventory</p><h1>New Stock Transfer</h1><p>Both source and destination entries are posted in one database transaction.</p></div></div>
<form method="POST" action="{{ route('inventory-transfers.store') }}" class="panel max-w-4xl p-6">@csrf
<div class="grid gap-5 md:grid-cols-2">
<label class="text-sm font-semibold">Transfer date<input class="mt-1 w-full" type="datetime-local" name="transfer_date" value="{{ old('transfer_date', now()->format('Y-m-d\TH:i')) }}" required></label>
<label class="text-sm font-semibold">Product<select id="product_id" class="mt-1 w-full" name="product_id" required><option value="">Select product</option>@foreach($products as $product)<option value="{{ $product->id }}" data-unit="{{ $product->unit }}" @selected(old('product_id') == $product->id)>{{ $product->product_code }} — {{ $product->product_name }}</option>@endforeach</select></label>
<label class="text-sm font-semibold">Source warehouse<select class="mt-1 w-full" name="source_warehouse_id" required><option value="">Select source</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old('source_warehouse_id') == $warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>@endforeach</select></label>
<label class="text-sm font-semibold">Destination warehouse<select class="mt-1 w-full" name="destination_warehouse_id" required><option value="">Select destination</option>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old('destination_warehouse_id') == $warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>@endforeach</select></label>
<label class="text-sm font-semibold">Quantity<input class="mt-1 w-full" type="number" name="quantity" value="{{ old('quantity') }}" min="0.001" step="0.001" required></label>
<label class="text-sm font-semibold">Unit<input id="unit" class="mt-1 w-full bg-slate-50" name="unit" value="{{ old('unit') }}" readonly required></label>
<label class="text-sm font-semibold md:col-span-2">Transfer reason<textarea class="mt-1 w-full" name="notes" rows="4" required>{{ old('notes') }}</textarea></label>
</div><div class="mt-6 flex gap-3"><button class="btn-primary">Complete transfer</button><a class="btn-secondary" href="{{ route('inventory-transfers.index') }}">Cancel</a></div></form>
@push('scripts')<script>const p=document.getElementById('product_id'),u=document.getElementById('unit');const sync=()=>u.value=p.options[p.selectedIndex]?.dataset.unit||'';p.addEventListener('change',sync);sync();</script>@endpush
@endsection
