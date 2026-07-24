<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Cache;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Application user.
 */
#[Fillable([
    'name',
    'email',
    'password',
    'role',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;

    /**
     * Get the model's attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function hasPermission(string $ability): bool
    {
        $permissions = Cache::remember(
            "role-permissions:{$this->role->value}",
            now()->addMinutes(10),
            fn (): array => RolePermission::query()
                ->where('role', $this->role->value)
                ->where('allowed', true)
                ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->pluck('permissions.slug')
                ->all(),
        );

        return in_array($ability, $permissions, true);
    }

    public static function forgetRolePermissionCache(UserRole|string $role): void
    {
        $value = $role instanceof UserRole ? $role->value : $role;
        Cache::forget("role-permissions:{$value}");
    }
}
