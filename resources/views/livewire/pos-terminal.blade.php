<div class="pos-grid">
    <section class="pos-main">
        <h1>POS Terminal</h1>

        @if (session('status'))
            <p class="flash">{{ session('status') }}</p>
            @if ($lastSaleId)
                <p><a target="_blank" href="{{ route('sales.receipt', ['sale' => $lastSaleId]) }}">Print Last Receipt</a></p>
            @endif
            @if (str_contains((string) session('status'), 'queued'))
                <p class="pos-warn">Checkout was queued due to a temporary issue. Replay it from POS Queue when the connection is stable.</p>
            @endif
        @endif
        @if ($errors->any())
            <p class="pos-error">{{ $errors->first() }}</p>
        @endif
        @foreach ($warnings as $warning)
            <p class="pos-warn">{{ $warning }}</p>
        @endforeach

        <p>F2: search, F3: barcode, F10: checkout</p>

        @if (count($this->checkoutBlockers))
            <div class="pos-blockers">
                <strong>Checkout blocked:</strong>
                <ul>
                    @foreach ($this->checkoutBlockers as $blocker)
                        <li>{{ $blocker }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="pos-toolbar">
            <input id="pos-search" type="text" wire:model.live="query" placeholder="Search medicine by name or SKU">
            <input id="pos-barcode" type="text" wire:model.live="barcode" placeholder="Barcode / SKU scan">
            <button class="pos-btn-lg" type="button" wire:click="addByBarcode">Add Scan</button>
            <button class="pos-btn-lg" type="button" wire:click="clearCart" onclick="return confirm('Clear the current cart?')">Clear Cart</button>
        </div>

        <div class="pos-search-results">
            @foreach ($this->searchResults as $medicine)
                <button class="pos-btn-lg" type="button" wire:click="addMedicine({{ $medicine->id }})">
                    {{ $medicine->name }} ({{ $medicine->sku }})
                    <span class="stock-meta">Stock: {{ $medicine->available_stock }}</span>
                    @if($medicine->low_stock)
                        <span class="low-stock-badge">LOW</span>
                    @endif
                </button>
            @endforeach
        </div>

        <table>
            <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Discount</th>
                    <th>Tax Exempt</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cart as $index => $line)
                    <tr>
                        <td>{{ $line['name'] }}</td>
                        <td>
                            <button type="button" wire:click="decrementQty('{{ $index }}')">-</button>
                            <input type="number" wire:model.blur="cart.{{ $index }}.quantity" min="1">
                            <button type="button" wire:click="incrementQty('{{ $index }}')">+</button>
                        </td>
                        <td><input type="number" wire:model.blur="cart.{{ $index }}.unit_price" step="0.01" min="0"></td>
                        <td><input type="number" wire:model.blur="cart.{{ $index }}.line_discount" step="0.01" min="0"></td>
                        <td><input type="checkbox" wire:model.live="cart.{{ $index }}.tax_exempt"></td>
                        <td><button type="button" wire:click="removeLine('{{ $index }}')" onclick="return confirm('Remove this item?')">Remove</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No items in cart.</td></tr>
                @endforelse
            </tbody>
        </table>

        <hr>
        <h3>Hold / Resume</h3>
        <label>
            Hold Label
            <input type="text" wire:model.live="holdLabel" placeholder="e.g. Counter #2">
        </label>
        <button class="pos-btn-lg" type="button" wire:click="holdCurrentCart">Hold Current Cart</button>
        <div>
            @foreach ($this->heldCarts as $hold)
                <div>
                    {{ $hold->hold_number }} {{ $hold->label ? '('.$hold->label.')' : '' }} - {{ $hold->created_at }}
                    <button type="button" wire:click="resumeHold({{ $hold->id }})">Resume</button>
                </div>
            @endforeach
        </div>
    </section>

    <aside class="pos-summary">
        <h2>Checkout Summary</h2>

        <label>
            Prescription (optional)
            <select wire:model.live="prescriptionId">
                <option value="">None</option>
                @foreach ($this->pendingPrescriptions as $rx)
                    <option value="{{ $rx->id }}">{{ $rx->prescription_number }} ({{ $rx->status }})</option>
                @endforeach
            </select>
        </label>

        <label>
            Bill Discount
            <input type="number" wire:model.live="billDiscount" step="0.01" min="0">
        </label>
        @if ($billDiscount > ($this->quote['subtotal'] ?? 0))
            <p class="pos-hint">Discount cannot exceed subtotal.</p>
        @endif

        <label>
            Payment Method
            <select wire:model.live="tenderMethod">
                <option value="cash">Cash</option>
                <option value="card">Card</option>
                <option value="mobile">Mobile</option>
                <option value="credit">Credit</option>
            </select>
        </label>
        <label>
            Paid Amount
            <input type="number" wire:model.live="tenderAmount" step="0.01" min="0" @disabled($tenderMethod === 'credit') @if($tenderMethod==='credit') title="Credit sale sets paid amount to 0" @endif>
        </label>
        @if ($tenderMethod !== 'credit' && $this->amountDue > 0)
            <p class="pos-hint">Collect remaining {{ $this->formatCurrency($this->amountDue) }} before checkout.</p>
        @endif

        <label>
            Sold At (optional backdate)
            <input type="datetime-local" wire:model.live="soldAt">
        </label>

        <p>Subtotal: {{ $this->formatCurrency($this->quote['subtotal'] ?? 0) }}</p>
        <p>Tax: {{ $this->formatCurrency($this->quote['tax_amount'] ?? 0) }}</p>
        <p>Discount: {{ $this->formatCurrency($this->quote['discount_amount'] ?? 0) }}</p>
        <p>Total: {{ $this->formatCurrency($this->quote['total_amount'] ?? 0) }}</p>
        <p>Amount Due: {{ $this->formatCurrency($this->amountDue) }}</p>
        <p>Change Due: {{ $this->formatCurrency($this->changeDue) }}</p>

        @if ($this->approvalRequired)
            <p>Approval required for this checkout.</p>
            <label>
                Approved By
                <select wire:model.live="approvedBy">
                    <option value="">Select approver</option>
                    @foreach ($this->approvers as $approver)
                        <option value="{{ $approver->id }}">{{ $approver->name }} ({{ $approver->email }})</option>
                    @endforeach
                </select>
            </label>
            <label>
                Approval Reason
                <input type="text" wire:model.live="approvalReason" placeholder="Required: reason for override/backdate">
            </label>
            <label>
                Approver Password
                <input type="password" wire:model.live="approvalPassword" placeholder="Manager/Owner password">
            </label>
        @endif

        <button id="pos-checkout" class="pos-btn-xl" type="button" wire:click="completeSale" wire:loading.attr="disabled" @disabled(!$this->canCheckout || $checkoutInFlight)>Checkout</button>
    </aside>

    <script>
        document.addEventListener('keydown', (event) => {
            if (event.key === 'F2') {
                event.preventDefault();
                document.getElementById('pos-search')?.focus();
            }
            if (event.key === 'F3') {
                event.preventDefault();
                document.getElementById('pos-barcode')?.focus();
            }
            if (event.key === 'F10') {
                event.preventDefault();
                document.getElementById('pos-checkout')?.click();
            }
        });

        window.addEventListener('pos-focus-barcode', () => {
            const input = document.getElementById('pos-barcode');
            if (input) {
                input.focus();
                input.select?.();
            }
        });

        window.addEventListener('pos-tone', (event) => {
            const type = event?.detail?.type || 'ok';
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);

            const map = {
                ok: 880,
                warn: 660,
                error: 280
            };

            osc.frequency.value = map[type] || 880;
            gain.gain.value = 0.03;
            osc.start();
            setTimeout(() => {
                osc.stop();
                ctx.close();
            }, 90);
        });
    </script>
</div>
