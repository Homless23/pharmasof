<?php

namespace App\Models\Concerns;

use App\Models\Pharmacy;
use App\Support\CurrentPharmacy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToPharmacy
{
    public static function bootBelongsToPharmacy(): void
    {
        static::creating(function ($model): void {
            if (! empty($model->pharmacy_id)) {
                return;
            }

            $current = app(CurrentPharmacy::class)->id();
            if ($current) {
                $model->pharmacy_id = $current;
            }
        });

        if (app()->runningInConsole()) {
            return;
        }

        static::addGlobalScope('pharmacy', function (Builder $query): void {
            $id = app(CurrentPharmacy::class)->id();
            if ($id) {
                $query->where($query->getModel()->getTable().'.pharmacy_id', $id);
            }
        });
    }

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }
}
