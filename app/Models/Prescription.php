<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prescription extends Model
{
    use BelongsToPharmacy;

    protected $fillable = [
        'pharmacy_id',
        'prescription_number',
        'patient_id',
        'prescribed_by',
        'dispensed_sale_id',
        'prescribed_on',
        'valid_until',
        'status',
        'diagnosis_notes',
        'instructions',
    ];

    protected function casts(): array
    {
        return [
            'prescribed_on' => 'date',
            'valid_until' => 'date',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
