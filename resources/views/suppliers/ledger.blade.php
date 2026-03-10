@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--suppliers"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-notebook-text&quot;><path d=&quot;M2 6h4&quot;/><path d=&quot;M2 10h4&quot;/><path d=&quot;M2 14h4&quot;/><path d=&quot;M2 18h4&quot;/><rect width=&quot;16&quot; height=&quot;20&quot; x=&quot;4&quot; y=&quot;2&quot; rx=&quot;2&quot;/><path d=&quot;M9.5 8h5&quot;/><path d=&quot;M9.5 12H16&quot;/><path d=&quot;M9.5 16H14&quot;/></svg>'"
    title="Supplier Ledger"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>' . e($supplier->name) . '</span>'"
>
    <x-slot:actions>
        <a href="{{ route('suppliers.index') }}" class="btn btn-soft" title="Back to Directory">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>' !!} Back to Directory
        </a>
    </x-slot:actions>
</x-page-hero>

<div class="pos-grid stagger">
    <section class="pos-main">
        <div class="card" style="margin-bottom: 24px; display: flex; gap: 24px; padding: 24px;">
            <div style="flex: 1;">
                <h3 style="margin-top: 0; color: var(--clr-text-soft);">Account Summary</h3>
                <div style="font-size: 32px; font-weight: 800; color: {{ $outstandingTotal > 0 ? 'var(--clr-red)' : 'var(--clr-green)' }};">
                    @currency($outstandingTotal)
                </div>
                <div style="font-size: 13px; color: var(--clr-text-muted); font-weight: 500;">OUTSTANDING BALANCE</div>
            </div>
            <div style="flex: 1; border-left: 1px solid var(--clr-border); padding-left: 24px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                    <span style="color: var(--clr-text-soft);">Total Ordered</span>
                    <strong style="color: var(--clr-text);">@currency($orderedTotal)</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--clr-text-soft);">Total Paid</span>
                    <strong style="color: var(--clr-green);">@currency($paidTotal)</strong>
                </div>
            </div>
        </div>

        <h3>Purchase Orders</h3>
        <div class="card table-wrap" style="margin-bottom: 24px;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>PO Number</th>
                        <th>Status</th>
                        <th style="text-align: right;">Total</th>
                        <th style="text-align: right;">Paid</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $po)
                        <tr>
                            <td>{{ $po->created_at->format('M d, Y') }}</td>
                            <td><strong>{{ $po->po_number }}</strong></td>
                            <td>
                                @if($po->status === 'paid')
                                    <span class="pill pill-active">Paid</span>
                                @elseif($po->status === 'received')
                                    <span class="pill pill-info">Received</span>
                                @elseif($po->status === 'approved')
                                    <span class="pill pill-warn">Approved</span>
                                @else
                                    <span class="pill">Draft</span>
                                @endif
                            </td>
                            <td style="text-align: right;">@currency((float)$po->total)</td>
                            <td style="text-align: right; color: var(--clr-green);">@currency((float)$po->paid_total)</td>
                            <td style="text-align: right;">
                                <a href="{{ route('purchases.show', $po->id) }}" class="btn btn-soft" style="padding: 2px 8px; font-size: 12px;">View -></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state
                                    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-book empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20&quot;/></svg>'"
                                    message="No Purchase Orders"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <h3>Payments History</h3>
        <div class="card table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Payment ID</th>
                        <th>Method</th>
                        <th>PO Ref</th>
                        <th style="text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('M d, Y H:i') : $payment->created_at->format('M d, Y') }}</td>
                            <td>PAY-{{ str_pad($payment->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <td style="text-transform: capitalize;">{{ $payment->payment_method }}</td>
                            <td>
                                @if($payment->purchaseOrder)
                                    <a href="{{ route('purchases.show', $payment->purchase_order_id) }}">{{ $payment->purchaseOrder->po_number }}</a>
                                @else
                                    N/A
                                @endif
                            </td>
                            <td style="text-align: right; color: var(--clr-green); font-weight: 600;">@currency((float)$payment->amount)</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state
                                    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-credit-card empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><rect width=&quot;20&quot; height=&quot;14&quot; x=&quot;2&quot; y=&quot;5&quot; rx=&quot;2&quot;/><line x1=&quot;2&quot; y1=&quot;10&quot; x2=&quot;22&quot; y2=&quot;10&quot;/></svg>'"
                                    message="No Payments Recorded"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <aside class="pos-summary">
        <h3>Supplier Details</h3>
        <div class="summary-box">
            <div class="summary-row"><span>Contact</span><strong>{{ $supplier->contact_person ?? 'N/A' }}</strong></div>
            <div class="summary-row"><span>Phone</span><strong>{{ $supplier->phone ?? 'N/A' }}</strong></div>
            <div class="summary-row"><span>Email</span><strong>{{ $supplier->email ?? 'N/A' }}</strong></div>
            <div class="summary-row" style="flex-direction: column; align-items: flex-start; border-bottom: 0;">
                <span>Address</span>
                <strong style="margin-top: 4px;">{{ $supplier->address ?? 'N/A' }}</strong>
            </div>
            @if ($supplier->notes)
            <div class="summary-row" style="flex-direction: column; align-items: flex-start; border-top: 1px dashed var(--clr-border);">
                <span>Notes</span>
                <p style="margin-top: 4px; font-size: 13px; color: var(--clr-text-soft);">{{ $supplier->notes }}</p>
            </div>
            @endif
        </div>
    </aside>
</div>
@endsection
