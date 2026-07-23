<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case WAREHOUSE_MANAGER = 'warehouse_manager';
    case WAREHOUSE_STAFF = 'warehouse_staff';
    case VIEWER = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrator',
            self::WAREHOUSE_MANAGER => 'Warehouse Manager',
            self::WAREHOUSE_STAFF => 'Warehouse Staff',
            self::VIEWER => 'Viewer',
        };
    }

    public function canManageUsers(): bool
    {
        return $this === self::ADMIN;
    }

    public function canManageMasterData(): bool
    {
        return in_array($this, [
            self::ADMIN,
            self::WAREHOUSE_MANAGER,
            self::WAREHOUSE_STAFF,
        ], true);
    }

    public function canRecordInventory(): bool
    {
        return in_array($this, [self::ADMIN, self::WAREHOUSE_MANAGER], true);
    }

    public function canReverseInventory(): bool
    {
        return $this === self::WAREHOUSE_MANAGER;
    }

    public function canOverrideNegativeStock(): bool
    {
        return $this === self::WAREHOUSE_MANAGER;
    }
}
