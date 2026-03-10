<?php

namespace Tests\Unit;

use App\Services\LicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_license_activation_and_validation_with_grace_period(): void
    {
        $service = app(LicenseService::class);
        $service->activate('LIC-001', 'Demo Pharmacy', now()->subDays(3)->toImmutable());
        $this->assertTrue($service->validate());
    }

    public function test_invalid_signature_fails_validation(): void
    {
        $service = app(LicenseService::class);
        $service->activate('LIC-001', 'Demo Pharmacy', now()->addDays(30)->toImmutable());
        app(\App\Services\SettingService::class)->set('license.signature', 'tampered');
        $this->assertFalse($service->validate());
    }
}
