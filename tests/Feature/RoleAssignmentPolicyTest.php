<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAssignmentPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cannot_assign_owner_with_other_roles(): void
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        $ownerRole = Role::query()->create(['name' => 'Owner', 'guard_name' => 'web']);
        $managerRole = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Owner',
            'email' => 'owner.policy@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $response = $this->actingAs($owner)->post(route('admin.users.store'), [
            'name' => 'Bad Combo',
            'email' => 'bad.combo@test.local',
            'password' => 'password123',
            'role_ids' => [$ownerRole->id, $managerRole->id],
        ]);

        $response->assertSessionHasErrors('role_ids');
    }

    public function test_owner_can_create_manager_in_switched_context(): void
    {
        $main = Pharmacy::query()->firstOrFail();
        $branch = Pharmacy::query()->create(['name' => 'Branch', 'code' => 'B-CTX', 'is_active' => true]);
        $ownerRole = Role::query()->create(['name' => 'Owner', 'guard_name' => 'web']);
        $managerRole = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $main->id,
            'name' => 'Owner',
            'email' => 'owner.context@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $this->actingAs($owner)
            ->post(route('admin.pharmacies.switch'), ['pharmacy_id' => $branch->id])
            ->assertRedirect(route('admin.pharmacies.index'));

        $this->actingAs($owner)->post(route('admin.users.store'), [
            'name' => 'Branch Manager',
            'email' => 'branch.manager@test.local',
            'password' => 'password123',
            'role_ids' => [$managerRole->id],
        ])->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('email', 'branch.manager@test.local')->firstOrFail();
        $this->assertSame((int) $branch->id, (int) $created->pharmacy_id);
    }

    public function test_owner_has_global_access_on_role_middleware(): void
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        $ownerRole = Role::query()->create(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Owner',
            'email' => 'owner.global@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $this->actingAs($owner)
            ->get('/reports?type=sales')
            ->assertOk();
    }
}
