<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalNotification extends Model
{
    use BelongsToPharmacy;

    protected $fillable = [
        'pharmacy_id',
        'title',
        'message',
        'severity',
        'is_read',
        'created_by',
        'read_by',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'bool',
            'read_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'read_by');
    }
}
