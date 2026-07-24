<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function index(): View
    {
        return view('accounting.journals.index', [
            'journals' => JournalEntry::query()->with(['lines.account', 'createdBy'])
                ->latest('journal_date')->latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('accounting.journals.create', [
            'accounts' => Account::query()->where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'journal_date' => ['required', 'date'],
            'reference_type' => ['nullable', 'string', 'max:50'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'integer', 'exists:accounts,id'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        $lines = collect($data['lines'])->map(function (array $line): array {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if (($debit > 0 && $credit > 0) || ($debit === 0.0 && $credit === 0.0)) {
                throw ValidationException::withMessages([
                    'lines' => 'Every line must contain either a debit or a credit amount.',
                ]);
            }

            return [...$line, 'debit' => $debit, 'credit' => $credit];
        });

        $debitTotal = round((float) $lines->sum('debit'), 2);
        $creditTotal = round((float) $lines->sum('credit'), 2);
        if ($debitTotal <= 0 || $debitTotal !== $creditTotal) {
            throw ValidationException::withMessages([
                'lines' => "Journal is not balanced. Debit {$debitTotal}; credit {$creditTotal}.",
            ]);
        }

        DB::transaction(function () use ($data, $lines, $request): void {
            $entry = JournalEntry::query()->create([
                'journal_number' => 'JRN-'.Str::ulid()->toBase32(),
                'journal_date' => $data['journal_date'],
                'reference_type' => $data['reference_type'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'description' => $data['description'],
                'status' => 'POSTED',
                'created_by' => $request->user()->getKey(),
            ]);
            $entry->lines()->createMany($lines->all());
        });

        return redirect()->route('journals.index')->with('success', 'Balanced journal posted successfully.');
    }
}
