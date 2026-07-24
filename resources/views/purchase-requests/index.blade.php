@extends('layouts.app', ['title' => 'Purchase Requests'])
@section('content')
<div class="page-heading"><div><p class="eyebrow">Purchasing</p><h1>Purchase Requests</h1><p>Internal demand before supplier ordering.</p></div><a class="btn-primary" href="{{ route('purchase-requests.create') }}">New request</a></div>
<div class="table-shell"><div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Request</th><th>Product</th><th>Quantity</th><th>Needed</th><th>Status</th><th>Requester</th></tr></thead><tbody>
@forelse($requests as $request)<tr><td><strong>{{ $request->request_number }}</strong><p class="text-xs text-slate-500">{{ $request->request_date->format('d M Y') }}</p></td><td>{{ $request->product->product_name }}</td><td>{{ $request->quantity }} {{ $request->unit }}</td><td>{{ $request->needed_date?->format('d M Y') ?? '—' }}</td><td><form method="POST" action="{{ route('purchase-requests.update', $request) }}">@csrf @method('PUT')<select name="status" onchange="this.form.submit()" class="py-1.5 text-xs">@foreach(['DRAFT','SUBMITTED','APPROVED','REJECTED'] as $status)<option @selected($request->status===$status)>{{ $status }}</option>@endforeach</select></form></td><td>{{ $request->requestedBy?->name ?? 'System' }}</td></tr>
@empty<tr><td colspan="6" class="py-12 text-center text-slate-500">No purchase requests yet.</td></tr>@endforelse
</tbody></table></div><div class="border-t border-slate-100 px-5 py-3">{{ $requests->links() }}</div></div>
@endsection
