<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessRecord extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'type', 'reference_number', 'title', 'party_name', 'email', 'phone',
        'record_date', 'due_date', 'amount', 'status', 'notes', 'metadata',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
