<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_integrity_audit_passes_on_clean_database(): void
    {
        $exit = $this->artisan('app:inventory-integrity-audit');
        $exit->expectsOutput('inventory-integrity-audit: PASS');
        $exit->assertExitCode(0);
    }

    public function test_reconciliation_csv_contains_metadata_checksum(): void
    {
        $role = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);
        $user = User::query()->create([
            'name' => 'Manager',
            'email' => 'manager_reports@test.local',
            'password' => 'password',
        ]);
        $user->roles()->sync([$role->id]);

        $response = $this
            ->actingAs($user)
            ->get('/reports/export/csv?type=reconciliation&from=2026-01-01&to=2026-01-31');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=utf-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('checksum_sha256', $csv);
        $this->assertStringContainsString('metadata', $csv);
    }
}
