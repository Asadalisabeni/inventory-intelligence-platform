<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrder extends Model
{
    /** @var array<int, string> */
    protected $fillable = [
        'order_number', 'order_date', 'expected_date', 'purchase_request_id',
        'supplier_id', 'product_id', 'quantity', 'received_quantity', 'unit',
        'unit_price', 'total_amount', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date', 'expected_date' => 'date',
            'quantity' => 'decimal:3', 'received_quantity' => 'decimal:3',
            'unit_price' => 'decimal:2', 'total_amount' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
