<?php

namespace App\Services;

use App\Models\Refund;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Models\Prescription;
use App\Models\RefundItem;
use App\Support\CurrentPharmacy;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class SaleService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly DocumentNumberService $numbers,
        private readonly SettingService $settings,
        private readonly PrescriptionService $prescriptions,
    ) {
    }

    public function quote(array $lines, float $billDiscount = 0): array
    {
        $normalized = $this->normalizeLines($lines);
        $subtotal = 0.0;
        $lineDiscountTotal = 0.0;
        $taxableSubtotal = 0.0;

        foreach ($normalized as $line) {
            $qty = (int) $line['quantity'];
            $unit = (float) $line['unit_price'];
            $lineDiscount = (float) ($line['line_discount'] ?? 0);
            $lineGross = $qty * $unit;
            $subtotal += $lineGross;
            $lineDiscountTotal += $lineDiscount;
            if (! ((bool) ($line['tax_exempt'] ?? false))) {
                $taxableSubtotal += max(0, $lineGross - $lineDiscount);
            }
        }

        $billDiscount = max(0, $billDiscount);
        $discountTotal = min($subtotal, $lineDiscountTotal + $billDiscount);
        $taxRate = ((float) $this->settings->get('sale.tax_rate', 0)) / 100;
        $taxableDiscountShare = $subtotal > 0 ? round($billDiscount * ($taxableSubtotal / $subtotal), 4) : 0.0;
        $taxable = max(0, $taxableSubtotal - $taxableDiscountShare);
        $tax = round($taxable * $taxRate, 2);
        $total = round(max(0, $subtotal - $discountTotal) + $tax, 2);

        return [
            'subtotal' => round($subtotal, 2),
            'tax_amount' => $tax,
            'discount_amount' => round($discountTotal, 2),
            'total_amount' => $total,
        ];
    }

    public function complete(array $payload): Sale
    {
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idempotencyKey !== '') {
            return Cache::lock('pos:checkout:'.$idempotencyKey, 10)->block(3, function () use ($payload): Sale {
                return $this->completeTransactional($payload);
            });
        }

        return $this->completeTransactional($payload);
    }

    private function completeTransactional(array $payload): Sale
    {
        try {
            return DB::transaction(function () use ($payload): Sale {
                $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
                if ($idempotencyKey !== '') {
                    $existing = Sale::query()->where('idempotency_key', $idempotencyKey)->first();
                    if ($existing) {
                        return $existing->fresh('items');
                    }
                }

            $lines = $this->normalizeLines($payload['lines'] ?? []);
            if ($lines === []) {
                throw new RuntimeException('Cannot complete sale without lines.');
            }

            $quote = $this->quote($lines, (float) ($payload['bill_discount'] ?? 0));
            $soldBy = isset($payload['sold_by']) ? User::query()->find($payload['sold_by']) : null;
            if (! $soldBy) {
                throw new RuntimeException('A valid selling user is required.');
            }
            $salePharmacyId = (int) (app(CurrentPharmacy::class)->id() ?: $soldBy->pharmacy_id);
            if (! $soldBy->hasRole('Owner') && (int) $soldBy->pharmacy_id !== $salePharmacyId) {
                throw new RuntimeException('User cannot sell outside assigned pharmacy.');
            }

            $isManagerOrOwner = $soldBy->hasRole('Manager') || $soldBy->hasRole('Owner');
            $this->enforceCashierRestrictions($lines);

            $needsApproval = $this->requiresApproval($quote, $payload);
            $approvedBy = null;
            if ($needsApproval) {
                $approvedBy = isset($payload['approved_by']) ? User::query()->find($payload['approved_by']) : null;
                if (! $approvedBy || ! ($approvedBy->hasRole('Owner') || $approvedBy->hasRole('Manager'))) {
                    throw new RuntimeException('Approval by Manager/Owner is required for this sale.');
                }
                if (! $approvedBy->hasRole('Owner') && (int) $approvedBy->pharmacy_id !== $salePharmacyId) {
                    throw new RuntimeException('Approver must belong to current pharmacy.');
                }
                if (empty($payload['approval_reason'])) {
                    throw new RuntimeException('Approval reason is required.');
                }
                $approvalPassword = (string) ($payload['approval_password'] ?? '');
                $this->validateApproverCredentials($approvedBy, $approvalPassword, (int) $soldBy->id);
            }

            $soldAt = isset($payload['sold_at']) ? Carbon::parse((string) $payload['sold_at']) : now();
            $tenders = $payload['tenders'] ?? [];
            if (empty($tenders)) {
                $tenders = [
                    ['method' => $payload['payment_method'] ?? 'cash', 'amount' => round((float) ($payload['paid_amount'] ?? $quote['total_amount']), 2)]
                ];
            }
            
            $paidAmount = 0.0;
            $primaryMethod = $tenders[0]['method'] ?? 'cash';
            foreach ($tenders as $tender) {
                $paidAmount += (float) ($tender['amount'] ?? 0);
            }
            $paidAmount = round($paidAmount, 2);

            $this->validateTenders($tenders, (float) $quote['total_amount']);

            $prescriptionId = isset($payload['prescription_id']) ? (int) $payload['prescription_id'] : null;
            $dispenseItems = [];
            if ($prescriptionId) {
                $dispenseItems = $this->validatePrescriptionLines($prescriptionId, $lines, $salePharmacyId);
            }

            $sale = Sale::query()->create([
                'pharmacy_id' => $salePharmacyId,
                'sale_number' => $this->numbers->nextSaleNumber(),
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
                'sold_by' => $soldBy->id,
                'approved_by' => $approvedBy?->id,
                'approved_at' => $approvedBy ? now() : null,
                'approval_reason' => $payload['approval_reason'] ?? null,
                'patient_id' => $payload['patient_id'] ?? null,
                'prescription_id' => $prescriptionId,
                'subtotal' => $quote['subtotal'],
                'tax_amount' => $quote['tax_amount'],
                'discount_amount' => $quote['discount_amount'],
                'total_amount' => $quote['total_amount'],
                'status' => 'completed',
                'payment_method' => $primaryMethod,
                'paid_amount' => $paidAmount,
                'change_amount' => max(0, round($paidAmount - (float) $quote['total_amount'], 2)),
                'sold_at' => $soldAt,
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($tenders as $tender) {
                if ((float) ($tender['amount'] ?? 0) > 0) {
                    \Illuminate\Support\Facades\DB::table('sale_payments')->insert([
                        'sale_id' => $sale->id,
                        'payment_method' => $tender['method'],
                        'amount' => round((float) $tender['amount'], 2),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $taxableSubtotal = 0.0;
            $cartSubtotal = 0.0;
            foreach ($lines as $taxLine) {
                $lineGrossForTax = ((int) $taxLine['quantity']) * ((float) $taxLine['unit_price']);
                $cartSubtotal += $lineGrossForTax;
                if (! ((bool) ($taxLine['tax_exempt'] ?? false))) {
                    $taxableSubtotal += max(0, $lineGrossForTax - (float) ($taxLine['line_discount'] ?? 0));
                }
            }
            $billDiscountForTax = max(0, (float) ($payload['bill_discount'] ?? 0));
            $taxableDiscountShare = $cartSubtotal > 0 ? round($billDiscountForTax * ($taxableSubtotal / $cartSubtotal), 4) : 0.0;
            $taxableBasis = max(0.01, $taxableSubtotal - $taxableDiscountShare);

            foreach ($lines as $line) {

                $medicineId = (int) $line['medicine_id'];
                $requiredQty = (int) $line['quantity'];
                $unitPrice = (float) $line['unit_price'];
                $lineDiscount = (float) ($line['line_discount'] ?? 0);
                $taxExempt = (bool) ($line['tax_exempt'] ?? false);
                $lineGross = $requiredQty * $unitPrice;
                if ($lineDiscount > $lineGross) {
                    throw new RuntimeException('Line discount cannot exceed gross line amount.');
                }
                $lineTaxableBase = $taxExempt ? 0.0 : max(0.0, $lineGross - $lineDiscount);
                $lineTaxableBillShare = (! $taxExempt && $taxableSubtotal > 0)
                    ? round($taxableDiscountShare * ($lineTaxableBase / $taxableSubtotal), 4)
                    : 0.0;

                $allocations = $this->inventory->allocateFefo($medicineId, $requiredQty, $salePharmacyId);
                $remainingDiscount = $lineDiscount;
                $remainingQty = $requiredQty;

                foreach ($allocations as $allocation) {
                    $batch = $allocation['batch'];
                    $qty = (int) $allocation['quantity'];
                    if (! $isManagerOrOwner && abs($unitPrice - (float) $batch->selling_price) > 0.001) {
                        throw new RuntimeException('Only Manager/Owner can override POS unit price.');
                    }
                    $this->inventory->adjustStock($batch, -$qty);

                    // Distribute line discount proportionally across split batches.
                    $discountShare = $remainingQty > 0
                        ? round(($lineDiscount * $qty) / $requiredQty, 2)
                        : 0;
                    if ($qty === $remainingQty) {
                        $discountShare = $remainingDiscount;
                    }
                    $remainingDiscount = round($remainingDiscount - $discountShare, 2);
                    $remainingQty -= $qty;

                    $lineTotal = round(($qty * $unitPrice) - $discountShare, 2);
                    $batchTaxableAfterBill = $lineTotal;
                    if (! $taxExempt && $lineTaxableBase > 0) {
                        $batchBillShare = round($lineTaxableBillShare * ($lineTotal / $lineTaxableBase), 4);
                        $batchTaxableAfterBill = max(0.0, $lineTotal - $batchBillShare);
                    }
                    $lineTax = $taxExempt
                        ? 0
                        : round(($batchTaxableAfterBill / $taxableBasis) * (float) $quote['tax_amount'], 2);

                    $existing = SaleItem::query()
                        ->where('sale_id', $sale->id)
                        ->where('batch_id', $batch->id)
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        $existing->quantity += $qty;
                        $existing->line_discount = round((float) $existing->line_discount + $discountShare, 2);
                        $existing->line_tax = round((float) $existing->line_tax + $lineTax, 2);
                        $existing->line_total = round((float) $existing->line_total + $lineTotal, 2);
                        $existing->save();
                    } else {
                        SaleItem::query()->create([
                            'sale_id' => $sale->id,
                            'medicine_id' => $medicineId,
                            'batch_id' => $batch->id,
                            'quantity' => $qty,
                            'unit_price' => $unitPrice,
                            'line_discount' => $discountShare,
                            'tax_exempt' => $taxExempt,
                            'line_tax' => $lineTax,
                            'line_total' => $lineTotal,
                        ]);
                    }
                }
            }

            if ($prescriptionId && $dispenseItems !== []) {
                $this->prescriptions->dispense($prescriptionId, $dispenseItems, $sale->id, $salePharmacyId);
            }

            return $sale->fresh(['items']);
            }, 5);
        } catch (QueryException $e) {
            $idempotencyKey = (string) ($payload['idempotency_key'] ?? '');
            if ($idempotencyKey !== '' && $this->isDuplicateKey($e)) {
                return Sale::query()->where('idempotency_key', $idempotencyKey)->with('items')->firstOrFail();
            }
            throw $e;
        }
    }

    public function refund(int $saleId, array $items, ?int $processedBy = null, ?string $reason = null): Refund
    {
        return DB::transaction(function () use ($saleId, $items, $processedBy, $reason): Refund {
            $processor = $processedBy ? User::query()->find($processedBy) : null;
            if (! $processor) {
                throw new RuntimeException('A valid refund processor is required.');
            }
            if (! ($processor->hasRole('Owner') || $processor->hasRole('Manager'))) {
                throw new RuntimeException('Refund requires Manager/Owner role.');
            }

            $sale = Sale::query()->whereKey($saleId)->lockForUpdate()->with('items')->firstOrFail();
            if (! $processor->hasRole('Owner') && (int) $processor->pharmacy_id !== (int) $sale->pharmacy_id) {
                throw new RuntimeException('Refund processor must belong to sale pharmacy.');
            }
            if ($sale->status !== 'completed' && $sale->status !== 'refunded') {
                throw new RuntimeException('Cannot refund a sale that is not completed.');
            }
            $total = 0.0;

            $refund = Refund::query()->create([
                'pharmacy_id' => $sale->pharmacy_id,
                'sale_id' => $sale->id,
                'processed_by' => $processor->id,
                'total_amount' => 0,
                'reason' => $reason,
            ]);

            foreach ($items as $itemInput) {
                /** @var SaleItem|null $saleItem */
                $saleItem = SaleItem::query()
                    ->where('sale_id', $sale->id)
                    ->whereKey((int) ($itemInput['sale_item_id'] ?? 0))
                    ->lockForUpdate()
                    ->first();
                if (! $saleItem) {
                    throw new RuntimeException('Refund item does not belong to the sale.');
                }

                $alreadyRefunded = (int) RefundItem::query()
                    ->where('sale_item_id', $saleItem->id)
                    ->lockForUpdate()
                    ->sum('quantity');
                $maxRefundable = (int) $saleItem->quantity - $alreadyRefunded;
                $qty = min((int) ($itemInput['quantity'] ?? 0), $maxRefundable);
                if ($qty <= 0) {
                    throw new RuntimeException('Sale item has already been fully refunded.');
                }

                $batch = $saleItem->batch()->lockForUpdate()->firstOrFail();
                if ($batch->expiry_date->isPast()) {
                    throw new RuntimeException('Cannot return expired batch into stock.');
                }

                $this->inventory->adjustStock($batch, $qty);
                $originalLineTotal = (float) $saleItem->line_total;
                $originalQty = max(1, (int) $saleItem->quantity);
                $amount = round(
                    ($originalLineTotal / $originalQty) * $qty, 2
                );
                $total += $amount;

                $refund->items()->create([
                    'sale_item_id' => $saleItem->id,
                    'batch_id' => $batch->id,
                    'quantity' => $qty,
                    'amount' => $amount,
                ]);
            }

            $refund->update(['total_amount' => round($total, 2)]);

            $saleItems = SaleItem::query()->where('sale_id', $sale->id)->get();
            $isFullyRefunded = $saleItems->every(function (SaleItem $item): bool {
                $refundedQty = (int) RefundItem::query()->where('sale_item_id', $item->id)->sum('quantity');
                return $refundedQty >= (int) $item->quantity;
            });
            if ($isFullyRefunded) {
                $sale->update(['status' => 'refunded']);
            }

            return $refund->fresh('items');
        }, 5);
    }

    public function voidSale(string $saleNumber, int $actorId, string $reason): Sale
    {
        return DB::transaction(function () use ($saleNumber, $actorId, $reason): Sale {
            $actor = User::query()->find($actorId);
            if (! $actor || ! ($actor->hasRole('Owner') || $actor->hasRole('Manager'))) {
                throw new RuntimeException('Only Manager/Owner can void a sale.');
            }
            if (trim($reason) === '') {
                throw new RuntimeException('Void reason is required.');
            }

            $sale = Sale::query()
                ->where('sale_number', $saleNumber)
                ->lockForUpdate()
                ->with('items.batch')
                ->first();
            if (! $sale) {
                throw new RuntimeException('Sale not found.');
            }
            if (! $actor->hasRole('Owner') && (int) $actor->pharmacy_id !== (int) $sale->pharmacy_id) {
                throw new RuntimeException('Cannot void sale outside assigned pharmacy.');
            }
            if ($sale->status !== 'completed') {
                throw new RuntimeException('Only completed sale can be voided.');
            }

            foreach ($sale->items as $item) {
                $batch = $item->batch()->lockForUpdate()->firstOrFail();
                $this->inventory->adjustStock($batch, (int) $item->quantity);
            }

            $sale->update([
                'status' => 'voided',
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'approval_reason' => 'VOID: '.trim($reason),
            ]);

            return $sale->fresh('items');
        }, 5);
    }

    public function approvalRequired(array $payload): bool
    {
        $lines = $this->normalizeLines($payload['lines'] ?? []);
        if ($lines === []) {
            return false;
        }

        $quote = $this->quote($lines, (float) ($payload['bill_discount'] ?? 0));
        return $this->requiresApproval($quote, $payload);
    }

    private function requiresApproval(array $quote, array $payload): bool
    {
        $subtotal = max(0.01, (float) $quote['subtotal']);
        $discountPct = ((float) $quote['discount_amount'] / $subtotal) * 100;
        $maxBillDiscountPct = (float) $this->settings->get('sale.max_bill_discount_pct', 20);
        $backdated = isset($payload['sold_at']) && Carbon::parse((string) $payload['sold_at'])->toDateString() !== today()->toDateString();

        return $discountPct > $maxBillDiscountPct || $backdated;
    }

    /**
     * @return array<int, array{medicine_id:int,quantity:int,unit_price:float,line_discount:float}>
     */
    private function normalizeLines(array $lines): array
    {
        $normalized = [];
        foreach ($lines as $line) {
            $medicineId = (int) ($line['medicine_id'] ?? 0);
            $quantity = (int) ($line['quantity'] ?? 0);
            $unitPrice = round((float) ($line['unit_price'] ?? 0), 2);
            $lineDiscount = round(max(0, (float) ($line['line_discount'] ?? 0)), 2);
            $taxExempt = (bool) ($line['tax_exempt'] ?? false);

            if ($medicineId <= 0 || $quantity <= 0 || $unitPrice < 0) {
                throw new RuntimeException('Invalid POS line payload.');
            }

            $key = $medicineId.'|'.$unitPrice;
            if (! isset($normalized[$key])) {
                $normalized[$key] = [
                    'medicine_id' => $medicineId,
                    'quantity' => 0,
                    'unit_price' => $unitPrice,
                    'line_discount' => 0.0,
                    'tax_exempt' => $taxExempt,
                ];
            }

            $normalized[$key]['quantity'] += $quantity;
            $normalized[$key]['line_discount'] = round($normalized[$key]['line_discount'] + $lineDiscount, 2);
            $normalized[$key]['tax_exempt'] = $taxExempt;
        }

        return array_values($normalized);
    }

    private function enforceCashierRestrictions(array $lines): void
    {
        $maxLineDiscountPct = (float) $this->settings->get('sale.max_line_discount_pct', 25);
        $maxLineQuantity = max(1, (int) $this->settings->get('sale.max_line_quantity', 999));

        foreach ($lines as $line) {
            $qty = (int) $line['quantity'];
            if ($qty > $maxLineQuantity) {
                throw new RuntimeException("Line quantity exceeds limit of {$maxLineQuantity}.");
            }

            $gross = max(0.01, ((int) $line['quantity']) * ((float) $line['unit_price']));
            $lineDiscountPct = (((float) $line['line_discount']) / $gross) * 100;
            if ($lineDiscountPct > $maxLineDiscountPct) {
                throw new RuntimeException('Line discount exceeds configured maximum.');
            }
        }
    }

    private function validateTenders(array $tenders, float $total): void
    {
        $paid = 0.0;
        $hasCredit = false;
        foreach ($tenders as $tender) {
            if (! in_array($tender['method'], ['cash', 'card', 'mobile', 'credit', 'esewa', 'bank_transfer', 'other'], true)) {
                throw new RuntimeException('Unsupported payment method.');
            }
            if ((float) $tender['amount'] < 0) {
                throw new RuntimeException('Paid amount cannot be negative.');
            }
            if ($tender['method'] === 'credit') {
                $hasCredit = true;
            }
            $paid += (float) $tender['amount'];
        }
        if (!$hasCredit && $paid + 0.0001 < $total) {
            throw new RuntimeException('Paid amount is insufficient.');
        }
    }

    private function validatePrescriptionLines(int $prescriptionId, array $lines, int $pharmacyId): array
    {
        $prescription = Prescription::query()
            ->where('pharmacy_id', $pharmacyId)
            ->with('items')
            ->find($prescriptionId);
        if (! $prescription) {
            throw new RuntimeException('Prescription not found.');
        }
        if (! in_array($prescription->status, ['pending', 'partially_dispensed'], true)) {
            throw new RuntimeException('Prescription is not available for dispensing.');
        }

        $dispense = [];
        foreach ($lines as $line) {
            $rxItem = $prescription->items->firstWhere('medicine_id', (int) $line['medicine_id']);
            if (! $rxItem) {
                throw new RuntimeException('Sale line contains medicine not present in prescription.');
            }

            $remaining = (int) $rxItem->prescribed_quantity - (int) $rxItem->dispensed_quantity;
            if ((int) $line['quantity'] > $remaining) {
                throw new RuntimeException('Sale quantity exceeds remaining prescription balance.');
            }

            $dispense[] = [
                'prescription_item_id' => $rxItem->id,
                'quantity' => (int) $line['quantity'],
            ];
        }

        return $dispense;
    }

    private function isDuplicateKey(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());
        return str_contains($message, 'duplicate') || str_contains($message, 'unique');
    }

    private function validateApproverCredentials(User $approvedBy, string $approvalPassword, int $soldById): void
    {
        $attemptKey = sprintf('sale:approval:%d:%d', $approvedBy->id, $soldById);
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            $seconds = RateLimiter::availableIn($attemptKey);
            throw new RuntimeException("Approver credential retry limit reached. Try again in {$seconds}s.");
        }

        if ($approvalPassword === '' || ! Hash::check($approvalPassword, $approvedBy->password)) {
            RateLimiter::hit($attemptKey, 60);
            throw new RuntimeException('Approver credentials are invalid.');
        }

        RateLimiter::clear($attemptKey);
    }
}
