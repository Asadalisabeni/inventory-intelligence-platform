<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        return view('warehouses.index', [
            'warehouses' => Warehouse::query()->withCount('stocks')->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'alpha_dash:ascii', 'unique:warehouses,code'],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:2000'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data): void {
            if ((bool) ($data['is_default'] ?? false)) {
                Warehouse::query()->update(['is_default' => false]);
            }

            Warehouse::query()->create([
                ...$data,
                'code' => strtoupper($data['code']),
                'is_default' => (bool) ($data['is_default'] ?? false),
                'is_active' => true,
            ]);
        });

        return back()->with('success', 'Warehouse created successfully.');
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $warehouse): void {
            $makeDefault = (bool) ($data['is_default'] ?? false);
            if ($makeDefault) {
                Warehouse::query()->where('id', '!=', $warehouse->getKey())->update(['is_default' => false]);
            }

            $warehouse->update([
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
                'is_active' => $makeDefault ? true : (bool) ($data['is_active'] ?? false),
                'is_default' => $makeDefault,
            ]);
        });

        return back()->with('success', 'Warehouse updated successfully.');
    }
}
