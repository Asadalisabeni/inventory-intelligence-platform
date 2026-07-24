<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountingReportController extends Controller
{
    public function cashFlow(): View
    {
        Gate::authorize('accounting.cash-flow');

        return view('accounting.reports.cash-flow', [
            'lines' => JournalLine::query()->with(['account', 'journalEntry'])
                ->whereHas('account', fn ($query) => $query->where('is_cash', true))
                ->whereHas('journalEntry', fn ($query) => $query->where('status', 'POSTED'))
                ->get()->sortByDesc(fn (JournalLine $line) => $line->journalEntry->journal_date),
        ]);
    }

    public function generalLedger(Request $request): View
    {
        Gate::authorize('accounting.general-ledger');
        $accounts = Account::query()->where('is_active', true)->orderBy('code')->get();
        $accountId = $request->integer('account_id') ?: $accounts->first()?->getKey();
        $lines = JournalLine::query()->with(['account', 'journalEntry'])
            ->where('account_id', $accountId)
            ->whereHas('journalEntry', fn ($query) => $query->where('status', 'POSTED'))
            ->get()->sortBy(fn (JournalLine $line) => [$line->journalEntry->journal_date->format('Y-m-d'), $line->id]);

        $balance = 0.0;
        $lines->each(function (JournalLine $line) use (&$balance): void {
            $balance += (float) $line->debit - (float) $line->credit;
            $line->setAttribute('running_balance', $balance);
        });

        return view('accounting.reports.general-ledger', compact('accounts', 'accountId', 'lines'));
    }

    public function trialBalance(): View
    {
        Gate::authorize('accounting.trial-balance');
        $accounts = Account::query()
            ->withSum(['journalLines as debit_total' => fn ($query) => $query->whereHas('journalEntry', fn ($entry) => $entry->where('status', 'POSTED'))], 'debit')
            ->withSum(['journalLines as credit_total' => fn ($query) => $query->whereHas('journalEntry', fn ($entry) => $entry->where('status', 'POSTED'))], 'credit')
            ->orderBy('code')->get();

        return view('accounting.reports.trial-balance', compact('accounts'));
    }
}
