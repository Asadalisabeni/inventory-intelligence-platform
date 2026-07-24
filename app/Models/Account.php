<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    /** @var array<int, string> */
    protected $fillable = ['code', 'name', 'type', 'is_cash', 'is_active'];

    protected function casts(): array
    {
        return ['is_cash' => 'boolean', 'is_active' => 'boolean'];
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }
}
