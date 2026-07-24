<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Permission;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PermissionController extends Controller
{
    public function index(Request $request): View
    {
        $role = UserRole::tryFrom((string) $request->query('role'))
            ?? UserRole::WAREHOUSE_MANAGER;

        return view('permissions.index', [
            'selectedRole' => $role,
            'roles' => UserRole::cases(),
            'permissions' => Permission::query()->orderBy('module')->orderBy('name')->get()->groupBy('module'),
            'allowedIds' => RolePermission::query()
                ->where('role', $role->value)
                ->where('allowed', true)
                ->pluck('permission_id')
                ->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);
        $role = UserRole::from($validated['role']);
        $selected = array_map('intval', $validated['permissions'] ?? []);

        DB::transaction(function () use ($role, $selected): void {
            RolePermission::query()->where('role', $role->value)->delete();

            foreach ($selected as $permissionId) {
                RolePermission::query()->create([
                    'role' => $role,
                    'permission_id' => $permissionId,
                    'allowed' => true,
                ]);
            }
        });

        User::forgetRolePermissionCache($role);

        return redirect()
            ->route('permissions.index', ['role' => $role->value])
            ->with('success', 'Role permissions updated successfully.');
    }
}
