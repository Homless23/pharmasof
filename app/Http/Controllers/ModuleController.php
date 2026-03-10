<?php

namespace App\Http\Controllers;

use App\Models\BusinessContact;
use App\Models\InternalNotification;
use App\Models\Supplier;
use App\Models\VendorChat;
use App\Services\SettingService;
use App\Support\CurrentPharmacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ModuleController extends Controller
{
    public function show(string $module, SettingService $settings)
    {
        return match ($module) {
            'configuration' => $this->showConfiguration($settings),
            'contacts' => $this->showContacts(),
            'notifications' => $this->showNotifications(),
            'vendor-chat' => $this->showVendorChat(),
            default => abort(404),
        };
    }

    public function saveConfiguration(Request $request, SettingService $settings): RedirectResponse
    {
        $this->ensureRole($request, ['Owner', 'Manager']);

        $validated = $request->validate([
            'sale_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'sale_max_line_discount_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'sale_max_bill_discount_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'sale_max_cart_lines' => ['required', 'integer', 'min:1', 'max:500'],
            'sale_high_total_threshold' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'inventory_near_expiry_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'prescription_enforcement_mode' => ['required', 'in:strict,relaxed'],
            'branding_name' => ['required', 'string', 'max:150'],
            'branding_invoice_footer' => ['nullable', 'string', 'max:500'],
            'system_currency' => ['nullable', 'in:USD,NPR'],
            'system_currency_rate_npr' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $settings->set('sale.tax_rate', (float) $validated['sale_tax_rate']);
        $settings->set('sale.max_line_discount_pct', (float) $validated['sale_max_line_discount_pct']);
        $settings->set('sale.max_bill_discount_pct', (float) $validated['sale_max_bill_discount_pct']);
        $settings->set('sale.max_cart_lines', (int) $validated['sale_max_cart_lines']);
        $settings->set('sale.high_total_threshold', (float) $validated['sale_high_total_threshold']);
        $settings->set('inventory.near_expiry_days', (int) $validated['inventory_near_expiry_days']);
        $settings->set('prescription.enforcement_mode', (string) $validated['prescription_enforcement_mode']);
        $settings->set('branding.name', (string) $validated['branding_name']);
        $settings->set('branding.invoice_footer', (string) ($validated['branding_invoice_footer'] ?? ''));
        $settings->set('system.currency', (string) ($validated['system_currency'] ?? $settings->get('system.currency', 'USD')));
        $settings->set('system.currency_rate_npr', (float) ($validated['system_currency_rate_npr'] ?? $settings->get('system.currency_rate_npr', 135.0)));

        return redirect()->route('modules.show', 'configuration')->with('status', 'Configuration updated.');
    }

    public function storeContact(Request $request): RedirectResponse
    {
        $this->ensureRole($request, ['Owner', 'Manager', 'Pharmacist']);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:supplier,customer,doctor,other'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        BusinessContact::query()->create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('modules.show', 'contacts')->with('status', 'Contact added.');
    }

    public function toggleContact(BusinessContact $contact): RedirectResponse
    {
        abort_if(
            $contact->pharmacy_id !== app(CurrentPharmacy::class)->id(),
            403
        );

        $contact->update(['is_active' => ! (bool) $contact->is_active]);
        return redirect()->route('modules.show', 'contacts')->with('status', 'Contact status updated.');
    }

    public function storeNotification(Request $request): RedirectResponse
    {
        $this->ensureRole($request, ['Owner', 'Manager', 'Pharmacist']);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:3000'],
            'severity' => ['required', 'in:info,warning,critical'],
        ]);

        InternalNotification::query()->create([
            'title' => $validated['title'],
            'message' => $validated['message'],
            'severity' => $validated['severity'],
            'is_read' => false,
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('modules.show', 'notifications')->with('status', 'Notification posted.');
    }

    public function markNotificationRead(InternalNotification $notification, Request $request): RedirectResponse
    {
        $notification->update([
            'is_read' => true,
            'read_by' => $request->user()?->id,
            'read_at' => now(),
        ]);

        return redirect()->route('modules.show', 'notifications')->with('status', 'Notification marked as read.');
    }

    public function storeVendorChat(Request $request): RedirectResponse
    {
        $this->ensureRole($request, ['Owner', 'Manager', 'Pharmacist']);
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();

        $validated = $request->validate([
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where('pharmacy_id', $pharmacyId),
            ],
            'direction' => ['required', 'in:outbound,inbound'],
            'subject' => ['nullable', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        VendorChat::query()->create([
            'supplier_id' => $validated['supplier_id'] ?? null,
            'direction' => $validated['direction'],
            'subject' => $validated['subject'] ?? null,
            'message' => $validated['message'],
            'sent_by' => $request->user()?->id,
            'sent_at' => now(),
        ]);

        return redirect()->route('modules.show', 'vendor-chat')->with('status', 'Vendor chat entry saved.');
    }

    private function showConfiguration(SettingService $settings)
    {
        return view('modules.configuration', [
            'settings' => [
                'sale_tax_rate' => $settings->get('sale.tax_rate', 0),
                'sale_max_line_discount_pct' => $settings->get('sale.max_line_discount_pct', 25),
                'sale_max_bill_discount_pct' => $settings->get('sale.max_bill_discount_pct', 20),
                'sale_max_cart_lines' => $settings->get('sale.max_cart_lines', 40),
                'sale_high_total_threshold' => $settings->get('sale.high_total_threshold', 1000),
                'inventory_near_expiry_days' => $settings->get('inventory.near_expiry_days', 60),
                'prescription_enforcement_mode' => $settings->get('prescription.enforcement_mode', 'strict'),
                'branding_name' => $settings->get('branding.name', 'PharmaSoft'),
                'branding_invoice_footer' => $settings->get('branding.invoice_footer', ''),
                'system_currency' => $settings->get('system.currency', 'USD'),
                'system_currency_rate_npr' => $settings->get('system.currency_rate_npr', 135.0),
            ],
        ]);
    }

    private function showContacts()
    {
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();

        return view('modules.contacts', [
            'rows' => BusinessContact::query()
                ->where('pharmacy_id', $pharmacyId)
                ->orderBy('name')
                ->limit(400)
                ->get(),
        ]);
    }

    private function showNotifications()
    {
        return view('modules.notifications', [
            'rows' => InternalNotification::query()->with('creator', 'reader')->orderByDesc('id')->limit(300)->get(),
        ]);
    }

    private function showVendorChat()
    {
        return view('modules.vendor-chat', [
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'rows' => VendorChat::query()->with('supplier', 'sender')->orderByDesc('id')->limit(300)->get(),
        ]);
    }

    private function ensureRole(Request $request, array $roles): void
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }
        if ($user->hasRole('Owner')) {
            return;
        }
        foreach ($roles as $role) {
            if ($user->hasRole($role)) {
                return;
            }
        }
        abort(403, 'Insufficient role for this action.');
    }
}
