@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--config"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-settings&quot;><path d=&quot;M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z&quot;/><circle cx=&quot;12&quot; cy=&quot;12&quot; r=&quot;3&quot;/></svg>'"
    title="System Configuration"
    subtitle="Global parameters and setup"
/>

<div class="pos-grid stagger">
    <section class="pos-main">
        <form method="POST" action="{{ route('modules.configuration.save') }}">
            @csrf
            
            <div class="card" style="margin-bottom: 24px;">
                <h3 style="margin-top: 0; color: var(--clr-brand); display: flex; align-items: center; gap: 8px;">
                    {!! '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-cart"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>' !!}
                    Point of Sale & Payments
                </h3>
                <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                    <div class="field" style="flex: 1; min-width: 200px;">
                        <label>Default Tax Rate (%) *</label>
                        <input type="number" step="0.01" min="0" max="100" name="sale_tax_rate" required value="{{ $settings['sale_tax_rate'] }}">
                    </div>
                    <div class="field" style="flex: 1; min-width: 200px;">
                        <label>Max Line Discount (%) *</label>
                        <input type="number" step="0.01" min="0" max="100" name="sale_max_line_discount_pct" required value="{{ $settings['sale_max_line_discount_pct'] }}">
                    </div>
                    <div class="field" style="flex: 1; min-width: 200px;">
                        <label>Max Bill Discount (%) *</label>
                        <input type="number" step="0.01" min="0" max="100" name="sale_max_bill_discount_pct" required value="{{ $settings['sale_max_bill_discount_pct'] }}">
                    </div>
                </div>
                <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                    <div class="field" style="flex: 1; min-width: 200px;">
                        <label>High Total Warning Threshold ($) *</label>
                        <input type="number" step="0.01" min="0" name="sale_high_total_threshold" required value="{{ $settings['sale_high_total_threshold'] }}">
                        <small style="color: var(--clr-text-muted);">Triggers warning on POS for large cash amounts.</small>
                    </div>
                    <div class="field" style="flex: 1; min-width: 200px;">
                        <label>Max Cart Items *</label>
                        <input type="number" min="1" max="500" name="sale_max_cart_lines" required value="{{ $settings['sale_max_cart_lines'] }}">
                        <small style="color: var(--clr-text-muted);">Limits items per transaction for performance.</small>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-bottom: 24px;">
                <h3 style="margin-top: 0; color: var(--clr-brand); display: flex; align-items: center; gap: 8px;">
                    {!! '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-settings"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>' !!}
                    Inventory & Compliance
                </h3>
                <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                    <div class="field" style="flex: 1; min-width: 200px;">
                        <label>Near Expiry Alert Threshold (Days) *</label>
                        <input type="number" min="0" max="3650" name="inventory_near_expiry_days" required value="{{ $settings['inventory_near_expiry_days'] }}">
                    </div>
                    <div class="field" style="flex: 1; min-width: 200px;">
                        <label>Prescription Enforcement Mode *</label>
                        <select name="prescription_enforcement_mode" required>
                            <option value="relaxed" {{ $settings['prescription_enforcement_mode'] === 'relaxed' ? 'selected' : '' }}>Relaxed (Warning only)</option>
                            <option value="strict" {{ $settings['prescription_enforcement_mode'] === 'strict' ? 'selected' : '' }}>Strict (Block checkout without valid Rx)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-bottom: 24px;">
                <h3 style="margin-top: 0; color: var(--clr-brand); display: flex; align-items: center; gap: 8px;">
                    {!! '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-coins"><circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/></svg>' !!}
                    Currency & Localization
                </h3>
                <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                    <div class="field" style="flex: 1; min-width: 200px;">
                        <label>System Currency *</label>
                        <select name="system_currency" required>
                            <option value="USD" {{ $settings['system_currency'] === 'USD' ? 'selected' : '' }}>USD ($)</option>
                            <option value="NPR" {{ $settings['system_currency'] === 'NPR' ? 'selected' : '' }}>NPR (Rs)</option>
                        </select>
                    </div>
                    <div class="field" style="flex: 1; min-width: 200px;">
                        <label>Exchange Rate (1 USD = X NPR) *</label>
                        <input type="number" step="0.01" min="0.01" name="system_currency_rate_npr" required value="{{ $settings['system_currency_rate_npr'] }}">
                    </div>
                </div>
            </div>

            <div class="card" style="margin-bottom: 24px;">
                <h3 style="margin-top: 0; color: var(--clr-brand); display: flex; align-items: center; gap: 8px;">
                    {!! '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-tag"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg>' !!}
                    Receipt Branding
                </h3>
                <div class="field">
                    <label>Pharmacy Brand Name *</label>
                    <input type="text" name="branding_name" required value="{{ $settings['branding_name'] }}">
                </div>
                <div class="field">
                    <label>Receipt Footer Text</label>
                    <textarea name="branding_invoice_footer" rows="3">{{ $settings['branding_invoice_footer'] }}</textarea>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="padding: 12px 24px; font-size: 16px;">
                {!! '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-save" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/></svg>' !!}
                Save Configuration
            </button>
        </form>
    </section>
    
    <aside class="pos-summary">
        <h3>Configuration Info</h3>
        <p style="color: var(--clr-text-soft); font-size: 13px; line-height: 1.5;">
            These settings affect global business rules for {{ $settings['branding_name'] }}. Changes made here take effect immediately for all active cashiers and administrative panels. Double check percentage values before saving.
        </p>
    </aside>
</div>
@endsection
