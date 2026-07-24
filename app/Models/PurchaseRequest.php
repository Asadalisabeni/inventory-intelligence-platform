<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequest extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'request_number', 'request_date', 'needed_date', 'product_id',
        'quantity', 'unit', 'status', 'notes', 'requested_by',
    ];

    protected function casts(): array
    {
        return ['request_date' => 'date', 'needed_date' => 'date', 'quantity' => 'decimal:3'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
