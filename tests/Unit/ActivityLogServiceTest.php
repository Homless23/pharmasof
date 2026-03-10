<?php

namespace Tests\Unit;

use App\Services\ActivityLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_pii_is_masked_in_activity_log(): void
    {
        app(ActivityLogService::class)->log(
            'updated',
            'patients',
            104,
            [
                'first_name' => 'John',
                'phone_number' => '1234567890',
                'medical_history' => 'Hypertension',
                'allergies' => 'Penicillin',
            ],
            [
                'first_name' => 'Jane',
                'phone_number' => '0987654321',
                'medical_history' => 'Diabetes',
                'allergies' => 'Sulfa',
            ],
        );

        $row = \App\Models\ActivityLog::query()->firstOrFail();
        $this->assertSame('[MASKED]', $row->old_values['first_name']);
        $this->assertSame('[MASKED]', $row->new_values['phone_number']);
        $this->assertSame('[MASKED]', $row->old_values['medical_history']);
        $this->assertSame('[MASKED]', $row->new_values['allergies']);
        $this->assertStringContainsString('Patient #104', $row->summary);
    }
}
