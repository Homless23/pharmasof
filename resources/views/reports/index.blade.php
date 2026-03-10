@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--reports"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-bar-chart-3&quot;><path d=&quot;M3 3v18h18&quot;/><path d=&quot;M18 17V9&quot;/><path d=&quot;M13 17V5&quot;/><path d=&quot;M8 17v-3&quot;/></svg>'"
    title="Reports & Analytics"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>' . e(ucwords(str_replace('-', ' ', $type)) . ' Report') . '</span>'"
/>

<x-filter-bar class="stagger">
    <form method="GET" action="{{ route('reports.index') }}" class="filter-form">
        <div class="flex-col-gap-4">
            <label class="text-sm-muted" style="font-weight: 500;">Report Type</label>
            <div class="input-wrap">
                <select class="input" name="type" onchange="this.form.submit()">
                    @foreach (['sales' => 'Sales History', 'profit' => 'Profit & Revenue', 'stock' => 'Current Stock', 'expiry' => 'Expiry Tracking', 'top-products' => 'Top Performing Products', 'reconciliation' => 'End of Day Reconciliation'] as $option => $label)
                        <option value="{{ $option }}" @selected($option === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @if(!in_array($type, ['stock', 'expiry']))
        <div class="flex-col-gap-4">
            <label class="text-sm-muted" style="font-weight: 500;">From Date</label>
            <div class="input-wrap">
                <input class="input" type="date" name="from" value="{{ $from }}">
            </div>
        </div>
        <div class="flex-col-gap-4">
            <label class="text-sm-muted" style="font-weight: 500;">To Date</label>
            <div class="input-wrap">
                <input class="input" type="date" name="to" value="{{ $to }}">
            </div>
        </div>
        @endif
        <div class="flex-row-between" style="gap: 8px; flex-wrap: wrap; margin-bottom: 1px;">
            <button class="btn btn-primary" type="submit">Generate Report</button>
            <a href="/reports/export/csv?type={{ urlencode($type) }}&from={{ urlencode($from) }}&to={{ urlencode($to) }}" class="btn btn-soft">Export CSV</a>
            <a href="/reports/export/pdf?type={{ urlencode($type) }}&from={{ urlencode($from) }}&to={{ urlencode($to) }}" class="btn btn-soft">Export PDF</a>
        </div>
    </form>
</x-filter-bar>

@if($summary && in_array($type, ['sales', 'profit', 'reconciliation']))
<div class="metrics-strip">
    <div class="metric-card" style="--metric-accent: var(--hero-accent);">
        <div class="metric-card__label">Gross Booked</div>
        <div class="metric-card__value">@currency((float)($summary['gross_booked'] ?? 0))</div>
    </div>
    <div class="metric-card" style="--metric-accent: var(--clr-green);">
        <div class="metric-card__label">Net Sales</div>
        <div class="metric-card__value">@currency((float)($summary['net_sales'] ?? 0))</div>
    </div>
    <div class="metric-card" style="--metric-accent: var(--clr-blue);">
        <div class="metric-card__label">Transactions</div>
        <div class="metric-card__value">{{ $summary['transactions_total'] ?? 0 }}</div>
    </div>
    @if(($summary['credit_outstanding'] ?? 0) > 0)
    <div class="metric-card" style="--metric-accent: var(--clr-red);">
        <div class="metric-card__label">Outstanding Credit</div>
        <div class="metric-card__value" style="color: var(--clr-red);">@currency((float)($summary['credit_outstanding'] ?? 0))</div>
    </div>
    @endif
</div>
@endif

<div class="card table-wrap">
    <table class="table">
        <thead>
            @if (!empty($rows))
                <tr>
                    @foreach (array_keys($rows[0]) as $header)
                        @if($header !== 'id')
                            <th style="{{ str_contains($header, 'amount') || str_contains($header, 'revenue') || str_contains($header, 'profit') || str_contains($header, 'cost') || str_contains($header, 'sales') || str_contains($header, 'total') || str_contains($header, 'outstanding') || str_contains($header, 'collected') ? 'text-align: right;' : '' }}">
                                {{ ucwords(str_replace('_', ' ', $header)) }}
                            </th>
                        @endif
                    @endforeach
                    @if($type === 'sales' || $type === 'profit')
                        <th style="text-align: right;">Action</th>
                    @endif
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $key => $value)
                        @if($key !== 'id')
                            <td style="{{ str_contains($key, 'amount') || str_contains($key, 'revenue') || str_contains($key, 'profit') || str_contains($key, 'cost') || str_contains($key, 'sales') || str_contains($key, 'total') || str_contains($key, 'outstanding') || str_contains($key, 'collected') ? 'text-align: right;' : '' }}">
                                @if($key === 'status')
                                    @if($value === 'completed' || $value === 'paid')
                                        <span class="pill pill-active">{{ ucfirst($value) }}</span>
                                    @elseif($value === 'voided' || $value === 'refunded')
                                        <span class="pill" style="color: var(--clr-red);">{{ ucfirst($value) }}</span>
                                    @else
                                        <span class="pill">{{ ucfirst($value) }}</span>
                                    @endif
                                @elseif(str_contains($key, 'amount') || str_contains($key, 'revenue') || str_contains($key, 'profit') || str_contains($key, 'cost') || str_ends_with($key, '_total') || str_contains($key, 'outstanding') || str_contains($key, 'collected') || $key === 'net_sales' || $key === 'gross_booked')
                                    @if(is_numeric($value))
                                        <strong style="font-variant-numeric: tabular-nums;">@currency((float) $value)</strong>
                                    @else
                                        {{ $value }}
                                    @endif
                                @elseif($key === 'sale_number')
                                    <strong>{{ $value }}</strong>
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endif
                    @endforeach
                    @if($type === 'sales' || $type === 'profit')
                        <td style="text-align: right;">
                            @if(isset($row['id']))
                            <a href="{{ route('sales.receipt', ['sale' => $row['id']]) }}" target="_blank" class="btn btn-soft" style="padding: 4px 12px; font-size: 13px;">View Receipt</a>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="100%" style="text-align: center; padding: 48px;">
                        <x-empty-state
                            :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-file-bar-chart&quot;><path d=&quot;M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z&quot;/><path d=&quot;M14 2v4a2 2 0 0 0 2 2h4&quot;/><path d=&quot;M10 14v4&quot;/><path d=&quot;M14 16v2&quot;/><path d=&quot;M6 12v6&quot;/></svg>'"
                            message="No Data Found"
                            hint="No records match your selected criteria."
                        />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
