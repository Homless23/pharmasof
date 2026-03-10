<?php

namespace Tests\Feature;

use App\Models\BusinessContact;
use App\Models\Pharmacy;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_contacts_list_is_scoped_to_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Contacts B',
            'code' => 'CONT-B',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner Contacts',
            'email' => 'owner.contacts@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $contactA = BusinessContact::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Contact A',
            'type' => 'customer',
            'is_active' => true,
        ]);
        $contactB = BusinessContact::query()->create([
            'pharmacy_id' => $pharmacyB->id,
            'name' => 'Contact B',
            'type' => 'supplier',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->get(route('modules.show', 'contacts'))
            ->assertOk()
            ->assertSee($contactB->name)
            ->assertDontSee($contactA->name);
    }

    public function test_contact_toggle_is_scoped_to_current_pharmacy(): void
    {
        $pharmacyA = Pharmacy::query()->firstOrFail();
        $pharmacyB = Pharmacy::query()->create([
            'name' => 'Contacts C',
            'code' => 'CONT-C',
            'is_active' => true,
        ]);

        $ownerRole = Role::query()->firstOrCreate(['name' => 'Owner', 'guard_name' => 'web']);
        $owner = User::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Owner Contacts Toggle',
            'email' => 'owner.contacts.toggle@test.local',
            'password' => 'password',
        ]);
        $owner->roles()->sync([$ownerRole->id]);

        $contact = BusinessContact::query()->create([
            'pharmacy_id' => $pharmacyA->id,
            'name' => 'Contact Toggle',
            'type' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->withSession(['pharmacy_id' => $pharmacyB->id])
            ->post(route('modules.contacts.toggle', $contact))
            ->assertForbidden();
    }
}
