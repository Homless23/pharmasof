<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use App\Support\CurrentPharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_create_deactivate_archive_and_restore_medicine(): void
    {
        $manager = $this->seedManager();

        $this->actingAs($manager)->post(route('medicines.store'), [
            'sku' => 'MED-LIFE-001',
            'name' => 'Lifecycle Med',
            'reorder_level' => 5,
        ])->assertRedirect(route('medicines.index'));

        $medicine = Medicine::query()->where('sku', 'MED-LIFE-001')->firstOrFail();
        $this->assertTrue((bool) $medicine->is_active);

        $this->actingAs($manager)->post(route('medicines.toggle-status', $medicine))
            ->assertRedirect(route('medicines.index', ['include_archived' => 0]));
        $this->assertFalse((bool) $medicine->fresh()->is_active);

        $this->actingAs($manager)->post(route('medicines.archive', $medicine))
            ->assertRedirect(route('medicines.index', ['include_archived' => 1]));
        $this->assertSoftDeleted('medicines', ['id' => $medicine->id]);

        $this->actingAs($manager)->post(route('medicines.restore', $medicine->id))
            ->assertRedirect(route('medicines.index', ['include_archived' => 1]));
        $this->assertDatabaseHas('medicines', [
            'id' => $medicine->id,
            'deleted_at' => null,
            'is_active' => 1,
        ]);
    }

    public function test_owner_can_use_same_sku_in_switched_pharmacy_context(): void
    {
        $primaryPharmacy = Pharmacy::query()->firstOrFail();
        $secondaryPharmacy = Pharmacy::query()->create([
            'name' => 'Secondary Pharmacy',
            'code' => 'PHARM-B',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $primaryPharmacy->id,
            'name' => 'Owner User',
            'email' => 'owner@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        Medicine::query()->create([
            'pharmacy_id' => $primaryPharmacy->id,
            'sku' => 'DUP-SKU-001',
            'name' => 'Primary Medicine',
            'reorder_level' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $secondaryPharmacy->id])
            ->post(route('medicines.store'), [
                'sku' => 'DUP-SKU-001',
                'name' => 'Secondary Medicine',
                'reorder_level' => 5,
            ])
            ->assertRedirect(route('medicines.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('medicines', [
            'pharmacy_id' => $secondaryPharmacy->id,
            'sku' => 'DUP-SKU-001',
        ]);
    }

    private function seedManager(): User
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        app(CurrentPharmacy::class)->set((int) $pharmacy->id);

        $role = Role::query()->firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $manager = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Medicine Manager',
            'email' => 'medicine.manager@test.local',
            'password' => 'password',
        ]);
        $manager->roles()->sync([$role->id]);

        return $manager;
    }
}
