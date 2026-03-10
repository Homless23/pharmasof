<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\PosCheckoutQueue;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosQueueControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_index_is_scoped_to_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Other Pharmacy',
            'code' => 'POSQ-2',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Queue Owner',
            'email' => 'queue.owner@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $entryA = PosCheckoutQueue::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'idempotency_key' => 'queue-a',
            'queued_by' => $owner->id,
            'payload' => [],
            'status' => 'pending',
            'attempts' => 0,
        ]);

        $entryB = PosCheckoutQueue::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'idempotency_key' => 'queue-b',
            'queued_by' => $owner->id,
            'payload' => [],
            'status' => 'pending',
            'attempts' => 0,
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyA->id])
            ->get(route('admin.pos-queue.index'))
            ->assertOk()
            ->assertSee('#'.$entryA->id)
            ->assertDontSee('#'.$entryB->id);
    }

    public function test_replay_one_rejects_other_pharmacy_entry(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Other Pharmacy',
            'code' => 'POSQ-3',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Queue Owner Two',
            'email' => 'queue.owner2@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $entryB = PosCheckoutQueue::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'idempotency_key' => 'queue-b2',
            'queued_by' => $owner->id,
            'payload' => [],
            'status' => 'pending',
            'attempts' => 0,
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyA->id])
            ->post(route('admin.pos-queue.replay-one', $entryB))
            ->assertNotFound();
    }
}
