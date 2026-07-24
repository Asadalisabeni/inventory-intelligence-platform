@extends('layouts.app', ['title' => 'Record Stock Opname'])
@section('content')
<div class="page-heading"><div><p class="eyebrow">Inventory</p><h1>Record Stock Opname</h1><p>A variance automatically creates an immutable stock adjustment.</p></div></div>
<form method="POST" action="{{ route('stock-opnames.store') }}" class="panel max-w-4xl p-6">@csrf<div class="grid gap-5 md:grid-cols-2">
<label class="text-sm font-semibold">Count date<input class="mt-1 w-full" type="datetime-local" name="opname_date" value="{{ old('opname_date', now()->format('Y-m-d\TH:i')) }}" required></label>
<label class="text-sm font-semibold">Warehouse<select class="mt-1 w-full" name="warehouse_id" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old('warehouse_id') == $warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>@endforeach</select></label>
<label class="text-sm font-semibold">Product<select id="product_id" class="mt-1 w-full" name="product_id" required><option value="">Select product</option>@foreach($products as $product)<option value="{{ $product->id }}" data-unit="{{ $product->unit }}" @selected(old('product_id') == $product->id)>{{ $product->product_code }} — {{ $product->product_name }}</option>@endforeach</select></label>
<label class="text-sm font-semibold">Physical quantity<input class="mt-1 w-full" type="number" min="0" step="0.001" name="physical_quantity" value="{{ old('physical_quantity') }}" required></label>
<label class="text-sm font-semibold">Unit<input id="unit" class="mt-1 w-full bg-slate-50" name="unit" value="{{ old('unit') }}" readonly required></label>
<label class="text-sm font-semibold md:col-span-2">Count evidence / reason<textarea class="mt-1 w-full" name="notes" rows="4" required>{{ old('notes') }}</textarea></label>
</div><div class="mt-6 flex gap-3"><button class="btn-primary">Post opname</button><a class="btn-secondary" href="{{ route('stock-opnames.index') }}">Cancel</a></div></form>
@push('scripts')<script>const p=document.getElementById('product_id'),u=document.getElementById('unit');const sync=()=>u.value=p.options[p.selectedIndex]?.dataset.unit||'';p.addEventListener('change',sync);sync();</script>@endpush
@endsection
