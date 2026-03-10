<?php

namespace Tests\Feature;

use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleReceiptTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_is_scoped_to_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Receipt Pharmacy',
            'code' => 'RCPT-2',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner Receipt',
            'email' => 'owner.receipt@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $sale = Sale::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'sale_number' => 'SALE-R-001',
            'sold_by' => $owner->id,
            'subtotal' => 10,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 10,
            'status' => 'completed',
            'sold_at' => now(),
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->get(route('sales.receipt', $sale))
            ->assertForbidden();
    }
}
