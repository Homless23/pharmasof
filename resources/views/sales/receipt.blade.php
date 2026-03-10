<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $sale->sale_number }}</title>
    <style>
        /* ── Reset ── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif;
            color: #1a1a2e;
            background: #f0f2f5;
            line-height: 1.5;
        }

        /* ── A4 Invoice Container ── */
        .invoice {
            max-width: 800px;
            margin: 24px auto;
            background: #fff;
            padding: 48px 56px;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }

        /* ── Header ── */
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 28px;
            border-bottom: 3px solid #1a1a2e;
        }
        .invoice-brand h1 {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #1a1a2e;
        }
        .invoice-brand .tagline {
            font-size: 13px;
            color: #6b7280;
            margin-top: 2px;
        }
        .invoice-id {
            text-align: right;
        }
        .invoice-id .label {
            font-size: 13px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .invoice-id .number {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a2e;
            margin-top: 2px;
        }
        .invoice-id .status {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 6px;
        }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-voided    { background: #fee2e2; color: #991b1b; }
        .status-refunded  { background: #fef3c7; color: #92400e; }

        /* ── Meta Row ── */
        .invoice-meta {
            display: flex;
            justify-content: space-between;
            gap: 32px;
            padding: 24px 0;
        }
        .meta-block {
            flex: 1;
        }
        .meta-block .meta-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #9ca3af;
            margin-bottom: 6px;
        }
        .meta-block .meta-value {
            font-size: 14px;
            color: #374151;
        }
        .meta-block .meta-value strong {
            color: #1a1a2e;
        }

        /* ── Items Table ── */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .items-table thead th {
            background: #f8f9fb;
            padding: 12px 16px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #6b7280;
            border-bottom: 2px solid #e5e7eb;
            text-align: left;
        }
        .items-table thead th.num { text-align: right; }
        .items-table thead th.center { text-align: center; }
        .items-table tbody td {
            padding: 14px 16px;
            font-size: 14px;
            border-bottom: 1px solid #f0f0f0;
            color: #374151;
            vertical-align: top;
        }
        .items-table tbody td.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            font-weight: 500;
        }
        .items-table tbody td.center { text-align: center; }
        .items-table tbody tr:last-child td { border-bottom: 2px solid #e5e7eb; }
        .item-name { font-weight: 600; color: #1a1a2e; }
        .item-batch { font-size: 12px; color: #9ca3af; margin-top: 2px; }
        .sn { color: #9ca3af; font-weight: 500; }

        /* ── Totals ── */
        .totals-section {
            display: flex;
            justify-content: flex-end;
            margin-top: 4px;
        }
        .totals-table {
            width: 320px;
        }
        .totals-table .row {
            display: flex;
            justify-content: space-between;
            padding: 8px 16px;
            font-size: 14px;
            color: #374151;
        }
        .totals-table .row.highlight {
            background: #1a1a2e;
            color: #fff;
            border-radius: 6px;
            margin-top: 4px;
            padding: 12px 16px;
            font-size: 16px;
            font-weight: 700;
        }
        .totals-table .row .label {
            font-weight: 500;
        }
        .totals-table .row .value {
            font-variant-numeric: tabular-nums;
            font-weight: 600;
        }
        .totals-table .row.highlight .value {
            font-weight: 800;
        }
        .totals-table .row.border-top {
            border-top: 1px solid #e5e7eb;
            margin-top: 4px;
        }

        /* ── Payment Block ── */
        .payment-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 32px;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px dashed #d1d5db;
        }
        .payment-info {
            flex: 1;
        }
        .payment-info .pi-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #9ca3af;
            margin-bottom: 8px;
        }
        .payment-grid {
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 4px 16px;
            font-size: 14px;
        }
        .payment-grid .pg-label { color: #6b7280; font-weight: 500; }
        .payment-grid .pg-value { color: #1a1a2e; font-weight: 600; font-variant-numeric: tabular-nums; }

        /* ── Footer ── */
        .invoice-footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 12px;
            color: #9ca3af;
        }
        .invoice-footer .thanks {
            font-size: 16px;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        /* ── Toolbar (No Print) ── */
        .toolbar {
            max-width: 800px;
            margin: 16px auto 0;
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        .toolbar a, .toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .toolbar .btn-print {
            background: #1a1a2e;
            color: #fff;
        }
        .toolbar .btn-print:hover { background: #2d2d4a; }
        .toolbar .btn-mode {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #d1d5db;
        }
        .toolbar .btn-mode:hover { background: #e5e7eb; }
        .toolbar .btn-mode.active {
            background: #dbeafe;
            color: #1e40af;
            border-color: #93c5fd;
        }

        /* ── Thermal Override ── */
        .thermal .invoice {
            max-width: 300px;
            padding: 16px;
            box-shadow: none;
            border-radius: 0;
        }
        .thermal .invoice-header {
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding-bottom: 12px;
            border-bottom-width: 1px;
        }
        .thermal .invoice-brand h1 { font-size: 18px; }
        .thermal .invoice-id { text-align: center; margin-top: 8px; }
        .thermal .invoice-id .number { font-size: 16px; }
        .thermal .invoice-meta { flex-direction: column; gap: 8px; padding: 12px 0; }
        .thermal .items-table thead th { padding: 6px 8px; font-size: 10px; }
        .thermal .items-table tbody td { padding: 6px 8px; font-size: 12px; }
        .thermal .totals-table { width: 100%; }
        .thermal .totals-table .row { padding: 4px 0; font-size: 13px; }
        .thermal .totals-table .row.highlight { font-size: 14px; padding: 8px; }
        .thermal .payment-section { flex-direction: column; gap: 12px; margin-top: 16px; padding-top: 12px; }
        .thermal .invoice-footer { margin-top: 16px; }

        /* ── Print Styles ── */
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
            .invoice { box-shadow: none; margin: 0; padding: 32px; max-width: none; }
        }
    </style>
</head>
<body class="{{ $mode === 'thermal' ? 'thermal' : '' }}">

    {{-- ── Toolbar ── --}}
    <div class="toolbar no-print">
        <button class="btn-print" onclick="window.print()">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
            Print Invoice
        </button>
        <a href="{{ route('sales.receipt', ['sale' => $sale->id, 'mode' => 'a4']) }}" class="btn-mode {{ $mode === 'a4' ? 'active' : '' }}">A4 Format</a>
        <a href="{{ route('sales.receipt', ['sale' => $sale->id, 'mode' => 'thermal']) }}" class="btn-mode {{ $mode === 'thermal' ? 'active' : '' }}">Thermal</a>
    </div>

    {{-- ── Invoice ── --}}
    <div class="invoice">

        {{-- Header --}}
        <div class="invoice-header">
            <div class="invoice-brand">
                <h1>{{ $pharmacy->name ?? 'Pharmacy' }}</h1>
                <div class="tagline">Licensed Pharmaceutical Retailer</div>
            </div>
            <div class="invoice-id">
                <div class="label">Invoice</div>
                <div class="number">{{ $sale->sale_number }}</div>
                @php
                    $statusClass = match($sale->status) {
                        'completed' => 'status-completed',
                        'voided' => 'status-voided',
                        'refunded' => 'status-refunded',
                        default => 'status-completed',
                    };
                @endphp
                <span class="status {{ $statusClass }}">{{ ucfirst($sale->status) }}</span>
            </div>
        </div>

        {{-- Meta Row --}}
        <div class="invoice-meta">
            <div class="meta-block">
                <div class="meta-title">Date & Time</div>
                <div class="meta-value">
                    <strong>{{ $sale->sold_at ? $sale->sold_at->format('d M, Y') : now()->format('d M, Y') }}</strong><br>
                    {{ $sale->sold_at ? $sale->sold_at->format('h:i A') : '' }}
                </div>
            </div>
            <div class="meta-block">
                <div class="meta-title">Cashier</div>
                <div class="meta-value">
                    <strong>{{ $sale->seller?->name ?? 'Staff' }}</strong>
                </div>
            </div>
            @if($sale->prescription_id)
            <div class="meta-block">
                <div class="meta-title">Prescription</div>
                <div class="meta-value">
                    <strong>#{{ $sale->prescription_id }}</strong>
                </div>
            </div>
            @endif
            @if($sale->approved_by)
            <div class="meta-block">
                <div class="meta-title">Approved By</div>
                <div class="meta-value">
                    <strong>ID #{{ $sale->approved_by }}</strong>
                    @if($sale->approval_reason)
                        <br><span style="font-size: 12px; color: #6b7280;">{{ $sale->approval_reason }}</span>
                    @endif
                </div>
            </div>
            @endif
        </div>

        {{-- Items Table --}}
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 36px;">#</th>
                    <th>Item Description</th>
                    <th class="center">Qty</th>
                    <th class="num">Unit Price</th>
                    <th class="num">Discount</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $index => $item)
                    <tr>
                        <td class="sn">{{ $index + 1 }}</td>
                        <td>
                            <div class="item-name">{{ $item->medicine?->name ?? 'Unknown Item' }}</div>
                            <div class="item-batch">Batch: {{ $item->batch?->batch_number ?? '—' }}
                                @if($item->batch?->expiry_date)
                                    · Exp: {{ \Carbon\Carbon::parse($item->batch->expiry_date)->format('M Y') }}
                                @endif
                            </div>
                        </td>
                        <td class="center">{{ $item->quantity }}</td>
                        <td class="num">@currency((float) $item->unit_price)</td>
                        <td class="num">
                            @if((float) $item->line_discount > 0)
                                @currency((float) $item->line_discount)
                            @else
                                <span style="color: #d1d5db;">—</span>
                            @endif
                        </td>
                        <td class="num">@currency((float) $item->line_total)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Totals --}}
        <div class="totals-section">
            <div class="totals-table">
                <div class="row">
                    <span class="label">Subtotal</span>
                    <span class="value">@currency((float) $sale->subtotal)</span>
                </div>
                @if((float) $sale->discount_amount > 0)
                <div class="row">
                    <span class="label">Discount</span>
                    <span class="value" style="color: #dc2626;">−@currency((float) $sale->discount_amount)</span>
                </div>
                @endif
                @if((float) $sale->tax_amount > 0)
                <div class="row">
                    <span class="label">Tax</span>
                    <span class="value">@currency((float) $sale->tax_amount)</span>
                </div>
                @endif
                <div class="row highlight">
                    <span class="label">Total Due</span>
                    <span class="value">@currency((float) $sale->total_amount)</span>
                </div>
            </div>
        </div>

        {{-- Payment Details --}}
        <div class="payment-section">
            <div class="payment-info">
                <div class="pi-title">Payment Details</div>
                <div class="payment-grid">
                    <span class="pg-label">Method</span>
                    <span class="pg-value">{{ ucfirst($sale->payment_method) }}</span>

                    <span class="pg-label">Amount Paid</span>
                    <span class="pg-value">@currency((float) $sale->paid_amount)</span>

                    @if((float) $sale->change_amount > 0)
                    <span class="pg-label">Change Due</span>
                    <span class="pg-value">@currency((float) $sale->change_amount)</span>
                    @endif

                    @if($sale->payment_method === 'credit')
                    <span class="pg-label">Balance Due</span>
                    <span class="pg-value" style="color: #dc2626; font-weight: 700;">
                        @currency(max(0, (float)$sale->total_amount - (float)$sale->paid_amount))
                    </span>
                    @endif
                </div>
            </div>

            @if($sale->notes)
            <div class="payment-info">
                <div class="pi-title">Notes</div>
                <div style="font-size: 14px; color: #374151;">{{ $sale->notes }}</div>
            </div>
            @endif
        </div>

        {{-- Footer --}}
        <div class="invoice-footer">
            <div class="thanks">Thank you for your purchase!</div>
            <div>This invoice was generated electronically and is valid without a signature.</div>
            <div style="margin-top: 4px;">{{ $pharmacy->name ?? 'Pharmacy' }} · {{ $sale->sold_at ? $sale->sold_at->format('d M, Y h:i A') : '' }}</div>
        </div>

    </div>
</body>
</html>
