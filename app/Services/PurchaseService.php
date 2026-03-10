<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Models\User;
use App\Support\CurrentPharmacy;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseService
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
        private readonly InventoryService $inventory,
        private readonly CurrentPharmacy $currentPharmacy,
    ) {
    }

    public function createOrder(array $payload, int $actorId): PurchaseOrder
    {
        return DB::transaction(function () use ($payload, $actorId): PurchaseOrder {
            $actor = User::query()->find($actorId);
            if (! $actor || ! ($actor->hasRole('Owner') || $actor->hasRole('Manager'))) {
                throw new RuntimeException('Only Owner/Manager can create purchase orders.');
            }

            $pharmacyId = (int) ($this->currentPharmacy->id() ?: $actor->pharmacy_id);
            $supplier = Supplier::query()->where('id', (int) $payload['supplier_id'])->first();
            if (! $supplier || (int) $supplier->pharmacy_id !== $pharmacyId) {
                throw new RuntimeException('Supplier not found in current pharmacy.');
            }

            $items = $payload['items'] ?? [];
            if (! is_array($items) || $items === []) {
                throw new RuntimeException('At least one purchase item is required.');
            }

            $order = PurchaseOrder::query()->create([
                'pharmacy_id' => $pharmacyId,
                'po_number' => $this->numbers->nextPurchaseOrderNumber(),
                'supplier_id' => $supplier->id,
                'ordered_by' => $actor->id,
                'status' => 'draft',
                'ordered_at' => $payload['ordered_at'] ?? now()->toDateString(),
                'expected_at' => $payload['expected_at'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'subtotal' => 0,
                'total' => 0,
            ]);

            $subtotal = 0.0;
            foreach ($items as $line) {
                $medicineId = (int) ($line['medicine_id'] ?? 0);
                $qty = (int) ($line['ordered_qty'] ?? 0);
                $cost = round((float) ($line['unit_cost'] ?? 0), 2);
                $sell = isset($line['suggested_selling_price']) ? round((float) $line['suggested_selling_price'], 2) : null;

                if ($medicineId <= 0 || $qty <= 0 || $cost < 0) {
                    throw new RuntimeException('Invalid purchase order line.');
                }

                $medicine = Medicine::query()->find($medicineId);
                if (! $medicine || (int) $medicine->pharmacy_id !== $pharmacyId) {
                    throw new RuntimeException('Medicine not found in current pharmacy.');
                }

                $lineTotal = round($qty * $cost, 2);
                $subtotal += $lineTotal;

                PurchaseOrderItem::query()->create([
                    'purchase_order_id' => $order->id,
                    'medicine_id' => $medicineId,
                    'ordered_qty' => $qty,
                    'received_qty' => 0,
                    'unit_cost' => $cost,
                    'suggested_selling_price' => $sell,
                    'line_total' => $lineTotal,
                ]);
            }

            $order->update([
                'subtotal' => round($subtotal, 2),
                'total' => round($subtotal, 2),
            ]);

            return $order->fresh('items.medicine', 'supplier');
        }, 5);
    }

    public function approveOrder(PurchaseOrder $order, int $actorId): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $actorId): PurchaseOrder {
            $actor = User::query()->find($actorId);
            if (! $actor || ! ($actor->hasRole('Owner') || $actor->hasRole('Manager'))) {
                throw new RuntimeException('Only Owner/Manager can approve purchase orders.');
            }
            if (! $actor->hasRole('Owner') && (int) $actor->pharmacy_id !== (int) $order->pharmacy_id) {
                throw new RuntimeException('Cannot approve order outside assigned pharmacy.');
            }
            if ($order->status !== 'draft') {
                throw new RuntimeException('Only draft orders can be approved.');
            }

            $order->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            return $order->fresh('items.medicine', 'supplier');
        }, 5);
    }

    public function receiveOrder(PurchaseOrder $order, array $lines, int $actorId): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $lines, $actorId): PurchaseOrder {
            $actor = User::query()->find($actorId);
            if (! $actor || ! ($actor->hasRole('Owner') || $actor->hasRole('Manager') || $actor->hasRole('Pharmacist'))) {
                throw new RuntimeException('Only Owner/Manager/Pharmacist can receive order.');
            }
            if (! $actor->hasRole('Owner') && (int) $actor->pharmacy_id !== (int) $order->pharmacy_id) {
                throw new RuntimeException('Cannot receive order outside assigned pharmacy.');
            }
            if (! in_array($order->status, ['approved', 'partially_received'], true)) {
                throw new RuntimeException('Only approved/partially_received orders can be received.');
            }

            foreach ($lines as $line) {
                $itemId = (int) ($line['purchase_order_item_id'] ?? 0);
                $receivedQty = (int) ($line['received_qty'] ?? 0);
                if ($itemId <= 0 || $receivedQty <= 0) {
                    continue;
                }

                $item = $order->items()->where('id', $itemId)->lockForUpdate()->first();
                if (! $item) {
                    throw new RuntimeException('Purchase order item not found.');
                }

                $remaining = (int) $item->ordered_qty - (int) $item->received_qty;
                if ($receivedQty > $remaining) {
                    throw new RuntimeException('Received quantity exceeds remaining quantity.');
                }

                $batchNumber = trim((string) ($line['batch_number'] ?? ''));
                if ($batchNumber === '') {
                    throw new RuntimeException('Batch number is required for received line.');
                }
                $expiryDate = (string) ($line['expiry_date'] ?? '');
                if ($expiryDate === '') {
                    throw new RuntimeException('Expiry date is required for received line.');
                }

                $sellingPrice = isset($line['selling_price']) && $line['selling_price'] !== ''
                    ? round((float) $line['selling_price'], 2)
                    : (float) ($item->suggested_selling_price ?? 0);

                $this->inventory->receiveBatch([
                    'pharmacy_id' => $order->pharmacy_id,
                    'medicine_id' => $item->medicine_id,
                    'batch_number' => $batchNumber,
                    'quantity_received' => $receivedQty,
                    'quantity_remaining' => $receivedQty,
                    'purchase_price' => (float) $item->unit_cost,
                    'selling_price' => max(0, $sellingPrice),
                    'expiry_date' => $expiryDate,
                    'received_at' => now()->toDateString(),
                    'supplier_name' => $order->supplier?->name,
                ]);

                $item->received_qty = (int) $item->received_qty + $receivedQty;
                $item->save();
            }

            $refreshed = $order->fresh('items', 'supplier');
            $allReceived = $refreshed->items->every(fn (PurchaseOrderItem $item): bool => (int) $item->received_qty >= (int) $item->ordered_qty);
            $someReceived = $refreshed->items->contains(fn (PurchaseOrderItem $item): bool => (int) $item->received_qty > 0);

            $refreshed->update([
                'status' => $allReceived ? 'received' : ($someReceived ? 'partially_received' : $refreshed->status),
                'received_at' => $someReceived ? now() : $refreshed->received_at,
            ]);

            return $refreshed->fresh('items.medicine', 'supplier');
        }, 5);
    }

    public function recordPayment(PurchaseOrder $order, array $payload, int $actorId): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $payload, $actorId): PurchaseOrder {
            $actor = User::query()->find($actorId);
            if (! $actor || ! ($actor->hasRole('Owner') || $actor->hasRole('Manager'))) {
                throw new RuntimeException('Only Owner/Manager can record purchase payments.');
            }

            $lockedOrder = PurchaseOrder::query()->whereKey($order->id)->lockForUpdate()->first();
            if (! $lockedOrder) {
                throw new RuntimeException('Purchase order not found.');
            }

            if (! $actor->hasRole('Owner') && (int) $actor->pharmacy_id !== (int) $lockedOrder->pharmacy_id) {
                throw new RuntimeException('Cannot record payment outside assigned pharmacy.');
            }
            if ($lockedOrder->status === 'cancelled') {
                throw new RuntimeException('Cannot record payment for cancelled purchase order.');
            }

            $amount = round((float) ($payload['amount'] ?? 0), 2);
            if ($amount <= 0) {
                throw new RuntimeException('Payment amount must be greater than zero.');
            }

            $total = round((float) $lockedOrder->total, 2);
            $paidTotal = round((float) $lockedOrder->paid_total, 2);
            $outstanding = round(max(0, $total - $paidTotal), 2);
            if ($amount > $outstanding) {
                throw new RuntimeException('Payment amount cannot exceed outstanding payable.');
            }

            PurchasePayment::query()->create([
                'pharmacy_id' => $lockedOrder->pharmacy_id,
                'purchase_order_id' => $lockedOrder->id,
                'supplier_id' => $lockedOrder->supplier_id,
                'paid_by' => $actor->id,
                'amount' => $amount,
                'payment_method' => (string) ($payload['payment_method'] ?? 'cash'),
                'paid_at' => (string) ($payload['paid_at'] ?? now()->toDateString()),
                'reference_no' => isset($payload['reference_no']) ? (string) $payload['reference_no'] : null,
                'notes' => isset($payload['notes']) ? (string) $payload['notes'] : null,
            ]);

            $newPaidTotal = round($paidTotal + $amount, 2);
            $paymentStatus = $newPaidTotal <= 0
                ? 'unpaid'
                : (($newPaidTotal + 0.00001) >= $total ? 'paid' : 'partial');

            $lockedOrder->update([
                'paid_total' => $newPaidTotal,
                'payment_status' => $paymentStatus,
            ]);

            return $lockedOrder->fresh('items.medicine', 'supplier', 'payments.paidBy');
        }, 5);
    }
}
