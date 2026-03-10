<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;

class PosHoldCart extends Model
{
    use BelongsToPharmacy;

    protected $fillable = [
        'pharmacy_id',
        'hold_number',
        'held_by',
        'label',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }
}
