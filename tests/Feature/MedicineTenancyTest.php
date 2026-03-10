<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicineTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_status_is_scoped_to_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Medicines B',
            'code' => 'MED-B',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner Med',
            'email' => 'owner.med@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $medicine = Medicine::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'sku' => 'MED-TEN-1',
            'name' => 'Scoped Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->post(route('medicines.toggle-status', $medicine))
            ->assertForbidden();
    }
}
