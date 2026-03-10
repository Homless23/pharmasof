@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--purchases"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-file-text&quot;><path d=&quot;M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z&quot;/><polyline points=&quot;14 2 14 8 20 8&quot;/><line x1=&quot;16&quot; y1=&quot;13&quot; x2=&quot;8&quot; y2=&quot;13&quot;/><line x1=&quot;16&quot; y1=&quot;17&quot; x2=&quot;8&quot; y2=&quot;17&quot;/><line x1=&quot;10&quot; y1=&quot;9&quot; x2=&quot;8&quot; y2=&quot;9&quot;/></svg>'"
    :title="'Purchase Order '.$row->po_number"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>'.strtoupper($row->status).'</span>'"
>
    <x-slot:actions>
        <a href="{{ route('purchases.index') }}" class="btn btn-soft" title="Back to Orders">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>' !!} Back
        </a>
        @if($row->status === 'draft')
        <form method="POST" action="{{ route('purchases.approve', $row) }}">
            @csrf
            <button class="btn btn-primary">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="20" x2="9" y1="6" y2="17"/><line x1="9" x2="4" y1="17" y2="12"/></svg>' !!} Approve Order</button>
        </form>
        @endif
        
        @if($row->status === 'approved' || ($row->status === 'received' && $row->payment_status !== 'paid'))
            <button class="btn btn-primary" type="button" data-modal-open="modal-pay" aria-controls="modal-pay" aria-expanded="false">Add Payment</button>
        @endif
    </x-slot:actions>
</x-page-hero>

<div class="pos-grid stagger">
    <section class="pos-main">
        <div class="card" style="margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between;">
                <div>
                    <h3 style="margin-top: 0; color: var(--clr-text-soft);">Supplier Information</h3>
                    <div style="font-size: 18px; font-weight: 700;">{{ $row->supplier?->name ?? 'Unknown' }}</div>
                    <div style="color: var(--clr-text-muted); margin-top: 4px;">{{ $row->supplier?->email }} | {{ $row->supplier?->phone }}</div>
                </div>
                <div style="text-align: right;">
                    <h3 style="margin-top: 0; color: var(--clr-text-soft);">Order Details</h3>
                    <div><strong>Date:</strong> {{ $row->ordered_at ? \Carbon\Carbon::parse($row->ordered_at)->format('M d, Y') : '-' }}</div>
                    <div><strong>Expected:</strong> {{ $row->expected_at ? \Carbon\Carbon::parse($row->expected_at)->format('M d, Y') : '-' }}</div>
                    <div style="margin-top: 8px;">
                        @if($row->status === 'paid') <span class="pill pill-active">PAID</span>
                        @elseif($row->status === 'received') <span class="pill pill-info">RECEIVED</span>
                        @elseif($row->status === 'approved') <span class="pill pill-warn">APPROVED</span>
                        @else <span class="pill">DRAFT</span>
                        @endif
                    </div>
                </div>
            </div>
            @if($row->notes)
            <div style="margin-top: 16px; padding: 12px; background: var(--clr-bg); border-radius: 6px;">
                <strong>Notes:</strong> {{ $row->notes }}
            </div>
            @endif
        </div>

        @if($row->status === 'approved')
        <form method="POST" action="{{ route('purchases.receive', $row) }}">
            @csrf
        @endif
        <div class="card table-wrap" style="margin-bottom: 24px;">
            <h3>Order Lines</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th style="text-align: right;">Ordered</th>
                        <th style="text-align: right;">Unit Cost</th>
                        <th style="text-align: right; border-left: 2px solid var(--clr-border);">Action / Received</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($row->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->medicine?->name ?? 'Unknown' }}</strong>
                                @if($item->suggested_selling_price)
                                <div style="font-size: 12px; color: var(--clr-text-muted);">Sugg. Retail: @currency($item->suggested_selling_price)</div>
                                @endif
                            </td>
                            <td style="text-align: right;">{{ $item->ordered_qty }}</td>
                            <td style="text-align: right;">@currency($item->unit_cost)</td>
                            <td style="text-align: right; border-left: 2px solid var(--clr-border);">
                                @if($row->status === 'approved')
                                    <div style="display: flex; gap: 8px; justify-content: flex-end; align-items: center;">
                                        <input type="hidden" name="receive_item_id[]" value="{{ $item->id }}">
                                        <input type="number" name="receive_qty[]" value="{{ $item->ordered_qty }}" max="{{ $item->ordered_qty }}" min="0" style="width: 70px; padding: 4px; margin: 0;">
                                        <input type="text" name="receive_batch[]" placeholder="Batch #" style="width: 100px; padding: 4px; margin: 0;">
                                        <input type="date" name="receive_expiry[]" style="width: 120px; padding: 4px; margin: 0;" required>
                                    </div>
                                @else
                                    <strong style="color: var(--clr-green);">{{ $item->received_qty ?? 0 }} received</strong>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if($row->status === 'approved')
            <div style="margin-top: 16px; text-align: right;">
                <button type="submit" class="btn btn-primary">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-package" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>' !!} Receive Goods to Inventory</button>
            </div>
            @endif
        </div>
        @if($row->status === 'approved')
        </form>
        @endif

        @if($row->payments->count() > 0)
        <div class="card table-wrap">
            <h3>Payment History</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Ref #</th>
                        <th>Method</th>
                        <th style="text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($row->payments as $pay)
                        <tr>
                            <td>{{ $pay->paid_at ?? $pay->created_at->format('Y-m-d') }}</td>
                            <td>{{ $pay->reference_no ?? '-' }}</td>
                            <td style="text-transform: capitalize;">{{ $pay->payment_method }}</td>
                            <td style="text-align: right; font-weight: 600; color: var(--clr-green);">
                                @currency($pay->amount)
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </section>

    <aside class="pos-summary">
        <h3>Invoice Totals</h3>
        <div class="summary-box">
            <div class="summary-row">
                <span>Total Amount</span>
                <strong style="font-size: 18px;">@currency($row->total)</strong>
            </div>
            <div class="summary-row">
                <span>Amount Paid</span>
                <strong style="color: var(--clr-green);">@currency($row->paid_total)</strong>
            </div>
            <div class="summary-row" style="border-top: 2px solid var(--clr-border); padding-top: 12px; margin-top: 4px; border-bottom: 0;">
                <span>Balance Due</span>
                <strong style="color: {{ ($row->total - $row->paid_total) > 0 ? 'var(--clr-red)' : 'var(--clr-text)' }}; font-size: 24px;">
                    @currency(max(0, $row->total - $row->paid_total))
                </strong>
            </div>
        </div>
    </aside>
</div>

<div id="modal-pay" class="modal-overlay" hidden>
    <div class="modal">
        <form method="POST" action="{{ route('purchases.pay', $row) }}">
            @csrf
            <h3 style="margin-top:0;">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-credit-card" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>' !!} Record Payment</h3>
            <div class="field"><label>Payment Date<input type="date" name="paid_at" value="{{ today()->format('Y-m-d') }}" required></label></div>
            <div class="field">
                <label>Amount *</label>
                <input type="number" step="0.01" min="0.01" max="{{ max(0, $row->total - $row->paid_total) }}" name="amount" value="{{ max(0, $row->total - $row->paid_total) }}" required>
            </div>
            <div class="field">
                <label>Method</label>
                <select name="payment_method" required>
                    <option value="bank">Bank Transfer</option>
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="mobile">Mobile Money</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="field"><label>Reference Tag<input type="text" name="reference_no" placeholder="Cheque / TXN ID"></label></div>
            <div class="field"><label>Notes<input type="text" name="notes"></label></div>
            <x-modal-footer target="modal-pay" confirm-label="Process Payment" />
        </form>
    </div>
</div>
@endsection
