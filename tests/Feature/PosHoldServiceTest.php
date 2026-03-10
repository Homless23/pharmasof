<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PosHoldService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosHoldServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_hold_and_resume_payload_cycle(): void
    {
        $user = User::factory()->create();

        $hold = app(PosHoldService::class)->hold([
            'cart' => [
                ['medicine_id' => 1, 'quantity' => 2, 'unit_price' => 10, 'line_discount' => 0, 'tax_exempt' => false],
            ],
            'payment_method' => 'cash',
            'paid_amount' => 20,
        ], $user->id, 'Counter 1');

        $this->assertNotNull($hold->id);
        $this->assertStringStartsWith('HOLD-', $hold->hold_number);

        $resumed = app(PosHoldService::class)->consume($hold->id);
        $this->assertNotNull($resumed);
        $this->assertSame('Counter 1', $resumed->label);
        $this->assertNull(\App\Models\PosHoldCart::query()->find($hold->id));
    }
}
