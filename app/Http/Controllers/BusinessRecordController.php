<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BusinessRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BusinessRecordController extends Controller
{
    public function index(Request $request, string $recordType): View
    {
        $definition = $this->definition($recordType);
        Gate::authorize($definition['permission']);

        return view('business-records.index', [
            'definition' => $definition,
            'recordType' => $recordType,
            'records' => BusinessRecord::query()->where('type', $recordType)
                ->with('createdBy')->latest('record_date')->latest()->paginate(15),
        ]);
    }

    public function create(string $recordType): View
    {
        $definition = $this->definition($recordType);
        Gate::authorize($definition['permission']);

        return view('business-records.create', compact('definition', 'recordType'));
    }

    public function store(Request $request, string $recordType): RedirectResponse
    {
        $definition = $this->definition($recordType);
        Gate::authorize($definition['permission']);
        $data = $this->validated($request, $definition);

        BusinessRecord::query()->create([
            ...$data,
            'type' => $recordType,
            'reference_number' => $definition['prefix'].'-'.Str::ulid()->toBase32(),
            'created_by' => $request->user()->getKey(),
        ]);

        return redirect()->route('business-records.index', $recordType)
            ->with('success', $definition['singular'].' created successfully.');
    }

    public function edit(string $recordType, BusinessRecord $businessRecord): View
    {
        $definition = $this->definition($recordType);
        Gate::authorize($definition['permission']);
        abort_unless($businessRecord->type === $recordType, 404);

        return view('business-records.edit', compact('definition', 'recordType', 'businessRecord'));
    }

    public function update(Request $request, string $recordType, BusinessRecord $businessRecord): RedirectResponse
    {
        $definition = $this->definition($recordType);
        Gate::authorize($definition['permission']);
        abort_unless($businessRecord->type === $recordType, 404);
        $businessRecord->update($this->validated($request, $definition));

        return redirect()->route('business-records.index', $recordType)
            ->with('success', $definition['singular'].' updated successfully.');
    }

    public function destroy(string $recordType, BusinessRecord $businessRecord): RedirectResponse
    {
        $definition = $this->definition($recordType);
        Gate::authorize($definition['permission']);
        abort_unless($businessRecord->type === $recordType, 404);
        $businessRecord->delete();

        return back()->with('success', $definition['singular'].' deleted successfully.');
    }

    /** @return array<string, mixed> */
    private function definition(string $recordType): array
    {
        $definition = config("erp.business_records.{$recordType}");
        abort_unless(is_array($definition), 404);

        return $definition;
    }

    /**
     * @param array<string, mixed> $definition
     * @return array<string, mixed>
     */
    private function validated(Request $request, array $definition): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'party_name' => ['nullable', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone' => ['nullable', 'string', 'max:50'],
            'record_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:record_date'],
            'amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'status' => ['required', Rule::in($definition['statuses'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
