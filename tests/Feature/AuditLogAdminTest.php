<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_change_is_logged_and_visible_in_admin_audit_screen(): void
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        $ownerRole = Role::query()->create(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Owner',
            'email' => 'owner.audit@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $this->actingAs($owner);
        Medicine::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'sku' => 'AUD-001',
            'name' => 'Audit Test Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'created',
            'table_name' => 'medicines',
        ]);

        $this->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Audit Logs')
            ->assertSee('medicines');
    }
}
