<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Batch extends Model
{
    use BelongsToPharmacy;

    protected $fillable = [
        'pharmacy_id',
        'medicine_id',
        'batch_number',
        'quantity_received',
        'quantity_remaining',
        'purchase_price',
        'selling_price',
        'manufactured_at',
        'expiry_date',
        'received_at',
        'supplier_name',
    ];

    protected function casts(): array
    {
        return [
            'manufactured_at' => 'date',
            'received_at' => 'date',
            'expiry_date' => 'date',
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
        ];
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}
