<?php

namespace Tests\Feature;

use App\Livewire\PosTerminal;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use App\Services\SettingService;
use App\Support\CurrentPharmacy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PosTerminalHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_medicine_without_sellable_stock_does_not_crash_or_add_cart_line(): void
    {
        [$user] = $this->seedCashier();
        $medicine = Medicine::query()->create([
            'pharmacy_id' => $user->pharmacy_id,
            'sku' => 'ZERO-STOCK-1',
            'name' => 'Zero Stock',
            'reorder_level' => 2,
            'is_active' => true,
        ]);

        Livewire::actingAs($user)
            ->test(PosTerminal::class)
            ->call('addMedicine', $medicine->id)
            ->assertSet('cart', []);
    }

    public function test_checkout_is_blocked_when_cart_quantity_exceeds_available_stock(): void
    {
        [$user] = $this->seedCashier();
        $medicine = Medicine::query()->create([
            'pharmacy_id' => $user->pharmacy_id,
            'sku' => 'STOCK-LIMIT-1',
            'name' => 'Stock Limit Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'pharmacy_id' => $user->pharmacy_id,
            'medicine_id' => $medicine->id,
            'batch_number' => 'SL-1',
            'quantity_received' => 2,
            'quantity_remaining' => 2,
            'purchase_price' => 1,
            'selling_price' => 3,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        $component = Livewire::actingAs($user)
            ->test(PosTerminal::class)
            ->call('addMedicine', $medicine->id)
            ->set('cart.'.$medicine->id.'.quantity', 3)
            ->set('paidAmount', 100);

        $blockers = $component->get('checkoutBlockers');
        $this->assertContains('Stock Limit Med has insufficient sellable stock (2 available).', $blockers);
        $component->assertSet('canCheckout', false);

        $component->call('completeSale');
        $this->assertSame(0, Sale::query()->count());
    }

    public function test_bill_discount_above_subtotal_is_blocked_before_checkout(): void
    {
        [$user] = $this->seedCashier();
        $medicine = Medicine::query()->create([
            'pharmacy_id' => $user->pharmacy_id,
            'sku' => 'DISC-CAP-1',
            'name' => 'Discount Cap Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'pharmacy_id' => $user->pharmacy_id,
            'medicine_id' => $medicine->id,
            'batch_number' => 'DC-1',
            'quantity_received' => 5,
            'quantity_remaining' => 5,
            'purchase_price' => 1,
            'selling_price' => 4,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        $component = Livewire::actingAs($user)
            ->test(PosTerminal::class)
            ->call('addMedicine', $medicine->id)
            ->set('billDiscount', 10)
            ->set('paidAmount', 100);

        $blockers = $component->get('checkoutBlockers');
        $this->assertContains('Bill discount cannot exceed subtotal.', $blockers);
        $component->assertSet('canCheckout', false);
    }

    public function test_cart_line_cap_blocks_adding_new_line(): void
    {
        [$user] = $this->seedCashier();
        app(SettingService::class)->set('sale.max_cart_lines', 1);

        $first = Medicine::query()->create([
            'pharmacy_id' => $user->pharmacy_id,
            'sku' => 'CAP-1',
            'name' => 'Cap One',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        $second = Medicine::query()->create([
            'pharmacy_id' => $user->pharmacy_id,
            'sku' => 'CAP-2',
            'name' => 'Cap Two',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        foreach ([$first, $second] as $medicine) {
            Batch::query()->create([
                'pharmacy_id' => $user->pharmacy_id,
                'medicine_id' => $medicine->id,
                'batch_number' => 'CAP-'.$medicine->id,
                'quantity_received' => 5,
                'quantity_remaining' => 5,
                'purchase_price' => 1,
                'selling_price' => 2,
                'expiry_date' => now()->addDays(30)->toDateString(),
            ]);
        }

        $component = Livewire::actingAs($user)
            ->test(PosTerminal::class)
            ->call('addMedicine', $first->id)
            ->call('addMedicine', $second->id);

        $cart = $component->get('cart');
        $this->assertCount(1, $cart);
        $this->assertArrayHasKey((string) $first->id, $cart);
        $this->assertArrayNotHasKey((string) $second->id, $cart);
    }

    public function test_high_total_requires_explicit_cashier_confirmation_before_checkout(): void
    {
        [$user] = $this->seedCashier();
        app(SettingService::class)->set('sale.high_total_threshold', 1);

        $medicine = Medicine::query()->create([
            'pharmacy_id' => $user->pharmacy_id,
            'sku' => 'HIGH-TOTAL-1',
            'name' => 'High Total Med',
            'reorder_level' => 1,
            'is_active' => true,
        ]);
        Batch::query()->create([
            'pharmacy_id' => $user->pharmacy_id,
            'medicine_id' => $medicine->id,
            'batch_number' => 'HT-1',
            'quantity_received' => 10,
            'quantity_remaining' => 10,
            'purchase_price' => 1,
            'selling_price' => 5,
            'expiry_date' => now()->addDays(30)->toDateString(),
        ]);

        $component = Livewire::actingAs($user)
            ->test(PosTerminal::class)
            ->call('addMedicine', $medicine->id)
            ->set('paidAmount', 100);

        $this->assertTrue((bool) $component->get('requiresHighTotalConfirmation'));
        $blockers = $component->get('checkoutBlockers');
        $this->assertContains('Confirm unusually high total before checkout.', $blockers);

        $component->call('completeSale');
        $this->assertSame(0, Sale::query()->count());

        $component->set('highTotalConfirmed', true)->call('completeSale');
        $this->assertSame(1, Sale::query()->count());
    }

    public function test_paid_amount_input_is_bound_to_paid_amount_property(): void
    {
        [$user] = $this->seedCashier();

        Livewire::actingAs($user)
            ->test(PosTerminal::class)
            ->assertSee('wire:model.live="paidAmount"', false);
    }

    private function seedCashier(): array
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        app(CurrentPharmacy::class)->set((int) $pharmacy->id);

        $cashierRole = Role::query()->firstOrCreate(['name' => 'Cashier', 'guard_name' => 'web']);
        $cashier = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'POS Cashier',
            'email' => uniqid('pos-cashier-', true).'@test.local',
            'password' => 'password',
        ]);
        $cashier->roles()->sync([$cashierRole->id]);

        return [$cashier];
    }
}
