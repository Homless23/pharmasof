<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Pharmacy;
use App\Services\PrescriptionService;
use App\Support\CurrentPharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrescriptionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_prescription_number_is_unique_per_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Other Pharmacy',
            'code' => 'RX-02',
            'is_active' => true,
        ]);

        app(CurrentPharmacy::class)->set($pharmacyA->id);
        $patientA = Patient::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'patient_code' => 'PAT-A',
            'first_name' => 'Alice',
            'last_name' => 'Rx',
            'is_active' => true,
        ]);
        $medicineA = Medicine::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'sku' => 'RX-MED-A',
            'name' => 'Rx Med A',
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        $service = app(PrescriptionService::class);
        $service->createWithItems([
            'patient_id' => $patientA->id,
            'items' => [[
                'medicine_id' => $medicineA->id,
                'prescribed_quantity' => 5,
            ]],
        ]);

        app(CurrentPharmacy::class)->set($pharmacyB->id);
        $patientB = Patient::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'patient_code' => 'PAT-B',
            'first_name' => 'Bob',
            'last_name' => 'Rx',
            'is_active' => true,
        ]);
        $medicineB = Medicine::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'sku' => 'RX-MED-B',
            'name' => 'Rx Med B',
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        $service->createWithItems([
            'patient_id' => $patientB->id,
            'items' => [[
                'medicine_id' => $medicineB->id,
                'prescribed_quantity' => 5,
            ]],
        ]);

        $this->assertSame(2, \App\Models\Prescription::query()->count());
    }
}
