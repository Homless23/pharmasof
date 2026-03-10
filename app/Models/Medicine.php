<?php

namespace App\Models;

use App\Models\Concerns\BelongsToPharmacy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medicine extends Model
{
    use BelongsToPharmacy;
    use SoftDeletes;

    protected $fillable = [
        'pharmacy_id',
        'sku',
        'name',
        'generic_name',
        'dosage_form',
        'strength',
        'manufacturer',
        'reorder_level',
        'is_lasa',
        'lasa_warning',
        'image_url',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_lasa' => 'boolean',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }
}
