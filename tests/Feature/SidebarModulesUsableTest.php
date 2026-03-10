<?php

namespace Tests\Feature;

use App\Models\BusinessContact;
use App\Models\InternalNotification;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VendorChat;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarModulesUsableTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_modules_are_usable_for_owner(): void
    {
        $pharmacy = Pharmacy::query()->firstOrFail();
        $ownerRole = Role::query()->create(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Owner User',
            'email' => 'owner.modules@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $supplier = Supplier::query()->create([
            'pharmacy_id' => $pharmacy->id,
            'name' => 'Chat Supplier',
            'is_active' => true,
        ]);

        $this->actingAs($owner)->get('/modules/configuration')->assertOk();
        $this->actingAs($owner)->post(route('modules.configuration.save'), [
            'sale_tax_rate' => 13,
            'sale_max_line_discount_pct' => 20,
            'sale_max_bill_discount_pct' => 10,
            'sale_max_cart_lines' => 60,
            'sale_high_total_threshold' => 2500,
            'inventory_near_expiry_days' => 45,
            'prescription_enforcement_mode' => 'strict',
            'branding_name' => 'PharmaSoft Pro',
            'branding_invoice_footer' => 'Thanks',
        ])->assertRedirect(route('modules.show', 'configuration'));
        $this->assertSame(13.0, (float) app(SettingService::class)->get('sale.tax_rate', 0));
        $this->assertSame(60, (int) app(SettingService::class)->get('sale.max_cart_lines', 0));

        $this->actingAs($owner)->get('/modules/contacts')->assertOk();
        $this->actingAs($owner)->post(route('modules.contacts.store'), [
            'name' => 'Dr. Jane',
            'type' => 'doctor',
            'phone' => '12345',
            'email' => 'jane@example.test',
            'address' => 'Main St',
        ])->assertRedirect(route('modules.show', 'contacts'));
        $contact = BusinessContact::query()->firstOrFail();
        $this->actingAs($owner)->post(route('modules.contacts.toggle', $contact))->assertRedirect(route('modules.show', 'contacts'));
        $this->assertFalse((bool) $contact->fresh()->is_active);

        $this->actingAs($owner)->get('/modules/notifications')->assertOk();
        $this->actingAs($owner)->post(route('modules.notifications.store'), [
            'title' => 'Stock warning',
            'message' => 'Review pending GRN',
            'severity' => 'warning',
        ])->assertRedirect(route('modules.show', 'notifications'));
        $notification = InternalNotification::query()->firstOrFail();
        $this->actingAs($owner)->post(route('modules.notifications.read', $notification))->assertRedirect(route('modules.show', 'notifications'));
        $this->assertTrue((bool) $notification->fresh()->is_read);

        $this->actingAs($owner)->get('/modules/vendor-chat')->assertOk();
        $this->actingAs($owner)->post(route('modules.vendor-chat.store'), [
            'supplier_id' => $supplier->id,
            'direction' => 'outbound',
            'subject' => 'Delivery follow-up',
            'message' => 'Please confirm ETA',
        ])->assertRedirect(route('modules.show', 'vendor-chat'));
        $this->assertDatabaseHas('vendor_chats', [
            'supplier_id' => $supplier->id,
            'subject' => 'Delivery follow-up',
        ]);
        $this->assertSame(1, VendorChat::query()->count());
    }
}
