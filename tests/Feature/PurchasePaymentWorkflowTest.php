<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Support\CurrentPharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PurchasePaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_payment_updates_po_payable_status(): void
    {
        [$pharmacy, $manager, $supplier, $medicine] = $this->seedPurchaseActors();

        app(CurrentPharmacy::class)->set((int) $pharmacy->id);
        $service = app(PurchaseService::class);

        $order = $service->createOrder([
            'supplier_id' => $supplier->id,
            'ordered_at' => now()->toDateString(),
            'items' => [[
                'medicine_id' => $medicine->id,
                'ordered_qty' => 10,
                'unit_cost' => 15.00,
            ]],
        ], (int) $manager->id);

        $order = $service->recordPayment($order, [
            'amount' => 40.00,
            'payment_method' => 'cash',
            'paid_at' => now()->toDateString(),
            'reference_no' => 'PAY-001',
        ], (int) $manager->id);

        $this->assertSame('partial', $order->payment_status);
        $this->assertSame(40.0, (float) $order->paid_total);
        $this->assertDatabaseHas('purchase_payments', [
            'purchase_order_id' => $order->id,
            'amount' => '40.00',
            'reference_no' => 'PAY-001',
        ]);

        $order = $service->recordPayment($order, [
            'amount' => 110.00,
            'payment_method' => 'bank',
            'paid_at' => now()->toDateString(),
            'reference_no' => 'PAY-002',
        ], (int) $manager->id);

        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(150.0, (float) $order->paid_total);
    }

    public function test_record_payment_blocks_overpayment(): void
    {
        [$pharmacy, $manager, $supplier, $medicine] = $this->seedPurchaseActors();

        app(CurrentPharmacy::class)->set((int) $pharmacy->id);
        $service = app(PurchaseService::class);

        $order = $service->createOrder([
            'supplier_id' => $supplier->id,
            'ordered_at' => now()->toDateString(),
            'items' => [[
                'medicine_id' => $medicine->id,
                'ordered_qty' => 2,
                'unit_cost' => 10.00,
            ]],
        ], (int) $manager->id);

        $this->expectException(RuntimeException::class);
        $service->recordPayment($order, [
            'amount' => 25.00,
            'payment_method' => 'cash',
            'paid_at' => now()->toDateString(),
        ], (int) $manager->id);
    }

    private function seedPurchaseActors(): array
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        $managerRole = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);
        $manager = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Manager',
            'email' => uniqid('manager-pay-', true).'@test.local',
            'password' => 'password',
        ]);
        $manager->roles()->sync([$managerRole->id]);

        $supplier = Supplier::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Payable Supplier',
            'is_active' => true,
        ]);

        $medicine = Medicine::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'sku' => uniqid('SKU-', false),
            'name' => 'Payable Medicine',
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        return [$pharmacy, $manager, $supplier, $medicine];
    }
}
