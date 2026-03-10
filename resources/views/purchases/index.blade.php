@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--purchases"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-file-text&quot;><path d=&quot;M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z&quot;/><polyline points=&quot;14 2 14 8 20 8&quot;/><line x1=&quot;16&quot; y1=&quot;13&quot; x2=&quot;8&quot; y2=&quot;13&quot;/><line x1=&quot;16&quot; y1=&quot;17&quot; x2=&quot;8&quot; y2=&quot;17&quot;/><line x1=&quot;10&quot; y1=&quot;9&quot; x2=&quot;8&quot; y2=&quot;9&quot;/></svg>'"
    title="Purchase Orders"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>' . e(($paymentStatusCounts['all'] ?? 0) . ' total') . '</span>'"
>
    <x-slot:actions>
        <a href="{{ route('purchases.create') }}" class="btn btn-primary">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>' !!} New Order
        </a>
    </x-slot:actions>
</x-page-hero>

<x-filter-bar class="stagger">
    <div class="chip-row">
        <a class="chip {{ !$paymentStatus ? 'is-active' : '' }}" href="{{ route('purchases.index') }}">
            All Orders ({{ $paymentStatusCounts['all'] ?? 0 }})
        </a>
        <a class="chip {{ $paymentStatus === 'unpaid' ? 'is-active' : '' }}" href="{{ route('purchases.index', ['payment_status' => 'unpaid']) }}">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-x-circle" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' !!} Unpaid ({{ $paymentStatusCounts['unpaid'] ?? 0 }})
        </a>
        <a class="chip {{ $paymentStatus === 'partial' ? 'is-active' : '' }}" href="{{ route('purchases.index', ['payment_status' => 'partial']) }}">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-pie-chart" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>' !!} Partial ({{ $paymentStatusCounts['partial'] ?? 0 }})
        </a>
        <a class="chip {{ $paymentStatus === 'paid' ? 'is-active' : '' }}" href="{{ route('purchases.index', ['payment_status' => 'paid']) }}">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-circle" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>' !!} Paid ({{ $paymentStatusCounts['paid'] ?? 0 }})
        </a>
    </div>
</x-filter-bar>

<div class="card table-wrap stagger">
    <table class="table table-animated">
        <thead>
            <tr>
                <th>PO Number</th>
                <th>Date</th>
                <th>Supplier</th>
                <th style="text-align: right;">Total / Paid</th>
                <th style="text-align: center;">Delivery Status</th>
                <th style="text-align: center;">Payment Status</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><strong>{{ $row->po_number }}</strong></td>
                    <td>
                        {{ $row->ordered_at ? \Carbon\Carbon::parse($row->ordered_at)->format('d M, Y') : $row->created_at->format('d M, Y') }}
                    </td>
                    <td>
                        <div style="font-weight: 500;">{{ $row->supplier?->name ?? 'Unknown' }}</div>
                    </td>
                    <td style="text-align: right;">
                        <div><strong>@currency((float)$row->total)</strong></div>
                        <div style="color: var(--clr-green); font-size: 12px; font-weight: 500;">@currency((float)$row->paid_total)</div>
                    </td>
                    <td style="text-align: center;">
                        @if($row->status === 'received' || $row->status === 'paid')
                            <span class="pill pill-active">Received</span>
                        @elseif($row->status === 'approved')
                            <span class="pill pill-info">Approved</span>
                        @else
                            <span class="pill">Draft</span>
                        @endif
                    </td>
                    <td style="text-align: center;">
                        @if($row->payment_status === 'paid')
                            <span class="pill pill-active">Paid</span>
                        @elseif($row->payment_status === 'partial')
                            <span class="pill pill-warn">Partial</span>
                        @else
                            <span class="pill"><span style="color:var(--clr-red)">Unpaid</span></span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <a href="{{ route('purchases.show', $row->id) }}" class="btn btn-soft" style="padding: 4px 12px;">View</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">
                    <x-empty-state
                        :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-file-text empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z&quot;/><polyline points=&quot;14 2 14 8 20 8&quot;/><line x1=&quot;16&quot; y1=&quot;13&quot; x2=&quot;8&quot; y2=&quot;13&quot;/><line x1=&quot;16&quot; y1=&quot;17&quot; x2=&quot;8&quot; y2=&quot;17&quot;/><line x1=&quot;10&quot; y1=&quot;9&quot; x2=&quot;8&quot; y2=&quot;9&quot;/></svg>'"
                        message="No Purchase Orders Found"
                    />
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
