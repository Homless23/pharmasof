<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\PosCheckoutQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosQueueTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_idempotency_key_is_unique_per_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Second Pharmacy',
            'code' => 'Q-2',
            'is_active' => true,
        ]);

        PosCheckoutQueue::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'idempotency_key' => 'idem-123',
            'payload' => [],
            'status' => 'pending',
            'attempts' => 0,
        ]);

        PosCheckoutQueue::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'idempotency_key' => 'idem-123',
            'payload' => [],
            'status' => 'pending',
            'attempts' => 0,
        ]);

        $this->assertSame(2, PosCheckoutQueue::query()->count());
    }
}
