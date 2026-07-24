<div class="grid gap-5 md:grid-cols-2">
    <label class="text-sm font-semibold md:col-span-2">Title / subject<input class="mt-1 w-full" name="title" value="{{ old('title', $businessRecord?->title) }}" required></label>
    <label class="text-sm font-semibold">Person / company / employee<input class="mt-1 w-full" name="party_name" value="{{ old('party_name', $businessRecord?->party_name) }}"></label>
    <label class="text-sm font-semibold">Status<select class="mt-1 w-full" name="status" required>@foreach($definition['statuses'] as $status)<option @selected(old('status',$businessRecord?->status ?? $definition['statuses'][0])===$status)>{{ $status }}</option>@endforeach</select></label>
    <label class="text-sm font-semibold">Email<input class="mt-1 w-full" type="email" name="email" value="{{ old('email', $businessRecord?->email) }}"></label>
    <label class="text-sm font-semibold">Phone<input class="mt-1 w-full" name="phone" value="{{ old('phone', $businessRecord?->phone) }}"></label>
    <label class="text-sm font-semibold">Record date<input class="mt-1 w-full" type="date" name="record_date" value="{{ old('record_date', $businessRecord?->record_date?->format('Y-m-d') ?? today()->format('Y-m-d')) }}"></label>
    <label class="text-sm font-semibold">Due / end date<input class="mt-1 w-full" type="date" name="due_date" value="{{ old('due_date', $businessRecord?->due_date?->format('Y-m-d')) }}"></label>
    <label class="text-sm font-semibold">Amount <span class="font-normal text-slate-400">(optional)</span><input class="mt-1 w-full" type="number" min="0" step="0.01" name="amount" value="{{ old('amount', $businessRecord?->amount) }}"></label>
    <label class="text-sm font-semibold md:col-span-2">Notes / details<textarea class="mt-1 w-full" name="notes" rows="5">{{ old('notes', $businessRecord?->notes) }}</textarea></label>
</div>
