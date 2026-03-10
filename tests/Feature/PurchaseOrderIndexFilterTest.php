<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_index_filters_by_payment_status_and_shows_badge_counts(): void
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        $managerRole = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);
        $manager = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Finance Manager',
            'email' => 'finance-manager@test.local',
            'password' => 'password',
        ]);
        $manager->roles()->sync([$managerRole->id]);

        $supplier = Supplier::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Ledger Supplier',
            'is_active' => true,
        ]);

        PurchaseOrder::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'po_number' => 'PO-UNPAID-001',
            'supplier_id' => $supplier->id,
            'ordered_by' => $manager->id,
            'status' => 'approved',
            'ordered_at' => now()->toDateString(),
            'subtotal' => 100,
            'total' => 100,
            'paid_total' => 0,
            'payment_status' => 'unpaid',
        ]);

        PurchaseOrder::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'po_number' => 'PO-PARTIAL-001',
            'supplier_id' => $supplier->id,
            'ordered_by' => $manager->id,
            'status' => 'partially_received',
            'ordered_at' => now()->toDateString(),
            'subtotal' => 100,
            'total' => 100,
            'paid_total' => 20,
            'payment_status' => 'partial',
        ]);

        PurchaseOrder::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'po_number' => 'PO-PAID-001',
            'supplier_id' => $supplier->id,
            'ordered_by' => $manager->id,
            'status' => 'received',
            'ordered_at' => now()->toDateString(),
            'subtotal' => 100,
            'total' => 100,
            'paid_total' => 100,
            'payment_status' => 'paid',
        ]);

        $this->actingAs($manager)
            ->get(route('purchases.index', ['payment_status' => 'partial']))
            ->assertOk()
            ->assertSee('PO-PARTIAL-001')
            ->assertDontSee('PO-UNPAID-001')
            ->assertDontSee('PO-PAID-001')
            ->assertSee('Unpaid (1)', false)
            ->assertSee('Partial (1)', false)
            ->assertSee('Paid (1)', false);
    }
}
