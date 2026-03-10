<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Refund extends Model
{
    use BelongsToPharmacy;

    protected $fillable = [
        'pharmacy_id',
        'sale_id',
        'processed_by',
        'total_amount',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(RefundItem::class);
    }
}
