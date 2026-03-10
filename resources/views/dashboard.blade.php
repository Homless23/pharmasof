@extends('layouts.dashboard')

@section('content')
@php
    $dashboardRevenue = app(\App\Services\CurrencyService::class)->format((float) $todaySales);
@endphp
<x-page-hero
    page-class="page--dashboard"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-activity&quot;><path d=&quot;M22 12h-4l-3 9L9 3l-3 9H2&quot;/></svg>'"
    title="Pharmacy Output Console"
    :subtitle="'<span data-en=&quot;Today&#39;s Revenue&quot; data-np=&quot;आजको आम्दानी&quot;>Today&#39;s Revenue</span>: <strong style=&quot;color: var(--clr-brand);&quot;>' . e($dashboardRevenue) . '</strong>'"
>
    <x-slot:actions>
        <form method="POST" action="/admin/backups/export">
            @csrf
            <button type="submit" class="btn btn-soft">
                {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-database-backup" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 12a9 3 0 0 0 5 2.69"/><path d="M21 9v10a9 3 0 0 1-9 3 9 3 0 0 1-9-3v-5"/><path d="M3 5v14a9 3 0 0 0 9 3 9 3 0 0 0 9-3V5"/><path d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>' !!}
                Backup System State
            </button>
        </form>
    </x-slot:actions>
</x-page-hero>

<div class="pos-grid stagger">
    <section class="pos-main">
        <h2 style="margin-top: 0;" data-en="Smart Reorder Intelligence" data-np="स्मार्ट पुनः अर्डर">Smart Reorder Intelligence</h2>
        <div style="display: grid; gap: 16px;">
            @forelse($reorderSuggestions as $reorder)
                <div class="card {{ $reorder->urgency === 'critical' ? 'action-card action-card--urgent' : ($reorder->urgency === 'warning' ? 'action-card' : 'action-card action-card--info') }}">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div>
                            <div style="font-size: 18px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                {!! '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trending-down"><polyline points="22 17 13.5 8.5 8.5 13.5 2 7"/><polyline points="16 17 22 17 22 11"/></svg>' !!}
                                {{ $reorder->medicine_name ?? 'Unknown' }}
                                <span class="pill {{ $reorder->urgency === 'critical' ? 'pill-warn' : ($reorder->urgency === 'warning' ? 'pill-active' : '') }}" style="font-size: 11px; padding: 2px 6px;">
                                    {{ strtoupper($reorder->urgency) }}
                                </span>
                            </div>
                            <div style="color: var(--clr-text-soft); font-size: 13px; margin-top: 6px;">
                                Velocity: <strong>{{ number_format($reorder->velocityPerDay, 1) }}</strong> units/day | Exhaustion in: <strong>{{ number_format($reorder->daysUntilStockout, 0) }}</strong> days
                            </div>
                            <div class="velocity-bar" style="margin-top: 12px; width: 100%; max-width: 300px; height: 8px; background: var(--clr-border); border-radius: 4px; overflow: hidden; display: flex;">
                                <div style="background: var(--clr-brand); width: {{ min(100, max(5, ($reorder->totalStock / max(1, $reorder->suggestedQty)) * 100)) }}%;"></div>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 24px; font-weight: 700;">{{ $reorder->suggestedQty }} <span style="font-size: 14px; font-weight: 400; color: var(--clr-text-soft);">to order</span></div>
                            <div style="font-size: 12px; color: var(--clr-text-muted);">Current Stock: {{ $reorder->totalStock }}</div>
                            <a href="{{ route('purchases.create') }}" class="btn btn-soft" style="margin-top: 12px; padding: 4px 12px; font-size: 12px;">Draft PO &rarr;</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card" style="text-align: center; padding: 32px;">
                    <div style="color: var(--clr-green); margin-bottom: 8px;">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-circle"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>' !!}</div>
                    <div style="font-weight: 500;" data-en="Inventory Flow Stable" data-np="स्टक ठीक छ">Inventory Flow Stable</div>
                    <div style="font-size: 13px; color: var(--clr-text-muted);">No urgent restocks predicted for the upcoming rolling cycle.</div>
                </div>
            @endforelse
        </div>

        <h2 style="margin-top: 32px;" data-en="Expiring Inventory" data-np="म्याद सकिने स्टक">Expiring Inventory Liabilities</h2>
        <div class="card table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th data-en="Batch Number" data-np="ब्याच नम्बर">Batch Number</th>
                        <th data-en="Medicine" data-np="औषधि">Medicine</th>
                        <th style="text-align: right;" data-en="Units Remaining" data-np="बाँकी एकाइ">Units Remaining</th>
                        <th style="text-align: right;" data-en="Expiration (Days)" data-np="म्याद (दिन)">Expiration (Days)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expiringBatches as $batch)
                        @php
                            $daysLeft = \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($batch->expiry_date), false);
                        @endphp
                        <tr>
                            <td style="font-family: monospace; font-size: 13px;">{{ $batch->batch_number }}</td>
                            <td style="font-weight: 500;">{{ $batch->medicine?->name ?? 'Unknown' }}</td>
                            <td style="text-align: right;">{{ $batch->quantity_remaining }}</td>
                            <td style="text-align: right;">
                                <span class="pill {{ $daysLeft < 30 ? 'pill-warn' : 'pill-info' }}">
                                    {{ $daysLeft > 0 ? $daysLeft . ' days' : 'EXPIRED' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align: center; color: var(--clr-text-muted); padding: 24px;">No upcoming expirations matching thresholds.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <aside class="pos-summary">
        <h3 style="margin-top: 0;" data-en="Refill Reminders" data-np="रिफिल सम्झाउने">Refill Reminders</h3>
        <p style="font-size: 12px; color: var(--clr-text-soft);">Patients approaching predicted exhaustion of chronic medications.</p>
        
        <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 16px;">
            @forelse($refillReminders as $refill)
                <div class="card" style="padding: 12px; border-left: 3px solid var(--hero-accent-alt);">
                    <div style="display: flex; gap: 8px; align-items: center; justify-content: space-between;">
                        <strong style="font-size: 14px;">{{ $refill->patient_name }}</strong>
                        <span class="pill" style="font-size: 10px;">{{ $refill->daysUntilRefill <= 0 ? 'DUE' : $refill->daysUntilRefill . 'd' }}</span>
                    </div>
                    <div style="font-size: 13px; color: var(--clr-text-soft); margin-top: 4px;">{{ $refill->medicine_name }}</div>
                    <div style="font-size: 11px; margin-top: 8px; color: var(--clr-text-muted);">
                        Dispensed: {{ \Carbon\Carbon::parse($refill->lastDispensedDate)->format('M d') }} ({{ $refill->quantityDispensed }} ut)
                    </div>
                </div>
            @empty
                <div style="padding: 16px; border: 1px dashed var(--clr-border); border-radius: 6px; text-align: center; font-size: 13px; color: var(--clr-text-muted);">
                    No active refill profiles flagged in the target window.
                </div>
            @endforelse
        </div>

        <h3 style="margin-top: 32px; border-top: 1px solid var(--clr-border); padding-top: 24px;">Stock Below Baseline</h3>
        <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 16px;">
            @forelse($lowStockItems as $item)
                <div style="display: flex; justify-content: space-between; font-size: 13px; padding: 6px 0; border-bottom: 1px solid var(--clr-border-subtle);">
                    <span>{{ $item->name }}</span>
                    <span style="color: var(--clr-red); font-weight: 500;">{{ $item->batches->sum('quantity_remaining') }} / {{ $item->reorder_level }}</span>
                </div>
            @empty
                <div style="font-size: 13px; color: var(--clr-text-muted);">All baseline reorder levels are satisfied.</div>
            @endforelse
        </div>
    </aside>
</div>
@endsection
