<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RolePermission extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'role',
        'permission_id',
        'allowed',
    ];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'allowed' => 'boolean',
        ];
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class);
    }
}
