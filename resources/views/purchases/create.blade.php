@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--purchases"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-file-plus&quot;><path d=&quot;M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z&quot;/><path d=&quot;M14 2v4a2 2 0 0 0 2 2h4&quot;/><path d=&quot;M9 15h6&quot;/><path d=&quot;M12 18v-6&quot;/></svg>'"
    title="Create Purchase Order"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>Draft Phase</span>'"
>
    <x-slot:actions>
        <a href="{{ route('purchases.index') }}" class="btn btn-soft" title="Back to Orders">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-left" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>' !!} Back to List
        </a>
    </x-slot:actions>
</x-page-hero>

<form method="POST" action="{{ route('purchases.store') }}" id="po-form">
    @csrf
    <div class="pos-grid stagger">
        <section class="pos-main">
            <div class="card data-card data-card--accent" style="margin-bottom: 24px;">
                <h3>Order Details</h3>
                <div style="display: flex; gap: 24px; flex-wrap: wrap;">
                    <div class="field" style="flex: 2; min-width: 250px;">
                        <label>Supplier *</label>
                        <select name="supplier_id" required>
                            <option value="">-- Select Supplier --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field" style="flex: 1; min-width: 150px;">
                        <label>Order Date</label>
                        <input type="date" name="ordered_at" value="{{ today()->format('Y-m-d') }}">
                    </div>
                    <div class="field" style="flex: 1; min-width: 150px;">
                        <label>Expected Date</label>
                        <input type="date" name="expected_at">
                    </div>
                </div>
            </div>

            <div class="card" style="margin-bottom: 24px;">
                <h3>Order Items</h3>
                <div class="table-wrap">
                    <table class="table" id="items-table">
                        <thead>
                            <tr>
                                <th>Medicine *</th>
                                <th style="width: 100px;">Qty *</th>
                                <th style="width: 130px;">Unit Cost *</th>
                                <th style="width: 130px;">Sugg. Retail</th>
                                <th style="width: 100px; text-align:right;">Total</th>
                                <th style="width: 60px;"></th>
                            </tr>
                        </thead>
                        <tbody id="items-body">
                            <!-- Rows added dynamically via JS -->
                        </tbody>
                    </table>
                </div>
                <div style="margin-top: 16px;">
                    <button type="button" class="btn btn-soft" onclick="addPoRow()">
                        {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>' !!} Add Item Line
                    </button>
                </div>
            </div>
        </section>

        <aside class="pos-summary">
            <h3>Order Summary</h3>
            <div class="summary-box">
                <div class="summary-row">
                    <span>Total Items</span>
                    <strong id="summary-items">0</strong>
                </div>
                <div class="summary-row" style="font-size: 20px; border-bottom: 0; margin-top: 12px; padding-top: 12px; border-top: 1px dashed var(--clr-border);">
                    <span>Estimated Total</span>
                    <strong id="summary-total">@currency(0)</strong>
                </div>
            </div>
            
            <div class="field" style="margin-top: 24px;">
                <label>Notes / Instructions</label>
                <textarea name="notes" rows="4" placeholder="Optional notes for the supplier or receiving staff..."></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top: 24px;">
                Create Purchase Order
            </button>
        </aside>
    </div>
</form>

<script>
    const medicines = @json($medicines->map(fn($m) => ['id' => $m->id, 'name' => $m->name, 'sku' => $m->sku])->toArray());
    const tbody = document.getElementById('items-body');

    function addPoRow() {
        const tr = document.createElement('tr');
        
        let options = '<option value="">Select...</option>';
        medicines.forEach(m => {
            options += `<option value="${m.id}">${m.name} (${m.sku})</option>`;
        });

        tr.innerHTML = `
            <td>
                <select name="item_medicine_id[]" required style="width: 100%;">${options}</select>
            </td>
            <td>
                <input type="number" name="item_ordered_qty[]" min="1" value="1" required style="width: 100%;" onchange="calcTotal()">
            </td>
            <td>
                <input type="number" name="item_unit_cost[]" min="0" step="0.01" value="0.00" required style="width: 100%;" onchange="calcTotal()">
            </td>
            <td>
                <input type="number" name="item_selling_price[]" min="0" step="0.01" placeholder="Optional" style="width: 100%;">
            </td>
            <td style="text-align:right; vertical-align:middle; font-weight:600;" class="row-total">
                ${formatCurrency(0)}
            </td>
            <td style="text-align:center; vertical-align:middle;">
                <button type="button" class="btn-ghost" style="color:var(--clr-red); padding:4px;" onclick="this.closest('tr').remove(); calcTotal();">
                    {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-trash-2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>' !!}
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        calcTotal();
    }

    const currencyConfig = {
        code: '{{ app(\App\Services\SettingService::class)->get("system.currency", "USD") }}',
        rate: {{ app(\App\Services\SettingService::class)->get("system.currency_rate_npr", 135.0) }}
    };

    function formatCurrency(amount) {
        if (currencyConfig.code === 'NPR') {
            return 'Rs ' + (amount * currencyConfig.rate).toFixed(2);
        }
        return '$' + amount.toFixed(2);
    }

    function calcTotal() {
        let total = 0;
        let qtyTotal = 0;
        const rows = tbody.querySelectorAll('tr');
        rows.forEach(tr => {
            const qty = parseFloat(tr.querySelector('input[name="item_ordered_qty[]"]').value) || 0;
            const cost = parseFloat(tr.querySelector('input[name="item_unit_cost[]"]').value) || 0;
            const rowTotal = qty * cost;
            tr.querySelector('.row-total').textContent = formatCurrency(rowTotal);
            total += rowTotal;
            qtyTotal += qty;
        });
        document.getElementById('summary-total').textContent = formatCurrency(total);
        document.getElementById('summary-items').textContent = qtyTotal.toString();
    }

    // Add one row by default
    addPoRow();
</script>
@endsection
