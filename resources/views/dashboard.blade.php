@extends('layouts.app', ['title' => 'Operations Dashboard'])

@section('content')
<div class="page-heading"><div><p class="eyebrow">Business overview</p><h1>Welcome back, {{ str(auth()->user()->name)->before(' ') }}</h1><p>Live operational snapshot across inventory, purchasing, CRM, accounting, and HR.</p></div>@can('inventory.stock-in')<a href="{{ route('inventory-transactions.create') }}" class="btn-primary">+ Record stock movement</a>@endcan</div>

<section class="panel p-5">
    <div class="mb-5 flex items-center justify-between"><div><p class="eyebrow">Overview</p><h2 class="text-lg font-black">Operations at a glance</h2></div><span class="status-badge">Live data</span></div>
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['label'=>'Products','value'=>number_format($productCount),'icon'=>'▦','tone'=>'bg-sky-50 text-sky-600'],
            ['label'=>'Total stock','value'=>number_format($totalStock,3),'icon'=>'◫','tone'=>'bg-indigo-50 text-indigo-600'],
            ['label'=>'Active suppliers','value'=>number_format($activeSupplierCount),'icon'=>'◇','tone'=>'bg-orange-50 text-orange-600'],
            ['label'=>'Open purchase orders','value'=>number_format($openPurchaseOrders),'icon'=>'◎','tone'=>'bg-emerald-50 text-emerald-600'],
        ] as $metric)
        <div class="flex items-center gap-4 border-slate-100 xl:border-r xl:last:border-0">
            <span class="grid h-12 w-12 place-items-center rounded-full text-lg {{ $metric['tone'] }}">{{ $metric['icon'] }}</span>
            <div><p class="text-sm text-slate-500">{{ $metric['label'] }}</p><p class="text-2xl font-black text-slate-900">{{ $metric['value'] }}</p></div>
        </div>
        @endforeach
    </div>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-[0.8fr_1.2fr]">
    <section class="panel p-6">
        <div><p class="eyebrow">Stock health</p><h2 class="text-lg font-black">Inventory Analysis</h2></div>
        @php($healthy = max(0, $productCount - $lowStockProducts->count()))
        @php($healthyPercent = $productCount ? round($healthy / $productCount * 100) : 100)
        <div class="mt-8 flex flex-col items-center">
            <div class="grid h-44 w-44 place-items-center rounded-full" style="background:conic-gradient(#2fa7e3 0 {{ $healthyPercent }}%, #fb923c {{ $healthyPercent }}% 100%)"><div class="grid h-28 w-28 place-items-center rounded-full bg-white text-center"><div><p class="text-3xl font-black">{{ $healthyPercent }}%</p><p class="text-xs text-slate-500">healthy stock</p></div></div></div>
            <div class="mt-6 flex gap-6 text-sm"><span><i class="mr-2 inline-block h-3 w-3 rounded-full bg-sky-500"></i>Healthy {{ $healthy }}</span><span><i class="mr-2 inline-block h-3 w-3 rounded-full bg-orange-400"></i>Low {{ $lowStockProducts->count() }}</span></div>
        </div>
    </section>
    <section class="panel p-6">
        <div class="flex items-start justify-between"><div><p class="eyebrow">Last 7 days</p><h2 class="text-lg font-black">Stock Activity</h2></div><div class="flex gap-3 text-xs"><span class="text-sky-600">● In</span><span class="text-slate-600">● Out</span></div></div>
        <div class="mt-8 flex h-56 items-end justify-around gap-3 border-b border-slate-200">
            @foreach($activityByDay as $day)
            <div class="flex h-full flex-1 flex-col justify-end">
                <div class="flex flex-1 items-end justify-center gap-1">
                    <div title="In: {{ $day['in'] }}" class="w-4 rounded-t bg-sky-400 sm:w-6" style="height:{{ max(2, round($day['in']/$activityMaximum*100)) }}%"></div>
                    <div title="Out: {{ $day['out'] }}" class="w-4 rounded-t bg-[#26394d] sm:w-6" style="height:{{ max(2, round($day['out']/$activityMaximum*100)) }}%"></div>
                </div><p class="py-2 text-center text-xs font-semibold text-slate-500">{{ $day['label'] }}</p>
            </div>
            @endforeach
        </div>
    </section>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1.3fr_0.7fr]">
    <section class="panel overflow-hidden"><div class="flex items-center justify-between border-b border-slate-100 px-5 py-4"><div><p class="eyebrow">Latest activity</p><h2 class="font-black">Recent Inventory Ledger</h2></div><a class="text-sm font-bold text-sky-600" href="{{ route('inventory-transactions.index') }}">View all →</a></div><div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Transaction</th><th>Product</th><th>Warehouse</th><th>Movement</th></tr></thead><tbody>@forelse($recentTransactions as $transaction)<tr><td><a class="font-bold text-sky-600" href="{{ route('inventory-transactions.show',$transaction) }}">{{ $transaction->transaction_number }}</a><p class="text-xs text-slate-500">{{ $transaction->transaction_date->format('d M, H:i') }}</p></td><td>{{ $transaction->product->product_name }}</td><td>{{ $transaction->warehouse?->code ?? '—' }}</td><td class="font-bold {{ $transaction->movement_direction->isInbound() ? 'text-emerald-600':'text-rose-600' }}">{{ $transaction->movement_direction->isInbound()?'+':'-' }}{{ $transaction->quantity }}</td></tr>@empty<tr><td colspan="4" class="py-10 text-center text-slate-500">No inventory activity.</td></tr>@endforelse</tbody></table></div></section>
    <section class="panel p-5"><p class="eyebrow">Attention</p><h2 class="font-black">Low Stock Products</h2><div class="mt-4 divide-y divide-slate-100">@forelse($lowStockProducts->take(7) as $product)<div class="flex items-center justify-between py-3 text-sm"><div><p class="font-bold">{{ $product->product_name }}</p><p class="text-xs text-slate-500">{{ $product->product_code }} · reorder {{ $product->reorder_point }}</p></div><span class="font-black text-orange-600">{{ number_format((float)$product->inventoryStocks->sum('quantity'),3) }}</span></div>@empty<div class="py-10 text-center text-sm text-slate-500">All products are healthy.</div>@endforelse</div><div class="mt-5 rounded-xl bg-sky-50 p-4"><p class="text-sm font-bold text-sky-900">{{ $customerCount }} CRM customers</p><p class="mt-1 text-xs text-sky-700">Customer records are available from the CRM menu.</p></div></section>
</div>
@endsection
