<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    /** @var array<int, string> */
    protected $fillable = ['code', 'name', 'address', 'is_default', 'is_active'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class);
    }

    public static function defaultWarehouse(): self
    {
        return self::query()->where('is_default', true)->first()
            ?? self::query()->firstOrCreate(
                ['code' => 'MAIN'],
                ['name' => 'Main Warehouse', 'is_default' => true, 'is_active' => true],
            );
    }
}
