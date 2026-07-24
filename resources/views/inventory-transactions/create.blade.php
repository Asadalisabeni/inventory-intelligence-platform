@extends('layouts.app', ['title' => 'Record Inventory Movement'])
@section('content')
<div class="page-heading"><div><p class="eyebrow">Inventory</p><h1>Record Stock In / Out / Adjustment</h1><p>Ledger entries are immutable. Corrections use a linked reversal.</p></div></div>
<form method="POST" action="{{ route('inventory-transactions.store') }}" class="panel max-w-4xl p-6">@csrf
<div class="grid gap-5 md:grid-cols-2">
<label class="text-sm font-semibold">Transaction date<input class="mt-1 w-full" name="transaction_date" type="datetime-local" value="{{ old('transaction_date',now()->format('Y-m-d\TH:i')) }}" required></label>
<label class="text-sm font-semibold">Transaction type<select id="transaction_type" class="mt-1 w-full" name="transaction_type" required>@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('transaction_type',request('type'))===$type->value)>{{ $type->label() }}</option>@endforeach</select></label>
<label class="text-sm font-semibold">Warehouse<select class="mt-1 w-full" name="warehouse_id" required>@foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old('warehouse_id')==$warehouse->id)>{{ $warehouse->code }} — {{ $warehouse->name }}</option>@endforeach</select></label>
<label class="text-sm font-semibold">Product<select id="product_id" class="mt-1 w-full" name="product_id" required><option value="">Select product</option>@foreach($products as $product)<option value="{{ $product->id }}" data-unit="{{ $product->unit }}" @selected(old('product_id')==$product->id)>{{ $product->product_code }} — {{ $product->product_name }}</option>@endforeach</select></label>
<label id="quantity_field" class="text-sm font-semibold">Quantity<input class="mt-1 w-full" name="quantity" type="number" min="0.001" step="0.001" value="{{ old('quantity') }}"></label>
<label id="physical_quantity_field" class="hidden text-sm font-semibold">Physical quantity<input class="mt-1 w-full" name="physical_quantity" type="number" min="0" step="0.001" value="{{ old('physical_quantity') }}"></label>
<label class="text-sm font-semibold">Unit<input id="unit" class="mt-1 w-full bg-slate-50" name="unit" value="{{ old('unit') }}" readonly required></label>
<label class="text-sm font-semibold">Supplier <span class="font-normal text-slate-400">(stock in)</span><select class="mt-1 w-full" name="supplier_id"><option value="">No supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id')==$supplier->id)>{{ $supplier->supplier_code }} — {{ $supplier->getDisplayName() }}</option>@endforeach</select></label>
<label class="text-sm font-semibold">Reference type<input class="mt-1 w-full uppercase" name="reference_type" value="{{ old('reference_type') }}" placeholder="e.g. WORK_ORDER"></label>
<label class="text-sm font-semibold">Reference number<input class="mt-1 w-full" name="reference_number" value="{{ old('reference_number') }}" placeholder="e.g. WO-2026-001"></label>
<label class="text-sm font-semibold md:col-span-2">Notes / evidence<textarea class="mt-1 w-full" name="notes" rows="4">{{ old('notes') }}</textarea></label>
</div><div class="mt-6 flex gap-3"><button class="btn-primary">Post transaction</button><a class="btn-secondary" href="{{ route('inventory-transactions.index') }}">Cancel</a></div></form>
@push('scripts')<script>
const product=document.getElementById('product_id'),unit=document.getElementById('unit'),type=document.getElementById('transaction_type');
function sync(){unit.value=product.options[product.selectedIndex]?.dataset.unit||'';const adjustment=type.value==='stock_adjustment';document.getElementById('quantity_field').classList.toggle('hidden',adjustment);document.getElementById('physical_quantity_field').classList.toggle('hidden',!adjustment)}
product.addEventListener('change',sync);type.addEventListener('change',sync);sync();
</script>@endpush
@endsection
