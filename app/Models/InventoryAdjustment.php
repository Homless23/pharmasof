<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAdjustment extends Model
{
    use BelongsToPharmacy;

    protected $fillable = [
        'pharmacy_id',
        'batch_id',
        'medicine_id',
        'adjusted_by',
        'quantity_before',
        'quantity_after',
        'quantity_delta',
        'old_expiry_date',
        'new_expiry_date',
        'old_purchase_price',
        'new_purchase_price',
        'old_selling_price',
        'new_selling_price',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'old_expiry_date' => 'date',
            'new_expiry_date' => 'date',
            'old_purchase_price' => 'decimal:2',
            'new_purchase_price' => 'decimal:2',
            'old_selling_price' => 'decimal:2',
            'new_selling_price' => 'decimal:2',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function adjustedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }
}
