<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Support\CurrentPharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_approve_receive_purchase_order_posts_stock(): void
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        $managerRole = Role::query()->create(['name' => 'Manager', 'guard_name' => 'web']);
        $manager = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Manager',
            'email' => 'manager.po@test.local',
            'password' => 'password',
        ]);
        $manager->roles()->sync([$managerRole->id]);

        $supplier = Supplier::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Acme Supplier',
            'is_active' => true,
        ]);
        $medicine = Medicine::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'sku' => 'PO-TEST-001',
            'name' => 'PO Test Medicine',
            'reorder_level' => 10,
            'is_active' => true,
        ]);

        app(CurrentPharmacy::class)->set((int) $pharmacy->id);
        $service = app(PurchaseService::class);

        $order = $service->createOrder([
            'supplier_id' => $supplier->id,
            'ordered_at' => now()->toDateString(),
            'items' => [[
                'medicine_id' => $medicine->id,
                'ordered_qty' => 15,
                'unit_cost' => 2.5,
                'suggested_selling_price' => 4.0,
            ]],
        ], (int) $manager->id);

        $this->assertSame('draft', $order->status);
        $this->assertCount(1, $order->items);

        $order = $service->approveOrder($order, (int) $manager->id);
        $this->assertSame('approved', $order->status);

        $item = $order->items->firstOrFail();
        $order = $service->receiveOrder($order, [[
            'purchase_order_item_id' => $item->id,
            'received_qty' => 15,
            'batch_number' => 'PO-BATCH-001',
            'expiry_date' => now()->addDays(200)->toDateString(),
            'selling_price' => 4.0,
        ]], (int) $manager->id);

        $this->assertSame('received', $order->status);
        $this->assertDatabaseHas('batches', [
            'pharmacy_id' => $pharmacy->id,
            'medicine_id' => $medicine->id,
            'batch_number' => 'PO-BATCH-001',
            'quantity_received' => 15,
            'quantity_remaining' => 15,
        ]);

        $stock = (int) Batch::query()->where('medicine_id', $medicine->id)->sum('quantity_remaining');
        $this->assertSame(15, $stock);
    }
}
