<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Pharmacy;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Role;
use App\Models\Sale as SaleModel;
use App\Models\User;
use App\Services\SaleService;
use App\Services\SettingService;
use App\Support\CurrentPharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SaleServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_allocates_fefo_across_three_batches_and_deducts_atomically(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'AMOX-500',
            'name' => 'Amoxicillin 500',
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'B1',
            'quantity_received' => 2,
            'quantity_remaining' => 2,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(10)->toDateString(),
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'B2',
            'quantity_received' => 2,
            'quantity_remaining' => 2,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(20)->toDateString(),
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'B3',
            'quantity_received' => 3,
            'quantity_remaining' => 3,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        app(SettingService::class)->set('sale.tax_rate', 13);

        $sale = app(SaleService::class)->complete([
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 6,
                'unit_price' => 2.00,
                'line_discount' => 0.50,
            ]],
            'bill_discount' => 0.50,
            'sold_by' => $cashier->id,
        ]);

        $this->assertSame('completed', $sale->status);
        $this->assertCount(3, $sale->items);
        $this->assertEquals(12.00, (float) $sale->subtotal);
        $this->assertEquals(1.0, (float) $sale->discount_amount);
        $this->assertEquals(1.43, (float) $sale->tax_amount);
        $this->assertEquals(12.43, (float) $sale->total_amount);

        $remaining = Batch::query()->where('medicine_id', $medicine->id)->orderBy('expiry_date')->pluck('quantity_remaining')->toArray();
        $this->assertSame([0, 0, 1], $remaining);
    }

    public function test_duplicate_lines_merge_and_do_not_break_unique_sale_batch_constraint(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'PARA-500',
            'name' => 'Paracetamol',
            'reorder_level' => 2,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'PX-1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 3,
            'expiry_date' => now()->addDays(120)->toDateString(),
        ]);

        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'lines' => [
                ['medicine_id' => $medicine->id, 'quantity' => 2, 'unit_price' => 3.00, 'line_discount' => 0.00],
                ['medicine_id' => $medicine->id, 'quantity' => 1, 'unit_price' => 3.00, 'line_discount' => 0.00],
            ],
        ]);

        $this->assertCount(1, $sale->items, 'sale_items unique(sale_id,batch_id) should not be violated');
        $this->assertSame(3, (int) $sale->items->first()->quantity);
    }

    public function test_cashier_price_override_is_blocked(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'CEF-200',
            'name' => 'Cefixime',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'CF-1',
            'quantity_received' => 5,
            'quantity_remaining' => 5,
            'purchase_price' => 4,
            'selling_price' => 8,
            'expiry_date' => now()->addDays(120)->toDateString(),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only Manager/Owner can override POS unit price.');

        app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'unit_price' => 7.00,
                'line_discount' => 0.00,
            ]],
        ]);
    }

    public function test_high_discount_requires_manager_approval(): void
    {
        [$cashier, $manager] = $this->seedRolesAndUsers();
        app(SettingService::class)->set('sale.max_bill_discount_pct', 10);

        $medicine = Medicine::query()->create([
            'sku' => 'VIT-C',
            'name' => 'Vitamin C',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'VC-1',
            'quantity_received' => 5,
            'quantity_remaining' => 5,
            'purchase_price' => 1,
            'selling_price' => 5,
            'expiry_date' => now()->addDays(120)->toDateString(),
        ]);

        try {
            app(SaleService::class)->complete([
                'sold_by' => $cashier->id,
                'bill_discount' => 2, // 40% on subtotal 5
                'lines' => [[
                    'medicine_id' => $medicine->id,
                    'quantity' => 1,
                    'unit_price' => 5,
                    'line_discount' => 0,
                ]],
            ]);
            $this->fail('Expected approval enforcement exception was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Approval by Manager/Owner is required', $e->getMessage());
        }

        // Approved path should succeed.
        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'approved_by' => $manager->id,
            'approval_reason' => 'Loyal customer override',
            'approval_password' => 'password',
            'bill_discount' => 2,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'unit_price' => 5,
                'line_discount' => 0,
            ]],
        ]);
        $this->assertSame('completed', $sale->status);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Approver credentials are invalid.');
        app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'approved_by' => $manager->id,
            'approval_reason' => 'Invalid credential check',
            'approval_password' => 'wrong-password',
            'bill_discount' => 2,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'unit_price' => 5,
                'line_discount' => 0,
            ]],
        ]);
    }

    public function test_idempotency_key_prevents_duplicate_sales_and_stock_double_deduction(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'IBU-400',
            'name' => 'Ibuprofen 400',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'IBU-1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(365)->toDateString(),
        ]);

        $payload = [
            'sold_by' => $cashier->id,
            'idempotency_key' => 'token-123',
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 3,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ];

        $saleA = app(SaleService::class)->complete($payload);
        $saleB = app(SaleService::class)->complete($payload);

        $this->assertSame($saleA->id, $saleB->id);
        $this->assertSame(1, SaleModel::query()->where('idempotency_key', 'token-123')->count());
        $remaining = (int) Batch::query()->where('medicine_id', $medicine->id)->value('quantity_remaining');
        $this->assertSame(7, $remaining);
    }

    public function test_cash_payment_requires_enough_paid_amount(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'PAY-001',
            'name' => 'Payment Test',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'PAY-B1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Paid amount is insufficient.');
        app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'payment_method' => 'cash',
            'paid_amount' => 1,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 2,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ]);
    }

    public function test_prescription_linked_sale_updates_dispense_status(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'RX-001',
            'name' => 'Prescription Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'RX-B1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(60)->toDateString(),
        ]);

        $patient = Patient::query()->create([
            'patient_code' => 'PT-001',
            'first_name' => 'Rx',
            'last_name' => 'Patient',
            'is_active' => true,
        ]);
        $prescription = Prescription::query()->create([
            'prescription_number' => 'RX-TEST-001',
            'patient_id' => $patient->id,
            'prescribed_on' => now()->toDateString(),
            'status' => 'pending',
        ]);
        PrescriptionItem::query()->create([
            'prescription_id' => $prescription->id,
            'medicine_id' => $medicine->id,
            'prescribed_quantity' => 2,
            'dispensed_quantity' => 0,
        ]);

        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'prescription_id' => $prescription->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 2,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ]);

        $this->assertNotNull($sale->prescription_id);
        $this->assertSame('dispensed', Prescription::query()->findOrFail($prescription->id)->status);
    }

    public function test_manager_can_void_sale_and_restore_stock(): void
    {
        [$cashier, $manager] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'VOID-001',
            'name' => 'Voidable Medicine',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'VOID-B1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(120)->toDateString(),
        ]);

        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 3,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ]);
        $this->assertSame(7, (int) Batch::query()->where('medicine_id', $medicine->id)->value('quantity_remaining'));

        $voided = app(SaleService::class)->voidSale($sale->sale_number, $manager->id, 'wrong invoice');
        $this->assertSame('voided', $voided->status);
        $this->assertSame(10, (int) Batch::query()->where('medicine_id', $medicine->id)->value('quantity_remaining'));
    }

    public function test_cashier_cannot_void_sale(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'VOID-002',
            'name' => 'Restricted Void',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'VOID-B2',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(120)->toDateString(),
        ]);
        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Only Manager/Owner can void a sale.');
        app(SaleService::class)->voidSale($sale->sale_number, $cashier->id, 'cashier should not void');
    }

    public function test_tax_exempt_line_has_zero_tax(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        app(SettingService::class)->set('sale.tax_rate', 13);
        $medicine = Medicine::query()->create([
            'sku' => 'TAX-EX-1',
            'name' => 'Tax Exempt Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'TAXEX-B1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 10,
            'expiry_date' => now()->addDays(120)->toDateString(),
        ]);

        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'unit_price' => 10,
                'line_discount' => 0,
                'tax_exempt' => true,
            ]],
        ]);

        $this->assertEquals(0.0, (float) $sale->tax_amount);
        $this->assertEquals(10.0, (float) $sale->total_amount);
    }

    public function test_line_quantity_over_configured_limit_is_blocked(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        app(SettingService::class)->set('sale.max_line_quantity', 2);

        $medicine = Medicine::query()->create([
            'sku' => 'QTY-LIMIT-1',
            'name' => 'Quantity Limit Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'QTY-B1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(120)->toDateString(),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Line quantity exceeds limit of 2.');
        app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 3,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ]);
    }

    public function test_cross_pharmacy_manager_cannot_approve_sale(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $currentPharmacyId = (int) $cashier->pharmacy_id;
        app(CurrentPharmacy::class)->set($currentPharmacyId);

        $otherPharmacy = Pharmacy::query()->create([
            'name' => 'Other Branch',
            'code' => 'OTH1',
            'is_active' => true,
        ]);
        $managerRole = Role::query()->where('name', 'Manager')->firstOrFail();
        $otherManager = User::query()->create([
            'pharmacy_id' => $otherPharmacy->id,
            'name' => 'Other Manager',
            'email' => 'other.manager@test.local',
            'password' => 'password',
        ]);
        $otherManager->roles()->sync([$managerRole->id]);

        $medicine = Medicine::query()->create([
            'pharmacy_id' => $currentPharmacyId,
            'sku' => 'CROSS-APP-1',
            'name' => 'Cross Approval Test',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'pharmacy_id' => $currentPharmacyId,
            'medicine_id' => $medicine->id,
            'batch_number' => 'CA-1',
            'quantity_received' => 5,
            'quantity_remaining' => 5,
            'purchase_price' => 1,
            'selling_price' => 5,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        app(SettingService::class)->set('sale.max_bill_discount_pct', 5);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Approver must belong to current pharmacy.');
        app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'approved_by' => $otherManager->id,
            'approval_reason' => 'cross branch test',
            'approval_password' => 'password',
            'bill_discount' => 2,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'unit_price' => 5,
                'line_discount' => 0,
            ]],
        ]);
    }

    public function test_owner_can_approve_sale_across_pharmacy_context(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $currentPharmacyId = (int) $cashier->pharmacy_id;
        app(CurrentPharmacy::class)->set($currentPharmacyId);

        $otherPharmacy = Pharmacy::query()->create([
            'name' => 'Owner Branch',
            'code' => 'OWN1',
            'is_active' => true,
        ]);
        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $otherPharmacy->id,
            'name' => 'Global Owner',
            'email' => 'global.owner@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $medicine = Medicine::query()->create([
            'pharmacy_id' => $currentPharmacyId,
            'sku' => 'OWNER-APP-1',
            'name' => 'Owner Approval Test',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'pharmacy_id' => $currentPharmacyId,
            'medicine_id' => $medicine->id,
            'batch_number' => 'OA-1',
            'quantity_received' => 5,
            'quantity_remaining' => 5,
            'purchase_price' => 1,
            'selling_price' => 5,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        app(SettingService::class)->set('sale.max_bill_discount_pct', 5);

        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'approved_by' => $owner->id,
            'approval_reason' => 'owner override',
            'approval_password' => 'password',
            'bill_discount' => 2,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'unit_price' => 5,
                'line_discount' => 0,
            ]],
        ]);

        $this->assertSame('completed', $sale->status);
    }

    public function test_sale_number_is_unique_per_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Second Pharmacy',
            'code' => 'PHARM-2',
            'is_active' => true,
        ]);

        $sellerA = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Seller A',
            'email' => 'seller.a@test.local',
            'password' => 'password',
        ]);
        $sellerB = User::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'name' => 'Seller B',
            'email' => 'seller.b@test.local',
            'password' => 'password',
        ]);

        SaleModel::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'sale_number' => 'SAL-00000001',
            'sold_by' => $sellerA->id,
            'subtotal' => 10,
            'total_amount' => 10,
            'status' => 'completed',
            'sold_at' => now()->subDay(),
        ]);

        SaleModel::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'sale_number' => 'SAL-00000001',
            'sold_by' => $sellerB->id,
            'subtotal' => 20,
            'total_amount' => 20,
            'status' => 'completed',
            'sold_at' => now()->subDay(),
        ]);

        $this->assertSame(2, SaleModel::query()->count());
    }

    public function test_fefo_does_not_allocate_from_other_pharmacy_batches(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        $currentPharmacyId = (int) $cashier->pharmacy_id;
        app(CurrentPharmacy::class)->set($currentPharmacyId);

        $otherPharmacy = Pharmacy::query()->create([
            'name' => 'Other FEFO Branch',
            'code' => 'FEFO2',
            'is_active' => true,
        ]);

        $medicine = Medicine::query()->create([
            'pharmacy_id' => $currentPharmacyId,
            'sku' => 'FEFO-ISO-1',
            'name' => 'FEFO Isolation Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        Batch::query()->create([
            'pharmacy_id' => $currentPharmacyId,
            'medicine_id' => $medicine->id,
            'batch_number' => 'F-A1',
            'quantity_received' => 3,
            'quantity_remaining' => 3,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(20)->toDateString(),
        ]);
        Batch::query()->create([
            'pharmacy_id' => $otherPharmacy->id,
            'medicine_id' => $medicine->id,
            'batch_number' => 'F-B1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(10)->toDateString(),
        ]);

        app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 2,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ]);

        $this->assertSame(
            1,
            (int) Batch::query()->where('batch_number', 'F-A1')->value('quantity_remaining')
        );
        $this->assertSame(
            10,
            (int) Batch::query()->withoutGlobalScopes()->where('batch_number', 'F-B1')->value('quantity_remaining')
        );
    }

    public function test_refund_cannot_be_applied_twice_to_same_sale_item(): void
    {
        [$cashier, $manager] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'REF-LOCK-1',
            'name' => 'Refund Guard Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        $batch = Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'REF-1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(90)->toDateString(),
        ]);

        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 2,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ]);
        $saleItemId = (int) $sale->items->firstOrFail()->id;

        app(SaleService::class)->refund($sale->id, [
            ['sale_item_id' => $saleItemId, 'quantity' => 2],
        ], $manager->id, 'First refund');

        $this->assertSame(10, (int) $batch->fresh()->quantity_remaining);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('already been fully refunded');
        app(SaleService::class)->refund($sale->id, [
            ['sale_item_id' => $saleItemId, 'quantity' => 1],
        ], $manager->id, 'Second refund should fail');
    }

    public function test_voided_sale_cannot_be_refunded(): void
    {
        [$cashier, $manager] = $this->seedRolesAndUsers();
        $medicine = Medicine::query()->create([
            'sku' => 'VOID-REF-1',
            'name' => 'Void Refund Guard',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'VR-1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(90)->toDateString(),
        ]);

        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 2,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ]);
        app(SaleService::class)->voidSale($sale->sale_number, $manager->id, 'Wrong bill');
        $saleItemId = (int) $sale->fresh('items')->items->firstOrFail()->id;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot refund a sale that is not completed.');
        app(SaleService::class)->refund($sale->id, [
            ['sale_item_id' => $saleItemId, 'quantity' => 1],
        ], $manager->id, 'Should fail');
    }

    public function test_future_sold_at_requires_approval(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        app(SettingService::class)->set('sale.max_bill_discount_pct', 99);

        $medicine = Medicine::query()->create([
            'sku' => 'DATE-APP-1',
            'name' => 'Date Approval Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'DA-1',
            'quantity_received' => 5,
            'quantity_remaining' => 5,
            'purchase_price' => 1,
            'selling_price' => 5,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Approval by Manager/Owner is required');
        app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'sold_at' => now()->addDay()->toDateTimeString(),
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 1,
                'unit_price' => 5,
                'line_discount' => 0,
            ]],
        ]);
    }

    public function test_sale_item_tax_sum_matches_sale_tax_amount(): void
    {
        [$cashier] = $this->seedRolesAndUsers();
        app(SettingService::class)->set('sale.tax_rate', 13);
        app(SettingService::class)->set('sale.max_bill_discount_pct', 100);

        $taxableMedicine = Medicine::query()->create([
            'sku' => 'TAX-SUM-1',
            'name' => 'Taxable Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        $exemptMedicine = Medicine::query()->create([
            'sku' => 'TAX-SUM-2',
            'name' => 'Exempt Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $taxableMedicine->id,
            'batch_number' => 'TS-1',
            'quantity_received' => 20,
            'quantity_remaining' => 20,
            'purchase_price' => 1,
            'selling_price' => 10,
            'expiry_date' => now()->addDays(120)->toDateString(),
        ]);
        Batch::query()->create([
            'medicine_id' => $exemptMedicine->id,
            'batch_number' => 'TS-2',
            'quantity_received' => 20,
            'quantity_remaining' => 20,
            'purchase_price' => 1,
            'selling_price' => 10,
            'expiry_date' => now()->addDays(120)->toDateString(),
        ]);

        $sale = app(SaleService::class)->complete([
            'sold_by' => $cashier->id,
            'bill_discount' => 5,
            'lines' => [
                [
                    'medicine_id' => $taxableMedicine->id,
                    'quantity' => 2,
                    'unit_price' => 10,
                    'line_discount' => 0,
                ],
                [
                    'medicine_id' => $exemptMedicine->id,
                    'quantity' => 1,
                    'unit_price' => 10,
                    'line_discount' => 2,
                    'tax_exempt' => true,
                ],
            ],
        ])->fresh('items');

        $lineTaxTotal = round((float) $sale->items->sum('line_tax'), 2);
        $this->assertEquals((float) $sale->tax_amount, $lineTaxTotal);
    }

    /**
     * @return array{0:User,1:User}
     */
    private function seedRolesAndUsers(): array
    {
        $cashierRole = Role::query()->create(['name' => 'Cashier', 'guard_name' => 'web']);
        $managerRole = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);

        $cashier = User::query()->create([
            'name' => 'Cashier',
            'email' => 'cashier@test.local',
            'password' => 'password',
        ]);
        $manager = User::query()->create([
            'name' => 'Manager',
            'email' => 'manager@test.local',
            'password' => 'password',
        ]);

        $cashier->roles()->sync([$cashierRole->id]);
        $manager->roles()->sync([$managerRole->id]);

        return [$cashier, $manager];
    }
}
