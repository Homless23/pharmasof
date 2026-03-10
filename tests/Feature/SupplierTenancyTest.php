<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_creates_supplier_in_current_pharmacy_context(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Second Pharmacy',
            'code' => 'SUP-2',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner Supplier',
            'email' => 'owner.supplier@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->post(route('suppliers.store'), [
                'name' => 'Context Supplier',
                'email' => 'supplier@test.local',
            ])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', [
            'pharmacy_id' => $pharmacyB->id,
            'name' => 'Context Supplier',
        ]);
        $this->assertDatabaseMissing('suppliers', [
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Context Supplier',
        ]);
    }

    public function test_owner_supplier_index_is_scoped_to_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Third Pharmacy',
            'code' => 'SUP-3',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner Supplier Two',
            'email' => 'owner.supplier2@test.local',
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

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee($supplierB->name)
            ->assertDontSee($supplierA->name);
    }
}
