<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use App\Support\CurrentPharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchCorrectionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_correct_batch_with_reason_and_adjustment_log(): void
    {
        $manager = $this->seedManager();
        $medicine = Medicine::query()->create([
            'pharmacy_id' => $manager->pharmacy_id,
            'sku' => 'BATCH-CORR-001',
            'name' => 'Batch Correction Med',
            'reorder_level' => 2,
            'is_active' => true,
        ]);
        $batch = Batch::query()->create([
            'pharmacy_id' => $manager->pharmacy_id,
            'medicine_id' => $medicine->id,
            'batch_number' => 'BC-1',
            'quantity_received' => 20,
            'quantity_remaining' => 10,
            'purchase_price' => 4.00,
            'selling_price' => 6.00,
            'expiry_date' => now()->addDays(30)->toDateString(),
            'received_at' => now()->toDateString(),
        ]);

        $this->actingAs($manager)->post(route('inventory.batches.adjust', $batch), [
            'quantity_after' => 8,
            'expiry_date' => now()->addDays(40)->toDateString(),
            'purchase_price' => 4.25,
            'selling_price' => 6.50,
            'reason' => 'Cycle count variance and expiry update',
        ])->assertRedirect(route('inventory.batches.index'));

        $this->assertDatabaseHas('batches', [
            'id' => $batch->id,
            'quantity_remaining' => 8,
            'purchase_price' => '4.25',
            'selling_price' => '6.50',
        ]);
        $this->assertDatabaseHas('inventory_adjustments', [
            'batch_id' => $batch->id,
            'medicine_id' => $medicine->id,
            'quantity_before' => 10,
            'quantity_after' => 8,
            'quantity_delta' => -2,
            'reason' => 'Cycle count variance and expiry update',
        ]);
    }

    private function seedManager(): User
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        app(CurrentPharmacy::class)->set((int) $pharmacy->id);

        $role = Role::query()->firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $manager = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Inventory Manager',
            'email' => 'inventory.manager@test.local',
            'password' => 'password',
        ]);
        $manager->roles()->sync([$role->id]);

        return $manager;
    }
}
