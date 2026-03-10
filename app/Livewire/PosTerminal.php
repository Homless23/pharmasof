<?php

namespace App\Livewire;

use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\User;
use App\Support\CurrentPharmacy;
use App\Services\PosHoldService;
use App\Services\PosQueueService;
use App\Services\SaleService;
use App\Services\SettingService;
use RuntimeException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

class PosTerminal extends Component
{
    public string $query = '';

    public array $cart = [];

    public float $billDiscount = 0;

    public ?int $approvedBy = null;

    public string $approvalReason = '';

    public string $approvalPassword = '';

    public array $warnings = [];

    public ?string $soldAt = null;

    public string $checkoutToken = '';

    public ?int $lastSaleId = null;

    public array $tenders = [];

    public string $tenderMethod = 'cash';

    public float $tenderAmount = 0;

    public float $paidAmount = 0;

    public string $holdLabel = '';

    public string $barcode = '';

    public ?int $prescriptionId = null;

    public bool $strictMode = true;

    public bool $checkoutInFlight = false;

    public bool $highTotalConfirmed = false;

    public array $interactions = [];

    public function mount(): void
    {
        $this->checkoutToken = (string) Str::uuid();
        $this->dispatch('pos-focus-barcode');
    }

    public function getCurrencyRate(): float
    {
        $currency = app(SettingService::class)->get('system.currency', 'USD');
        return $currency === 'NPR' ? (float) app(SettingService::class)->get('system.currency_rate_npr', 135.0) : 1.0;
    }

    public function formatCurrency(float $amount): string
    {
        $currency = app(SettingService::class)->get('system.currency', 'USD');
        if ($currency === 'NPR') {
            return 'Rs ' . number_format($amount, 2);
        }
        return '$' . number_format($amount, 2);
    }

    private function getBaseCart(): array
    {
        $rate = $this->getCurrencyRate();
        $baseCart = [];
        foreach ($this->cart as $key => $line) {
            $line['unit_price'] = round($line['unit_price'] / $rate, 4);
            $line['line_discount'] = round($line['line_discount'] / $rate, 4);
            $baseCart[$key] = $line;
        }
        return array_values($baseCart);
    }

    private function getBaseTenders(): array
    {
        $rate = $this->getCurrencyRate();
        return array_map(function($t) use ($rate) {
            return [
                'method' => $t['method'],
                'amount' => round($t['amount'] / $rate, 4),
            ];
        }, $this->activeTenders());
    }

    private function getBaseBillDiscount(): float
    {
        return round((float) $this->billDiscount / $this->getCurrencyRate(), 4);
    }

    public function checkInteractions(): void
    {
        $this->interactions = [];
        $mockPairs = [
            ['sildenafil', 'nitroglycerin'],
            ['warfarin', 'aspirin'],
            ['clopidogrel', 'omeprazole'],
            ['amiodarone', 'digoxin'],
        ];

        $inCart = [];
        foreach ($this->cart as $line) {
            $inCart[] = strtolower($line['generic_name'] ?? $line['name']);
        }

        foreach ($mockPairs as $pair) {
            $found1 = false;
            $found2 = false;
            foreach ($inCart as $item) {
                if (str_contains($item, $pair[0])) $found1 = true;
                if (str_contains($item, $pair[1])) $found2 = true;
            }
            if ($found1 && $found2) {
                $this->interactions[] = "Severe interaction risk: " . ucfirst($pair[0]) . " + " . ucfirst($pair[1]);
            }
        }
    }

    public function addMedicine(int $medicineId): void
    {
        $medicine = Medicine::query()->where('is_active', true)->find($medicineId);
        if (! $medicine) {
            $this->addError('cart', 'Selected medicine is not available.');
            $this->dispatch('pos-tone', type: 'error');
            return;
        }
        $stock = $this->availableStockForMedicine((int) $medicine->id);
        if ($stock <= 0) {
            $this->addError('cart', "No sellable stock for {$medicine->name}.");
            $this->dispatch('pos-tone', type: 'error');
            return;
        }

        $lineKey = (string) $medicine->id;
        if (! isset($this->cart[$lineKey])) {
            $maxCartLines = max(1, (int) app(SettingService::class)->get('sale.max_cart_lines', 40));
            if (count($this->cart) >= $maxCartLines) {
                $this->addError('cart', "Cart line limit reached ({$maxCartLines}). Complete, hold, or remove items.");
                $this->dispatch('pos-tone', type: 'error');
                return;
            }

            $price = (float) ($medicine->batches()->orderBy('expiry_date')->value('selling_price') ?? 0);
            $price = round($price * $this->getCurrencyRate(), 2);
            $this->cart[$lineKey] = [
                'medicine_id' => $medicine->id,
                'name' => $medicine->name,
                'generic_name' => $medicine->generic_name,
                'is_lasa' => $medicine->is_lasa,
                'lasa_warning' => $medicine->lasa_warning,
                'image_url' => $medicine->image_url,
                'quantity' => 1,
                'unit_price' => $price,
                'line_discount' => 0,
                'tax_exempt' => false,
            ];
            $this->checkInteractions();
            return;
        }

        $this->cart[$lineKey]['quantity']++;
        $this->sanitizeCartLine($lineKey);
        $this->checkInteractions();
    }

    public function addByBarcode(): void
    {
        $barcode = trim($this->barcode);
        if ($barcode === '') {
            return;
        }

        $medicine = Medicine::query()
            ->where('is_active', true)
            ->where('sku', $barcode)
            ->first();

        if (! $medicine) {
            $this->addError('barcode', 'No medicine found for barcode/SKU.');
            $this->dispatch('pos-tone', type: 'error');
            return;
        }

        $this->addMedicine($medicine->id);
        $this->barcode = '';
        $this->dispatch('pos-tone', type: 'ok');
        $this->dispatch('pos-focus-barcode');
    }

    public function removeLine(string $lineKey): void
    {
        unset($this->cart[$lineKey]);
        $this->checkInteractions();
    }

    public function incrementQty(string $lineKey): void
    {
        if (! isset($this->cart[$lineKey])) {
            return;
        }
        $this->cart[$lineKey]['quantity'] = ((int) $this->cart[$lineKey]['quantity']) + 1;
        $this->sanitizeCartLine($lineKey);
    }

    public function decrementQty(string $lineKey): void
    {
        if (! isset($this->cart[$lineKey])) {
            return;
        }
        $next = ((int) $this->cart[$lineKey]['quantity']) - 1;
        if ($next <= 0) {
            unset($this->cart[$lineKey]);
            return;
        }
        $this->cart[$lineKey]['quantity'] = $next;
        $this->sanitizeCartLine($lineKey);
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->billDiscount = 0;
        $this->tenders = [];
        $this->tenderMethod = 'cash';
        $this->tenderAmount = 0;
        $this->paidAmount = 0;
        $this->prescriptionId = null;
        $this->approvedBy = null;
        $this->approvalReason = '';
        $this->approvalPassword = '';
        $this->soldAt = null;
        $this->highTotalConfirmed = false;
        $this->warnings = [];
        $this->interactions = [];
        $this->dispatch('pos-focus-barcode');
    }

    public function completeSale(SaleService $sales, PosQueueService $queue): void
    {
        if ($this->checkoutInFlight) {
            return;
        }

        $this->checkoutInFlight = true;
        foreach (array_keys($this->cart) as $key) {
            $this->sanitizeCartLine($key);
        }

        if (! $this->canCheckout && $this->strictMode) {
            $this->addError('checkout', $this->checkoutBlockers[0] ?? 'Checkout is blocked.');
            $this->dispatch('pos-tone', type: 'error');
            $this->checkoutInFlight = false;
            return;
        }

        try {
            $requiresApproval = $sales->approvalRequired([
                'lines' => $this->getBaseCart(),
                'bill_discount' => $this->getBaseBillDiscount(),
                'sold_at' => $this->soldAt,
            ]);

            $sale = $sales->complete([
                'lines' => $this->getBaseCart(),
                'bill_discount' => $this->getBaseBillDiscount(),
                'sold_by' => Auth::id(),
                'approved_by' => $requiresApproval ? $this->approvedBy : null,
                'approval_reason' => $requiresApproval ? $this->approvalReason : null,
                'approval_password' => $requiresApproval ? $this->approvalPassword : null,
                'sold_at' => $this->soldAt ?: null,
                'tenders' => $this->getBaseTenders(),
                'prescription_id' => $this->prescriptionId,
                'idempotency_key' => $this->checkoutToken,
            ]);

            $this->cart = [];
            $this->billDiscount = 0;
            $this->approvedBy = null;
            $this->approvalReason = '';
            $this->approvalPassword = '';
            $this->soldAt = null;
            $this->highTotalConfirmed = false;
            $this->tenders = [];
            $this->tenderMethod = 'cash';
            $this->tenderAmount = 0;
            $this->paidAmount = 0;
            $this->prescriptionId = null;
            $this->warnings = [];
            $this->checkoutToken = (string) Str::uuid();
            $this->lastSaleId = $sale->id;
            session()->flash('status', 'Sale completed successfully.');
            $this->dispatch('pos-tone', type: 'ok');
            $this->dispatch('pos-focus-barcode');
        } catch (\Throwable $e) {
            if ($queue->shouldQueueFallback($e)) {
                $payload = [
                    'lines' => $this->getBaseCart(),
                    'bill_discount' => $this->getBaseBillDiscount(),
                    'sold_by' => Auth::id(),
                    'approved_by' => $requiresApproval ? $this->approvedBy : null,
                    'approval_reason' => $requiresApproval ? $this->approvalReason : null,
                    'approval_password' => $requiresApproval ? $this->approvalPassword : null,
                    'sold_at' => $this->soldAt ?: null,
                    'tenders' => $this->getBaseTenders(),
                    'prescription_id' => $this->prescriptionId,
                    'idempotency_key' => $this->checkoutToken,
                ];
                $entry = $queue->enqueueCheckout($payload, Auth::id(), $e->getMessage());
                $this->cart = [];
                $this->billDiscount = 0;
                $this->approvedBy = null;
                $this->approvalReason = '';
                $this->approvalPassword = '';
                $this->soldAt = null;
                $this->highTotalConfirmed = false;
                $this->tenders = [];
                $this->tenderMethod = 'cash';
                $this->tenderAmount = 0;
                $this->paidAmount = 0;
                $this->prescriptionId = null;
                $this->warnings = [];
                $this->checkoutToken = (string) Str::uuid();
                session()->flash('status', "Sale temporarily queued (Queue #{$entry->id}) due to transient issue.");
                $this->dispatch('pos-tone', type: 'warn');
                $this->dispatch('pos-focus-barcode');
                $this->checkoutInFlight = false;
                return;
            }

            $this->addError('checkout', $e->getMessage());
            $this->dispatch('pos-tone', type: 'error');
        } finally {
            $this->checkoutInFlight = false;
        }
    }

    public function getPatientAllergiesProperty(): ?string
    {
        if (! $this->prescriptionId) {
            return null;
        }
        $rx = Prescription::with('patient')->find($this->prescriptionId);
        return $rx?->patient?->allergies;
    }

    public function getPatientHistoryProperty()
    {
        if (! $this->prescriptionId) {
            return collect();
        }
        $rx = Prescription::find($this->prescriptionId);
        if (!$rx || !$rx->patient_id) {
            return collect();
        }

        return \App\Models\SaleItem::query()
            ->whereHas('sale', function ($query) use ($rx) {
                $query->where('patient_id', $rx->patient_id)
                      ->where('status', 'completed');
            })
            ->with(['medicine:id,name,generic_name', 'sale:id,sold_at'])
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }

    public function getSearchResultsProperty()
    {
        if (trim($this->query) === '') {
            return collect();
        }
        return Medicine::query()
            ->where('pharmacy_id', app(\App\Support\CurrentPharmacy::class)->id())
            ->where('is_active', true)
            ->where(function ($query): void {
                $terms = array_filter(explode(' ', trim($this->query)));
                foreach ($terms as $term) {
                    $query->where(function ($q) use ($term): void {
                        $q->where('name', 'like', "%{$term}%")
                          ->orWhere('generic_name', 'like', "%{$term}%")
                          ->orWhere('sku', 'like', "%{$term}%");
                    });
                }
            })
            ->orderBy('name')
            ->limit(15)
            ->get()
            ->map(function (Medicine $medicine) {
                $pharmacyId = (int) app(CurrentPharmacy::class)->id();
                $availableStock = (int) $medicine->batches()
                    ->where('pharmacy_id', $pharmacyId)
                    ->where('quantity_remaining', '>', 0)
                    ->whereDate('expiry_date', '>=', today()->toDateString())
                    ->sum('quantity_remaining');
                $medicine->available_stock = $availableStock;
                $medicine->low_stock = $medicine->reorder_level > 0 && $availableStock <= $medicine->reorder_level;

                return $medicine;
            });
    }

    public function getQuoteProperty(SaleService $sales): array
    {
        try {
            $rate = $this->getCurrencyRate();
            $baseQuote = $sales->quote(
                $this->getBaseCart(),
                $this->getBaseBillDiscount()
            );
            return [
                'subtotal' => round(
                    $baseQuote['subtotal'] * $rate, 2
                ),
                'tax_amount' => round(
                    $baseQuote['tax_amount'] * $rate, 2
                ),
                'discount_amount' => round(
                    $baseQuote['discount_amount'] * $rate, 2
                ),
                'total_amount' => round(
                    $baseQuote['total_amount'] * $rate, 2
                ),
            ];
        } catch (Throwable) {
            return ['subtotal' => 0, 'tax_amount' => 0, 'discount_amount' => 0, 'total_amount' => 0];
        }
    }

    public function getApprovalRequiredProperty(SaleService $sales): bool
    {
        try {
            return $sales->approvalRequired([
                'lines' => $this->getBaseCart(),
                'bill_discount' => $this->getBaseBillDiscount(),
                'sold_at' => $this->soldAt,
            ]);
        } catch (Throwable) {
            return false;
        }
    }

    public function getApproversProperty()
    {
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();
        /** @var \App\Models\User|null $currentUser */
        $currentUser = Auth::user();

        return User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['Owner', 'Manager']))
            ->where(function ($query) use ($pharmacyId, $currentUser): void {
                $query->where('pharmacy_id', $pharmacyId);
                if ($currentUser?->hasRole('Owner')) {
                    $query->orWhere('id', $currentUser->id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function getPendingPrescriptionsProperty()
    {
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();
        return Prescription::query()
            ->where('pharmacy_id', $pharmacyId)
            ->whereIn('status', ['pending', 'partially_dispensed'])
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'prescription_number', 'patient_id', 'status']);
    }

    public function getChangeDueProperty(): float
    {
        $paid = collect($this->activeTenders())->sum('amount');
        return round(max(0, $paid - (float) ($this->quote['total_amount'] ?? 0)), 2);
    }

    public function getAmountDueProperty(): float
    {
        $paid = collect($this->activeTenders())->sum('amount');
        return round(max(0, (float) ($this->quote['total_amount'] ?? 0) - $paid), 2);
    }

    public function getCheckoutBlockersProperty(): array
    {
        $blockers = [];
        $maxLineQuantity = max(1, (int) app(SettingService::class)->get('sale.max_line_quantity', 999));
        $maxCartLines = max(1, (int) app(SettingService::class)->get('sale.max_cart_lines', 40));

        if ($this->cart === []) {
            $blockers[] = 'Add at least one medicine to continue.';
        }
        if (count($this->cart) > $maxCartLines) {
            $blockers[] = "Cart lines exceed allowed limit of {$maxCartLines}.";
        }

        foreach ($this->cart as $line) {
            $lineName = (string) ($line['name'] ?? 'Line');
            $lineQty = (int) ($line['quantity'] ?? 0);
            $lineMedicineId = (int) ($line['medicine_id'] ?? 0);
            if ((int) ($line['quantity'] ?? 0) > $maxLineQuantity) {
                $blockers[] = "{$lineName} exceeds max line quantity of {$maxLineQuantity}.";
            }

            $availableStock = $this->availableStockForMedicine($lineMedicineId);
            if ($lineQty > $availableStock) {
                $blockers[] = "{$lineName} has insufficient sellable stock ({$availableStock} available).";
            }
        }

        if ($this->billDiscount > (float) ($this->quote['subtotal'] ?? 0)) {
            $blockers[] = 'Bill discount cannot exceed subtotal.';
        }

        if ($this->amountDue > 0 && !collect($this->activeTenders())->contains('method', 'credit')) {
            $blockers[] = 'Paid amount is less than total.';
        }
        if ($this->requiresHighTotalConfirmation && ! $this->highTotalConfirmed) {
            $blockers[] = 'Confirm unusually high total before checkout.';
        }

        if ($this->approvalRequired) {
            if (! $this->approvedBy) {
                $blockers[] = 'Select an approver.';
            }
            if (trim($this->approvalReason) === '') {
                $blockers[] = 'Enter approval reason.';
            }
            if (trim($this->approvalPassword) === '') {
                $blockers[] = 'Enter approver password.';
            }
        }

        return $blockers;
    }

    public function getCanCheckoutProperty(): bool
    {
        return count($this->checkoutBlockers) === 0;
    }

    public function updatedBillDiscount($value): void
    {
        $this->billDiscount = max(0, round((float) $value, 2));
        $this->highTotalConfirmed = false;
    }

    public function updatedCart(): void
    {
        foreach (array_keys($this->cart) as $lineKey) {
            $this->sanitizeCartLine((string) $lineKey);
        }
        $this->checkInteractions();
        $this->highTotalConfirmed = false;
    }

    public function updatedTenderMethod(): void
    {
        $this->highTotalConfirmed = false;
        if ($this->tenderMethod === 'credit') {
            $this->tenderAmount = 0;
            $this->paidAmount = 0;
            return;
        }

        if ($this->tenderAmount <= 0) {
            $this->tenderAmount = (float) $this->getAmountDueProperty();
            $this->paidAmount = $this->tenderAmount;
        }
    }

    public function updatedTenderAmount($value): void
    {
        $this->tenderAmount = max(0.0, round((float) $value, 2));
        $this->paidAmount = $this->tenderAmount;
    }

    public function updatedPaidAmount($value): void
    {
        $this->paidAmount = max(0.0, round((float) $value, 2));
        $this->tenderAmount = $this->paidAmount;
    }

    private function activeTenders(): array
    {
        if (count($this->tenders) > 0) {
            return $this->tenders;
        }
        return [['method' => $this->tenderMethod, 'amount' => (float) $this->tenderAmount]];
    }

    public function addTender(): void
    {
        if ($this->tenderMethod === 'credit') {
            $this->tenderAmount = 0;
            $this->tenders = [['method' => 'credit', 'amount' => 0]];
            return;
        }
        if ($this->tenderAmount <= 0) {
            return;
        }
        $this->tenders[] = [
            'method' => $this->tenderMethod,
            'amount' => round($this->tenderAmount, 2),
        ];
        $this->tenderMethod = 'cash';
        $this->tenderAmount = $this->getAmountDueProperty();
        $this->paidAmount = $this->tenderAmount;
    }

    public function removeTender(int $index): void
    {
        unset($this->tenders[$index]);
        $this->tenders = array_values($this->tenders);
        $this->tenderAmount = $this->getAmountDueProperty();
        $this->paidAmount = $this->tenderAmount;
    }

    public function setQuickCash(float $amount): void
    {
        $this->tenderMethod = 'cash';
        $this->tenderAmount = $amount;
        $this->paidAmount = $this->tenderAmount;
        $this->addTender();
    }

    public function holdCurrentCart(PosHoldService $holds): void
    {
        if ($this->cart === []) {
            $this->addError('hold', 'Cart is empty.');
            return;
        }

        $holds->hold([
            'cart' => $this->getBaseCart(),
            'bill_discount' => $this->getBaseBillDiscount(),
            'tenders' => $this->getBaseTenders(),
            'prescription_id' => $this->prescriptionId,
        ], Auth::id(), $this->holdLabel !== '' ? $this->holdLabel : null);

        $this->cart = [];
        $this->billDiscount = 0;
        $this->tenders = [];
        $this->tenderMethod = 'cash';
        $this->tenderAmount = 0;
        $this->paidAmount = 0;
        $this->prescriptionId = null;
        $this->holdLabel = '';
        $this->highTotalConfirmed = false;
        session()->flash('status', 'Cart placed on hold.');
        $this->dispatch('pos-tone', type: 'ok');
        $this->dispatch('pos-focus-barcode');
    }

    public function resumeHold(int $holdId, PosHoldService $holds): void
    {
        if ($this->cart !== []) {
            $this->addError('hold', 'Clear or hold current cart before resuming another cart.');
            $this->dispatch('pos-tone', type: 'error');
            return;
        }

        $entry = $holds->consume($holdId, app(CurrentPharmacy::class)->id());
        if (! $entry) {
            $this->addError('hold', 'Hold cart not found.');
            $this->dispatch('pos-tone', type: 'error');
            return;
        }

        $payload = $entry->payload ?? [];
        $this->cart = [];
        $rate = $this->getCurrencyRate();
        foreach (($payload['cart'] ?? []) as $line) {
            $key = (string) ($line['medicine_id'] ?? Str::uuid());
            $line['unit_price'] = round(((float)($line['unit_price'] ?? 0)) * $rate, 2);
            $line['line_discount'] = round(((float)($line['line_discount'] ?? 0)) * $rate, 2);
            $this->cart[$key] = $line;
        }
        $this->billDiscount = round(((float) ($payload['bill_discount'] ?? 0)) * $rate, 2);
        
        $this->tenders = [];
        foreach (($payload['tenders'] ?? []) as $tender) {
            $this->tenders[] = [
                'method' => $tender['method'],
                'amount' => round(((float) $tender['amount']) * $rate, 2),
            ];
        }

        $this->tenderMethod = 'cash';
        $this->tenderAmount = $this->getAmountDueProperty();
        $this->paidAmount = $this->tenderAmount;
        $this->prescriptionId = isset($payload['prescription_id']) ? (int) $payload['prescription_id'] : null;
        $this->highTotalConfirmed = false;
        session()->flash('status', 'Hold cart resumed.');
        $this->dispatch('pos-tone', type: 'ok');
        $this->dispatch('pos-focus-barcode');
    }

    public function getHeldCartsProperty()
    {
        return app(PosHoldService::class)->listRecent(20, app(CurrentPharmacy::class)->id());
    }

    public function getCartStockSnapshotProperty(): array
    {
        $snapshot = [];
        foreach ($this->cart as $lineKey => $line) {
            $snapshot[(string) $lineKey] = $this->availableStockForMedicine((int) ($line['medicine_id'] ?? 0));
        }

        return $snapshot;
    }

    public function getRequiresHighTotalConfirmationProperty(): bool
    {
        $threshold = max(0, (float) app(SettingService::class)->get('sale.high_total_threshold', 1000));
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $isCashier = (bool) $user?->hasRole('Cashier');
        $totalBaseCurrency = (float) ($this->quote['total_amount'] ?? 0) / $this->getCurrencyRate();

        return $isCashier && $totalBaseCurrency >= $threshold;
    }

    private function sanitizeCartLine(string $lineKey): void
    {
        if (! isset($this->cart[$lineKey])) {
            return;
        }

        $line = $this->cart[$lineKey];
        $medicineId = (int) ($line['medicine_id'] ?? 0);
        if ($medicineId <= 0 || ! Medicine::query()->where('is_active', true)->whereKey($medicineId)->exists()) {
            unset($this->cart[$lineKey]);
            return;
        }
        $line['quantity'] = max(1, (int) ($line['quantity'] ?? 1));
        $line['quantity'] = min($line['quantity'], 9999);
        $line['unit_price'] = max(0, round((float) ($line['unit_price'] ?? 0), 2));
        $line['line_discount'] = max(0, round((float) ($line['line_discount'] ?? 0), 2));
        $line['tax_exempt'] = (bool) ($line['tax_exempt'] ?? false);
        $gross = $line['quantity'] * $line['unit_price'];
        if ($line['line_discount'] > $gross) {
            $line['line_discount'] = round($gross, 2);
        }

        $this->cart[$lineKey] = $line;
    }

    private function availableStockForMedicine(int $medicineId): int
    {
        if ($medicineId <= 0) {
            return 0;
        }
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();

        return (int) Medicine::query()->whereKey($medicineId)->first()?->batches()
            ->where('pharmacy_id', $pharmacyId)
            ->where('quantity_remaining', '>', 0)
            ->whereDate('expiry_date', '>=', today()->toDateString())
            ->sum('quantity_remaining');
    }

    public function render()
    {
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();
        $this->warnings = [];
        foreach ($this->cart as $line) {
            $nearExpiry = Medicine::query()->find($line['medicine_id'])?->batches()
                ->where('pharmacy_id', $pharmacyId)
                ->where('quantity_remaining', '>', 0)
                ->whereDate('expiry_date', '>=', today()->toDateString())
                ->whereDate('expiry_date', '<=', now()->addDays(60)->toDateString())
                ->exists();
            if ($nearExpiry) {
                $this->warnings[] = "{$line['name']} has near-expiry stock in FEFO batches.";
            }
        }

        return view('livewire.pos-terminal');
    }
}
