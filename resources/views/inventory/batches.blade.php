@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--inventory"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-package&quot;><path d=&quot;m7.5 4.27 9 5.15&quot;/><path d=&quot;M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z&quot;/><path d=&quot;m3.3 7 8.7 5 8.7-5&quot;/><path d=&quot;M12 22V12&quot;/></svg>'"
    title="Inventory Batches"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>'.$rows->count().' batches</span>'"
/>

<div class="pos-grid">
    <section class="pos-main">
        <x-filter-bar class="stagger">
            <form method="GET" action="{{ route('inventory.batches.index') }}" class="filter-form">
                <div class="search-wrap" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                    <span class="search-icon">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>' !!}</span>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Search by batch number, medicine name or SKU..." style="margin-bottom: 0;">
                    <input type="hidden" name="risk" value="{{ $risk }}">
                </div>
                <div class="filter-form__chips">
                    <a class="chip {{ $risk === 'all' ? 'is-active' : '' }}" href="{{ route('inventory.batches.index', ['risk' => 'all', 'q' => $q, 'sort' => $sort, 'dir' => $dir]) }}">All Batches</a>
                    <a class="chip {{ $risk === 'near_expiry' ? 'is-active' : '' }}" href="{{ route('inventory.batches.index', ['risk' => 'near_expiry', 'q' => $q, 'sort' => $sort, 'dir' => $dir]) }}">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-alert-triangle" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>' !!} Near Expiry</a>
                    <a class="chip {{ $risk === 'low_stock' ? 'is-active' : '' }}" href="{{ route('inventory.batches.index', ['risk' => 'low_stock', 'q' => $q, 'sort' => $sort, 'dir' => $dir]) }}">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trending-down" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><polyline points="22 17 13.5 8.5 8.5 13.5 2 7"/><polyline points="16 17 22 17 22 11"/></svg>' !!} Low Stock</a>
                </div>
                <button type="submit" class="btn btn-soft">Filter</button>
            </form>
        </x-filter-bar>

        <div class="card table-wrap stagger">
            <table class="table table-animated">
                <thead>
                    <tr>
                        <th>Batch Number</th>
                        <th>Medicine</th>
                        <th>Qty Received / Remaining</th>
                        <th><a href="{{ route('inventory.batches.index', ['sort' => 'expiry_date', 'dir' => $sort==='expiry_date'&&$dir==='asc'?'desc':'asc', 'q'=>$q, 'risk'=>$risk]) }}">Expiry Date {{ $sort==='expiry_date'?($dir==='asc'?'↑':'↓'):'' }}</a></th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php
                            $daysToExpiry = $row->expiry_date ? today()->diffInDays($row->expiry_date, false) : null;
                            $isExpired = $daysToExpiry !== null && $daysToExpiry < 0;
                            $isNearExpiry = $daysToExpiry !== null && $daysToExpiry >= 0 && $daysToExpiry <= 60;
                            $stockLow = $row->medicine && $row->quantity_remaining <= $row->medicine->reorder_level;
                        @endphp
                        <tr class="{{ $isExpired ? 'row-expired' : ($isNearExpiry ? 'row-near-expiry' : '') }}">
                            <td><strong>{{ $row->batch_number }}</strong></td>
                            <td>
                                @if($row->medicine)
                                    <div style="font-weight: 600;">{{ $row->medicine->name }}</div>
                                    <div style="font-size: 12px; color: var(--clr-text-muted);">{{ $row->medicine->sku }}</div>
                                @else
                                    <span style="color: var(--clr-text-muted);">Unknown</span>
                                @endif
                            </td>
                            <td>
                                <span style="color: var(--clr-text-muted); font-size: 12px;">{{ $row->quantity_received }}</span> / 
                                <span class="{{ $stockLow ? 'low-stock-num' : '' }}">{{ $row->quantity_remaining }}</span>
                            </td>
                            <td>
                                <div style="display:flex; align-items:center; justify-content:space-between;">
                                    <span>{{ $row->expiry_date ? $row->expiry_date->format('Y-m-d') : 'N/A' }}</span>
                                    @if ($isExpired)
                                        <div><span class="pill" style="background:var(--clr-red); color:#fff; border:0;">EXPIRED</span></div>
                                    @elseif ($isNearExpiry)
                                        <div><span class="pill pill-warn">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-alert-triangle" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>' !!} {{ $daysToExpiry }} days</span></div>
                                    @else
                                        <div><span class="pill pill-active">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check" style="display:inline;vertical-align:text-bottom;margin-right:2px;"><line x1="20" x2="9" y1="6" y2="17"/><line x1="9" x2="4" y1="17" y2="12"/></svg>' !!} OK</span></div>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <button class="btn btn-soft" type="button" data-modal-open="modal-adjust-{{ $row->id }}" aria-controls="modal-adjust-{{ $row->id }}" aria-expanded="false">Adjust</button>
                                
                                <div id="modal-adjust-{{ $row->id }}" class="modal-overlay" hidden>
                                    <div class="modal">
                                        <form method="POST" action="{{ route('inventory.batches.adjust', $row->id) }}">
                                            @csrf
                                            <h3 style="margin-top:0;">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-pencil" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>' !!} Adjust Batch Inventory</h3>
                                            <div class="danger-zone" style="margin-bottom: 20px;">
                                                <div class="danger-zone__title">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-edit" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M4 13.5V4a2 2 0 0 1 2-2h8.5L20 7.5V20a2 2 0 0 1-2 2h-5.5"/><polyline points="14 2 14 8 20 8"/><path d="M10.42 12.61a2.1 2.1 0 1 1 2.97 2.97L7.95 21 4 22l1.48-3.95 4.94-4.44Z"/></svg>' !!} Reason is required and will be audited</div>
                                            </div>
                                            <div class="field"><label>Current Quantity Remaining: <strong>{{ $row->quantity_remaining }}</strong></label></div>
                                            <div class="field"><label>New Quantity Remaining *<input type="number" name="quantity_after" required min="0" max="{{ $row->quantity_received }}" value="{{ $row->quantity_remaining }}"></label></div>
                                            <div class="field"><label>Expiry Date *<input type="date" name="expiry_date" required value="{{ $row->expiry_date ? $row->expiry_date->format('Y-m-d') : '' }}"></label></div>
                                            <div class="field"><label>Purchase Price<input type="number" step="0.01" min="0" name="purchase_price" value="{{ $row->purchase_price }}"></label></div>
                                            <div class="field"><label>Selling Price<input type="number" step="0.01" min="0" name="selling_price" value="{{ $row->selling_price }}"></label></div>
                                            <div class="field"><label>Reason for Adjustment *<input type="text" name="reason" required placeholder="e.g. Damaged stock, count mismatch"></label></div>
                                            
                                            <x-modal-footer :target="'modal-adjust-'.$row->id" confirm-label="Save Adjustment" />
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">
                            <x-empty-state
                                :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-package empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;m7.5 4.27 9 5.15&quot;/><path d=&quot;M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z&quot;/><path d=&quot;m3.3 7 8.7 5 8.7-5&quot;/><path d=&quot;M12 22V12&quot;/></svg>'"
                                message="No Batches Found"
                            />
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    
    <aside class="pos-summary" style="padding-top: 10px;">
        <h3>{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-clipboard" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg>' !!} Recent Batch Corrections</h3>
        @forelse($adjustments as $adj)
            <div class="summary-box" style="margin-bottom: 12px; font-size: 13px;">
                <div style="font-weight: 600;">{{ $adj->medicine?->name ?? 'Unknown' }}</div>
                <div style="color: var(--clr-text-muted); display:flex; justify-content:space-between; margin-bottom: 4px;">
                    <span>Batch: {{ $adj->batch?->batch_number ?? 'N/A' }}</span>
                    <span>By: {{ $adj->adjustedBy?->name ?? 'System' }}</span>
                </div>
                <div style="background: var(--clr-surface); padding: 8px; border-radius: 6px;">
                    <div style="display:flex; justify-content:space-between;">
                        <span>Qty: {{ $adj->quantity_before }} &rarr; <strong>{{ $adj->quantity_after }}</strong></span>
                        @if($adj->quantity_delta != 0)
                            <span style="color: {{ $adj->quantity_delta > 0 ? 'var(--clr-green)' : 'var(--clr-red)' }}">
                                {{ $adj->quantity_delta > 0 ? '+' : '' }}{{ $adj->quantity_delta }}
                            </span>
                        @endif
                    </div>
                </div>
                <div style="margin-top: 4px; color: var(--clr-text-soft);">
                    Reason: <em>{{ $adj->reason }}</em>
                </div>
                <div style="margin-top: 4px; font-size: 11px; text-align: right; color: var(--clr-text-muted);">
                    {{ $adj->created_at->diffForHumans() }}
                </div>
            </div>
        @empty
            <x-empty-state
                style="padding: 20px;"
                :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-clipboard empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><rect width=&quot;8&quot; height=&quot;4&quot; x=&quot;8&quot; y=&quot;2&quot; rx=&quot;1&quot; ry=&quot;1&quot;/><path d=&quot;M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2&quot;/></svg>'"
                message="No recent manual corrections."
            />
        @endforelse
    </aside>
</div>
@endsection
