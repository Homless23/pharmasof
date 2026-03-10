<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_purchase_index_is_scoped_to_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Second Pharmacy',
            'code' => 'PO-2',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner PO',
            'email' => 'owner.po@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $supplierA = Supplier::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Supplier A',
            'is_active' => true,
        ]);
        $supplierB = Supplier::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'name' => 'Supplier B',
            'is_active' => true,
        ]);

        PurchaseOrder::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'po_number' => 'PO-A-001',
            'supplier_id' => $supplierA->id,
            'ordered_by' => $owner->id,
            'status' => 'draft',
            'ordered_at' => now()->toDateString(),
            'subtotal' => 0,
            'total' => 0,
            'payment_status' => 'unpaid',
        ]);
        PurchaseOrder::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'po_number' => 'PO-B-001',
            'supplier_id' => $supplierB->id,
            'ordered_by' => $owner->id,
            'status' => 'draft',
            'ordered_at' => now()->toDateString(),
            'subtotal' => 0,
            'total' => 0,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->get(route('purchases.index'))
            ->assertOk()
            ->assertSee('PO-B-001')
            ->assertDontSee('PO-A-001');
    }

    public function test_owner_purchase_create_uses_current_pharmacy_suppliers_and_medicines(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Third Pharmacy',
            'code' => 'PO-3',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner PO Two',
            'email' => 'owner.po2@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $supplierA = Supplier::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Supplier A2',
            'is_active' => true,
        ]);
        $supplierB = Supplier::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'name' => 'Supplier B2',
            'is_active' => true,
        ]);

        $medicineA = Medicine::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'sku' => 'MED-A-PO',
            'name' => 'Med A',
            'is_active' => true,
        ]);
        $medicineB = Medicine::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'sku' => 'MED-B-PO',
            'name' => 'Med B',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee($supplierB->name)
            ->assertDontSee($supplierA->name)
            ->assertSee($medicineB->name)
            ->assertDontSee($medicineA->name);
    }

    public function test_owner_cannot_view_purchase_order_outside_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Fourth Pharmacy',
            'code' => 'PO-4',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner PO Three',
            'email' => 'owner.po3@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $supplierA = Supplier::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Supplier A3',
            'is_active' => true,
        ]);
        $orderA = PurchaseOrder::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'po_number' => 'PO-A-XYZ',
            'supplier_id' => $supplierA->id,
            'ordered_by' => $owner->id,
            'status' => 'draft',
            'ordered_at' => now()->toDateString(),
            'subtotal' => 0,
            'total' => 0,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->get(route('purchases.show', $orderA))
            ->assertForbidden();
    }
}
