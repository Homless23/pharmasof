<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    use BelongsToPharmacy;

    protected $fillable = [
        'pharmacy_id',
        'po_number',
        'supplier_id',
        'ordered_by',
        'approved_by',
        'status',
        'ordered_at',
        'expected_at',
        'approved_at',
        'received_at',
        'subtotal',
        'total',
        'paid_total',
        'payment_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'ordered_at' => 'date',
            'expected_at' => 'date',
            'approved_at' => 'datetime',
            'received_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_total' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }
}
