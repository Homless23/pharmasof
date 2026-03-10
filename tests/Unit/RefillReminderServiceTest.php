<?php

namespace Tests\Unit;

use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Pharmacy;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\RefillReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefillReminderServiceTest extends TestCase
{
    use RefreshDatabase;

    private function seedPharmacy(): Pharmacy
    {
        return Pharmacy::query()->create([
            'name' => 'Refill Pharmacy',
            'code' => 'RP01',
            'is_active' => true,
        ]);
    }

    private function createPatient(Pharmacy $pharmacy, string $first, string $last): Patient
    {
        return Patient::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'patient_code' => strtoupper(substr($first, 0, 2) . substr($last, 0, 2)),
            'first_name' => $first,
            'last_name' => $last,
            'is_active' => true,
        ]);
    }

    private function createSeller(Pharmacy $pharmacy): User
    {
        return User::factory()->create([
            'pharmacy_id' => $pharmacy->id,
        ]);
    }

    private function createMedicineAndBatch(Pharmacy $pharmacy, string $sku, string $name): Medicine
    {
        $medicine = Medicine::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'sku' => $sku,
            'name' => $name,
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        Batch::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'batch_number' => $sku . '-B1',
            'quantity_received' => 100,
            'quantity_remaining' => 100,
            'purchase_price' => 1.00,
            'selling_price' => 2.00,
            'expiry_date' => now()->addDays(365)->toDateString(),
        ]);

        return $medicine;
    }

    private function createPatientSale(
        Pharmacy $pharmacy,
        User $seller,
        Patient $patient,
        Medicine $medicine,
        int $quantity,
        int $daysAgo,
    ): void {
        $sale = Sale::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'sale_number' => 'S-' . uniqid(),
            'sold_by' => $seller->id,
            'patient_id' => $patient->id,
            'subtotal' => $quantity * 2,
            'total_amount' => $quantity * 2,
            'status' => 'completed',
            'sold_at' => now()->subDays($daysAgo),
        ]);

        $batch = Batch::query()->where('medicine_id', $medicine->id)->first();

        SaleItem::query()->create([
            'sale_id' => $sale->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'quantity' => $quantity,
            'unit_price' => 2.00,
            'line_discount' => 0,
            'line_tax' => 0,
            'line_total' => $quantity * 2,
        ]);
    }

    public function test_patient_due_for_refill_appears_in_results(): void
    {
        $pharmacy = $this->seedPharmacy();
        $seller = $this->createSeller($pharmacy);
        $patient = $this->createPatient($pharmacy, 'Alice', 'Johnson');
        $medicine = $this->createMedicineAndBatch($pharmacy, 'REFILL-001', 'Daily Med');

        // Sale 25 days ago for qty 30 → refill date = 25 + 30 = 5 days from now
        $this->createPatientSale($pharmacy, $seller, $patient, $medicine, 30, 25);

        $service = new RefillReminderService();
        $results = $service->getPatientsNeedingRefills($pharmacy->id, 7);

        $this->assertCount(1, $results);
        $reminder = $results->first();
        $this->assertSame('Alice Johnson', $reminder->patient_name);
        $this->assertSame('Daily Med', $reminder->medicine_name);
        $this->assertSame(30, $reminder->quantityDispensed);
        $this->assertTrue($reminder->daysUntilRefill <= 7);
    }

    public function test_patient_not_due_is_excluded(): void
    {
        $pharmacy = $this->seedPharmacy();
        $seller = $this->createSeller($pharmacy);
        $patient = $this->createPatient($pharmacy, 'Bob', 'Smith');
        $medicine = $this->createMedicineAndBatch($pharmacy, 'REFILL-002', 'Long Supply Med');

        // Sale 5 days ago for qty 30 → refill date = 5 + 30 = 25 days from now
        $this->createPatientSale($pharmacy, $seller, $patient, $medicine, 30, 5);

        $service = new RefillReminderService();
        $results = $service->getPatientsNeedingRefills($pharmacy->id, 7);

        $this->assertCount(0, $results, 'Patient with 25 days left should not appear in 7-day window');
    }

    public function test_multiple_medicines_produce_separate_entries(): void
    {
        $pharmacy = $this->seedPharmacy();
        $seller = $this->createSeller($pharmacy);
        $patient = $this->createPatient($pharmacy, 'Carlos', 'Garcia');
        $medA = $this->createMedicineAndBatch($pharmacy, 'MULTI-A', 'Medicine A');
        $medB = $this->createMedicineAndBatch($pharmacy, 'MULTI-B', 'Medicine B');

        // Both medicines due for refill within 7 days
        $this->createPatientSale($pharmacy, $seller, $patient, $medA, 28, 25);
        $this->createPatientSale($pharmacy, $seller, $patient, $medB, 27, 24);

        $service = new RefillReminderService();
        $results = $service->getPatientsNeedingRefills($pharmacy->id, 7);

        $this->assertCount(2, $results, 'Same patient with 2 due medicines should produce 2 entries');
        $names = $results->pluck('medicine_name')->sort()->values()->toArray();
        $this->assertSame(['Medicine A', 'Medicine B'], $names);
    }

    public function test_walk_in_sale_without_patient_is_excluded(): void
    {
        $pharmacy = $this->seedPharmacy();
        $seller = $this->createSeller($pharmacy);
        $medicine = $this->createMedicineAndBatch($pharmacy, 'WALKIN-001', 'Walk In Med');

        // Sale without patient_id (walk-in customer)
        $sale = Sale::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'sale_number' => 'S-WALKIN',
            'sold_by' => $seller->id,
            'patient_id' => null,
            'subtotal' => 60,
            'total_amount' => 60,
            'status' => 'completed',
            'sold_at' => now()->subDays(25),
        ]);

        $batch = Batch::query()->where('medicine_id', $medicine->id)->first();

        SaleItem::query()->create([
            'sale_id' => $sale->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'quantity' => 30,
            'unit_price' => 2.00,
            'line_discount' => 0,
            'line_tax' => 0,
            'line_total' => 60,
        ]);

        $service = new RefillReminderService();
        $results = $service->getPatientsNeedingRefills($pharmacy->id, 7);

        $this->assertCount(0, $results, 'Walk-in sales without patient should be excluded');
    }
}
