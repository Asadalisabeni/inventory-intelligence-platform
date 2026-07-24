@extends('layouts.app', ['title' => 'New Journal'])
@section('content')
<div class="page-heading"><div><p class="eyebrow">Accounting</p><h1>New Journal</h1><p>Debits and credits are validated before posting.</p></div></div>
<form method="POST" action="{{ route('journals.store') }}" class="panel max-w-5xl p-6">@csrf
<div class="grid gap-5 md:grid-cols-2"><label class="text-sm font-semibold">Journal date<input class="mt-1 w-full" type="date" name="journal_date" value="{{ old('journal_date',today()->format('Y-m-d')) }}" required></label><label class="text-sm font-semibold">Reference number<input class="mt-1 w-full" name="reference_number" value="{{ old('reference_number') }}"></label><label class="text-sm font-semibold">Reference type<input class="mt-1 w-full uppercase" name="reference_type" value="{{ old('reference_type') }}"></label><label class="text-sm font-semibold md:col-span-2">Description<textarea class="mt-1 w-full" name="description" rows="3" required>{{ old('description') }}</textarea></label></div>
<div class="mt-6"><div class="mb-3 flex items-center justify-between"><h2 class="font-bold">Journal lines</h2><button type="button" id="add-line" class="btn-secondary">Add line</button></div><div class="overflow-x-auto"><table class="w-full text-sm"><thead class="text-left text-xs uppercase text-slate-400"><tr><th class="pb-2">Account</th><th class="pb-2">Line description</th><th class="pb-2">Debit</th><th class="pb-2">Credit</th></tr></thead><tbody id="journal-lines"></tbody></table></div></div>
<div class="mt-6 flex gap-3"><button class="btn-primary">Post journal</button><a class="btn-secondary" href="{{ route('journals.index') }}">Cancel</a></div></form>
<template id="line-template"><tr class="border-t border-slate-100"><td class="py-2 pr-2"><select data-name="account_id" class="w-full" required><option value="">Select account</option>@foreach($accounts as $account)<option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>@endforeach</select></td><td class="py-2 pr-2"><input data-name="description" class="w-full"></td><td class="py-2 pr-2"><input data-name="debit" class="w-32" type="number" min="0" step="0.01" value="0"></td><td class="py-2"><input data-name="credit" class="w-32" type="number" min="0" step="0.01" value="0"></td></tr></template>
@push('scripts')<script>
const rows=document.getElementById('journal-lines'),tpl=document.getElementById('line-template');let lineIndex=0;
function addLine(){const node=tpl.content.cloneNode(true);node.querySelectorAll('[data-name]').forEach(el=>el.name=`lines[${lineIndex}][${el.dataset.name}]`);rows.appendChild(node);lineIndex++;}
document.getElementById('add-line').addEventListener('click',addLine);addLine();addLine();
</script>@endpush
@endsection
