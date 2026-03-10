<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_csv_export_contains_metadata_checksum(): void
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        $managerRole = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);
        $manager = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Manager',
            'email' => 'manager.audit.export@test.local',
            'password' => 'password',
        ]);
        $manager->roles()->sync([$managerRole->id]);

        ActivityLog::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'user_id' => $manager->id,
            'event' => 'updated',
            'summary' => 'Updated Medicine #1',
            'table_name' => 'medicines',
            'record_id' => 1,
            'old_values' => ['name' => 'Old'],
            'new_values' => ['name' => 'New'],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($manager)->get(route('admin.audit-logs.export-csv'));
        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=utf-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('checksum_sha256', $csv);
        $this->assertStringContainsString('metadata', $csv);
    }

    public function test_audit_pdf_export_downloads_file(): void
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        $managerRole = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);
        $manager = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Manager',
            'email' => 'manager.audit.pdf@test.local',
            'password' => 'password',
        ]);
        $manager->roles()->sync([$managerRole->id]);

        $response = $this->actingAs($manager)->get(route('admin.audit-logs.export-pdf'));
        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}
