<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\CurrentPharmacy;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    public function nextSaleNumber(): string
    {
        return $this->next('counter.sale', 'SAL');
    }

    public function nextPatientCode(): string
    {
        return $this->next('counter.patient', 'PAT');
    }

    public function nextPrescriptionNumber(): string
    {
        return $this->next('counter.prescription', 'RX');
    }

    public function nextHoldNumber(): string
    {
        return $this->next('counter.pos_hold', 'HOLD');
    }

    public function nextPurchaseOrderNumber(): string
    {
        return $this->next('counter.purchase_order', 'PO');
    }

    private function next(string $counterKey, string $prefix): string
    {
        return DB::transaction(function () use ($counterKey, $prefix): string {
            $pharmacyId = app(CurrentPharmacy::class)->id();

            Setting::query()->insertOrIgnore([
                'pharmacy_id' => $pharmacyId,
                'key' => $counterKey,
                'value' => '0',
                'value_type' => 'int',
            ]);

            $query = Setting::query()->where('key', $counterKey);
            if ($pharmacyId !== null) {
                $query->where('pharmacy_id', $pharmacyId);
            } else {
                $query->whereNull('pharmacy_id');
            }

            $setting = $query->lockForUpdate()->firstOrFail();
            $next = ((int) $setting->value) + 1;
            $setting->update(['value' => (string) $next, 'value_type' => 'int']);

            return sprintf('%s-%08d', $prefix, $next);
        });
    }
}
