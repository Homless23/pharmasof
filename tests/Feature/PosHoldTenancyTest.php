<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\PosHoldCart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosHoldTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_hold_number_is_unique_per_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Second Pharmacy',
            'code' => 'HOLD-2',
            'is_active' => true,
        ]);

        PosHoldCart::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'hold_number' => 'HOLD-00000001',
            'payload' => [],
        ]);

        PosHoldCart::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'hold_number' => 'HOLD-00000001',
            'payload' => [],
        ]);

        $this->assertSame(2, PosHoldCart::query()->count());
    }
}
