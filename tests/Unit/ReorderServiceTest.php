<?php

namespace Tests\Unit;

use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\ReorderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReorderServiceTest extends TestCase
{
    use RefreshDatabase;

    private function seedPharmacy(): Pharmacy
    {
        return Pharmacy::query()->create([
            'name' => 'Test Pharmacy',
            'code' => 'TP01',
            'is_active' => true,
        ]);
    }

    private function createSeller(Pharmacy $pharmacy): User
    {
        return User::factory()->create([
            'pharmacy_id' => $pharmacy->id,
        ]);
    }

    private function createMedicineWithBatch(
        Pharmacy $pharmacy,
        string $sku,
        string $name,
        int $stockRemaining,
        int $reorderLevel = 10,
        ?string $expiryDate = null,
    ): Medicine {
        $medicine = Medicine::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'sku' => $sku,
            'name' => $name,
            'reorder_level' => $reorderLevel,
            'is_active' => true,
        ]);

        Batch::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'batch_number' => $sku . '-B1',
            'quantity_received' => $stockRemaining,
            'quantity_remaining' => $stockRemaining,
            'purchase_price' => 1.00,
            'selling_price' => 2.00,
            'expiry_date' => $expiryDate ?? now()->addDays(120)->toDateString(),
        ]);

        return $medicine;
    }

    private function createSalesHistory(
        Pharmacy $pharmacy,
        User $seller,
        Medicine $medicine,
        int $totalQty,
        int $daysAgo
    ): void
    {
        $sale = Sale::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'sale_number' => 'S-' . $medicine->sku . '-' . $daysAgo,
            'sold_by' => $seller->id,
            'subtotal' => $totalQty * 2,
            'total_amount' => $totalQty * 2,
            'status' => 'completed',
            'sold_at' => now()->subDays($daysAgo),
        ]);

        $batch = Batch::query()->where('medicine_id', $medicine->id)->first();

        SaleItem::query()->create([
            'sale_id' => $sale->id,
            'medicine_id' => $medicine->id,
            'batch_id' => $batch->id,
            'quantity' => $totalQty,
            'unit_price' => 2.00,
            'line_discount' => 0,
            'line_tax' => 0,
            'line_total' => $totalQty * 2,
        ]);
    }

    public function test_medicine_with_sales_velocity_gets_correct_suggestion(): void
    {
        $pharmacy = $this->seedPharmacy();
        $seller = $this->createSeller($pharmacy);

        // Medicine with 15 units on hand, selling 3/day over 30 days = 90 sold total
        $medicine = $this->createMedicineWithBatch($pharmacy, 'VEL-001', 'Velocity Med', 15);

        // Create sales over last 30 days: total 90 units
        // (Split into 3 separate sale records for realism)
        $this->createSalesHistory($pharmacy, $seller, $medicine, 30, 5);
        $this->createSalesHistory($pharmacy, $seller, $medicine, 30, 15);
        $this->createSalesHistory($pharmacy, $seller, $medicine, 30, 25);

        $service = new ReorderService();
        $results = $service->getSmartReorderSuggestions($pharmacy->id);

        $this->assertCount(1, $results);

        $suggestion = $results->first();
        $this->assertSame($medicine->id, $suggestion->medicine->id);
        $this->assertSame(15, $suggestion->totalStock);
        $this->assertEquals(3.0, $suggestion->velocityPerDay); // 90/30 = 3
        $this->assertEquals(5.0, $suggestion->daysUntilStockout); // 15/3 = 5
        $this->assertSame(75, $suggestion->suggestedQty); // (3*30) - 15 = 75
    }

    public function test_medicine_with_zero_sales_is_excluded(): void
    {
        $pharmacy = $this->seedPharmacy();

        // Medicine with stock but no sales at all
        $this->createMedicineWithBatch($pharmacy, 'ZERO-001', 'Zero Velocity Med', 50);

        $service = new ReorderService();
        $results = $service->getSmartReorderSuggestions($pharmacy->id);

        $this->assertCount(0, $results, 'Zero velocity items should be excluded');
    }

    public function test_urgency_tiers_are_correctly_assigned(): void
    {
        $pharmacy = $this->seedPharmacy();
        $seller = $this->createSeller($pharmacy);

        // Critical: ~5 days until stockout (stock 5, velocity 1/day)
        $criticalMed = $this->createMedicineWithBatch($pharmacy, 'CRIT-001', 'Critical Med', 5);
        $this->createSalesHistory($pharmacy, $seller, $criticalMed, 30, 15);

        // Warning: ~10 days until stockout (stock 10, velocity 1/day)
        $warningMed = $this->createMedicineWithBatch($pharmacy, 'WARN-001', 'Warning Med', 10);
        $this->createSalesHistory($pharmacy, $seller, $warningMed, 30, 15);

        // OK: ~20 days until stockout (stock 20, velocity 1/day)
        $okMed = $this->createMedicineWithBatch($pharmacy, 'OK-001', 'OK Med', 20);
        $this->createSalesHistory($pharmacy, $seller, $okMed, 30, 15);

        $service = new ReorderService();
        $results = $service->getSmartReorderSuggestions($pharmacy->id);

        $byMedicine = $results->keyBy(fn ($r) => $r->medicine->sku);

        $this->assertSame('critical', $byMedicine['CRIT-001']->urgency);
        $this->assertSame('warning', $byMedicine['WARN-001']->urgency);
        $this->assertSame('ok', $byMedicine['OK-001']->urgency);
    }

    public function test_results_sorted_by_days_until_stockout_ascending(): void
    {
        $pharmacy = $this->seedPharmacy();
        $seller = $this->createSeller($pharmacy);

        // 20 days until stockout
        $medA = $this->createMedicineWithBatch($pharmacy, 'SORT-A', 'Sort A', 20);
        $this->createSalesHistory($pharmacy, $seller, $medA, 30, 15);

        // 5 days until stockout
        $medB = $this->createMedicineWithBatch($pharmacy, 'SORT-B', 'Sort B', 5);
        $this->createSalesHistory($pharmacy, $seller, $medB, 30, 15);

        // 10 days until stockout
        $medC = $this->createMedicineWithBatch($pharmacy, 'SORT-C', 'Sort C', 10);
        $this->createSalesHistory($pharmacy, $seller, $medC, 30, 15);

        $service = new ReorderService();
        $results = $service->getSmartReorderSuggestions($pharmacy->id);

        $skus = $results->pluck('medicine.sku')->toArray();
        $this->assertSame(['SORT-B', 'SORT-C', 'SORT-A'], $skus);
    }

    public function test_pharmacy_scoping_prevents_cross_pharmacy_leakage(): void
    {
        $pharmacyA = $this->seedPharmacy();
        $sellerA = $this->createSeller($pharmacyA);
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Other Pharmacy',
            'code' => 'OP01',
            'is_active' => true,
        ]);
        $sellerB = $this->createSeller($pharmacyB);

        // Medicine in pharmacy A with stock and sales
        $medicine = $this->createMedicineWithBatch($pharmacyA, 'SCOPE-001', 'Scoped Med', 10);
        $this->createSalesHistory($pharmacyA, $sellerA, $medicine, 30, 15);

        // Create a sale in pharmacy B that targets the same medicine_id
        $saleB = Sale::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'sale_number' => 'S-OTHER',
            'sold_by' => $sellerB->id,
            'subtotal' => 200,
            'total_amount' => 200,
            'status' => 'completed',
            'sold_at' => now()->subDays(5),
        ]);
        SaleItem::query()->create([
            'sale_id' => $saleB->id,
            'medicine_id' => $medicine->id,
            'batch_id' => Batch::query()->where('medicine_id', $medicine->id)->value('id'),
            'quantity' => 100,
            'unit_price' => 2.00,
            'line_discount' => 0,
            'line_tax' => 0,
            'line_total' => 200,
        ]);

        $service = new ReorderService();
        $results = $service->getSmartReorderSuggestions($pharmacyA->id);

        // Should only count pharmacy A's 30 units, not pharmacy B's 100
        $suggestion = $results->first();
        $this->assertEquals(1.0, $suggestion->velocityPerDay); // 30/30 = 1, NOT 130/30
    }
}
