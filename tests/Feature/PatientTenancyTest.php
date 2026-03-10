<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Pharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_code_is_unique_per_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Second Pharmacy',
            'code' => 'PAT-2',
            'is_active' => true,
        ]);

        Patient::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'patient_code' => 'PAT-001',
            'first_name' => 'Alice',
            'last_name' => 'Patient',
            'is_active' => true,
        ]);

        Patient::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'patient_code' => 'PAT-001',
            'first_name' => 'Bob',
            'last_name' => 'Patient',
            'is_active' => true,
        ]);

        $this->assertSame(2, Patient::query()->count());
    }
}
