<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PharmacyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_switch_pharmacy_context(): void
    {
        $ownerRole = Role::query()->create(['name' => 'Owner', 'guard_name' => 'web']);
        $p1 = Pharmacy::query()->firstOrFail();
        $p2 = Pharmacy::query()->create(['name' => 'Branch', 'code' => 'B01', 'is_active' => true]);

        $owner = User::query()->create([
            'pharmacy_id' => $p1->id,
            'name' => 'Owner',
            'email' => 'owner_switch@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $this->actingAs($owner)
            ->post(route('admin.pharmacies.switch'), ['pharmacy_id' => $p2->id])
            ->assertRedirect(route('admin.pharmacies.index'));

        $this->assertSame($p2->id, (int) session('pharmacy_id'));
    }

    public function test_non_owner_cannot_open_pharmacy_management(): void
    {
        $managerRole = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);
        $pharmacy = Pharmacy::query()->firstOrFail();
        $manager = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Manager',
            'email' => 'manager_switch@test.local',
            'password' => 'password',
        ]);
        $manager->roles()->sync([$managerRole->id]);

        $this->actingAs($manager)
            ->get(route('admin.pharmacies.index'))
            ->assertStatus(403);
    }
}
