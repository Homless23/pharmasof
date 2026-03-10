<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosCheckoutQueue extends Model
{
    use BelongsToPharmacy;

    protected $fillable = [
        'pharmacy_id',
        'idempotency_key',
        'queued_by',
        'payload',
        'status',
        'attempts',
        'error_message',
        'sale_id',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
