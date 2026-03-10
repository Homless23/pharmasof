<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_user_filter_is_scoped_to_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Second Pharmacy',
            'code' => 'AL-2',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Audit Owner',
            'email' => 'audit.owner@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $userA = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'User A',
            'email' => 'user.a@test.local',
            'password' => 'password',
        ]);
        $userB = User::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'name' => 'User B',
            'email' => 'user.b@test.local',
            'password' => 'password',
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee($userB->name)
            ->assertDontSee($userA->name);
    }
}
