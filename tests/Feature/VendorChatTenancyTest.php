<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VendorChat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorChatTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_chat_requires_supplier_in_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Vendor Chat Pharmacy',
            'code' => 'VCHAT-2',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner Vendor',
            'email' => 'owner.vendor@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $supplierA = Supplier::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Supplier A',
            'is_active' => true,
        ]);
        Supplier::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'name' => 'Supplier B',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->post(route('modules.vendor-chat.store'), [
                'supplier_id' => $supplierA->id,
                'direction' => 'outbound',
                'subject' => 'Order',
                'message' => 'Message body',
            ])
            ->assertSessionHasErrors('supplier_id');

        $this->assertDatabaseMissing('vendor_chats', [
            'supplier_id' => $supplierA->id,
        ]);
    }
}
