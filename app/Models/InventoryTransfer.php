<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryTransfer extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'transfer_number', 'transfer_date', 'source_warehouse_id',
        'destination_warehouse_id', 'product_id', 'quantity', 'unit',
        'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['transfer_date' => 'datetime', 'quantity' => 'decimal:3'];
    }

    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'source_warehouse_id');
    }

    public function destinationWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
