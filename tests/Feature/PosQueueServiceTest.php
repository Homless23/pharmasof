<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\PosCheckoutQueue;
use App\Models\Role;
use App\Models\User;
use App\Services\PosQueueService;
use App\Support\CurrentPharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PosQueueServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_enqueue_and_replay_creates_sale_and_marks_entry_processed(): void
    {
        $cashierRole = Role::query()->create(['name' => 'Cashier', 'guard_name' => 'web']);
        $cashier = User::query()->create([
            'name' => 'Cashier',
            'email' => 'cashier_queue@test.local',
            'password' => 'password',
        ]);
        $cashier->roles()->sync([$cashierRole->id]);

        $medicine = Medicine::query()->create([
            'sku' => 'Q-TEST-1',
            'name' => 'Queue Test Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'medicine_id' => $medicine->id,
            'batch_number' => 'Q1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(100)->toDateString(),
        ]);

        $queue = app(PosQueueService::class)->enqueueCheckout([
            'idempotency_key' => 'queue-case-1',
            'sold_by' => $cashier->id,
            'lines' => [[
                'medicine_id' => $medicine->id,
                'quantity' => 2,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ], $cashier->id, 'connection refused');

        $this->assertSame('pending', $queue->status);
        $processed = app(PosQueueService::class)->replayOne($queue);
        $this->assertSame('processed', $processed->status);
        $this->assertNotNull($processed->sale_id);
    }

    public function test_transient_error_detection_for_queue_fallback(): void
    {
        $service = app(PosQueueService::class);
        $this->assertTrue($service->shouldQueueFallback(new RuntimeException('SQLSTATE[08S01] Lost connection to MySQL server')));
        $this->assertFalse($service->shouldQueueFallback(new RuntimeException('Approval by Manager/Owner is required for this sale.')));
    }

    public function test_replay_pending_is_scoped_to_given_pharmacy(): void
    {
        $cashierRole = Role::query()->firstOrCreate(['name' => 'Cashier', 'guard_name' => 'web']);
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Queue Branch B',
            'code' => 'QB2',
            'is_active' => true,
        ]);

        $cashierA = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Cashier A',
            'email' => 'cashier_a_queue@test.local',
            'password' => 'password',
        ]);
        $cashierA->roles()->sync([$cashierRole->id]);

        $cashierB = User::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'name' => 'Cashier B',
            'email' => 'cashier_b_queue@test.local',
            'password' => 'password',
        ]);
        $cashierB->roles()->sync([$cashierRole->id]);

        $medicineA = Medicine::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'sku' => 'Q-SCOPE-A',
            'name' => 'Queue Scope A',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'medicine_id' => $medicineA->id,
            'batch_number' => 'QA1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(40)->toDateString(),
        ]);

        $medicineB = Medicine::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'sku' => 'Q-SCOPE-B',
            'name' => 'Queue Scope B',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'medicine_id' => $medicineB->id,
            'batch_number' => 'QB1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 2,
            'expiry_date' => now()->addDays(40)->toDateString(),
        ]);

        app(CurrentPharmacy::class)->set((int) $pharmacyA->id);
        app(PosQueueService::class)->enqueueCheckout([
            'idempotency_key' => 'queue-scope-a',
            'sold_by' => $cashierA->id,
            'lines' => [[
                'medicine_id' => $medicineA->id,
                'quantity' => 1,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ], $cashierA->id, 'transient');

        app(CurrentPharmacy::class)->set((int) $pharmacyB->id);
        app(PosQueueService::class)->enqueueCheckout([
            'idempotency_key' => 'queue-scope-b',
            'sold_by' => $cashierB->id,
            'lines' => [[
                'medicine_id' => $medicineB->id,
                'quantity' => 1,
                'unit_price' => 2,
                'line_discount' => 0,
            ]],
        ], $cashierB->id, 'transient');

        $processed = app(PosQueueService::class)->replayPending(50, (int) $pharmacyA->id);
        $this->assertSame(1, $processed);

        $entryA = PosCheckoutQueue::query()->withoutGlobalScopes()->where('idempotency_key', 'queue-scope-a')->firstOrFail();
        $entryB = PosCheckoutQueue::query()->withoutGlobalScopes()->where('idempotency_key', 'queue-scope-b')->firstOrFail();

        $this->assertSame('processed', $entryA->status);
        $this->assertSame('pending', $entryB->status);
    }
}
