<?php

namespace App\Services;

use App\Models\Prescription;
use App\Models\PrescriptionItem;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PrescriptionService
{
    public function __construct(
        private readonly DocumentNumberService $numbers,
    ) {
    }

    public function createWithItems(array $payload): Prescription
    {
        return DB::transaction(function () use ($payload): Prescription {
            $items = $payload['items'] ?? [];
            if ($items === []) {
                throw new RuntimeException('Prescription items are required.');
            }

            $prescription = Prescription::query()->create([
                'prescription_number' => $this->numbers->nextPrescriptionNumber(),
                'patient_id' => $payload['patient_id'],
                'prescribed_by' => $payload['prescribed_by'] ?? null,
                'prescribed_on' => $payload['prescribed_on'] ?? now()->toDateString(),
                'valid_until' => $payload['valid_until'] ?? null,
                'status' => 'pending',
                'diagnosis_notes' => $payload['diagnosis_notes'] ?? null,
                'instructions' => $payload['instructions'] ?? null,
            ]);

            foreach ($items as $item) {
                PrescriptionItem::query()->create([
                    'prescription_id' => $prescription->id,
                    'medicine_id' => $item['medicine_id'],
                    'prescribed_quantity' => $item['prescribed_quantity'],
                    'dispensed_quantity' => 0,
                    'dosage_instructions' => $item['dosage_instructions'] ?? null,
                ]);
            }

            return $prescription->fresh('items');
        });
    }

    public function dispense(int $prescriptionId, array $dispenseItems, ?int $saleId = null, ?int $pharmacyId = null): Prescription
    {
        return DB::transaction(function () use ($prescriptionId, $dispenseItems, $saleId, $pharmacyId): Prescription {
            $query = Prescription::query()->with('items');
            if ($pharmacyId !== null) {
                $query->where('pharmacy_id', $pharmacyId);
            }
            $prescription = $query->findOrFail($prescriptionId);

            foreach ($dispenseItems as $dispenseItem) {
                /** @var PrescriptionItem $item */
                $item = $prescription->items->firstWhere('id', (int) $dispenseItem['prescription_item_id']);
                if (! $item) {
                    throw new RuntimeException('Dispense item is invalid.');
                }

                $qty = (int) $dispenseItem['quantity'];
                $remaining = $item->prescribed_quantity - $item->dispensed_quantity;
                if ($qty <= 0 || $qty > $remaining) {
                    throw new RuntimeException('Dispense quantity exceeds prescription balance.');
                }

                $item->dispensed_quantity += $qty;
                $item->save();
            }

            $allFull = $prescription->items()->whereRaw('dispensed_quantity >= prescribed_quantity')->count() === $prescription->items()->count();

            $prescription->status = $allFull ? 'dispensed' : 'partially_dispensed';
            if ($saleId) {
                $prescription->dispensed_sale_id = $saleId;
            }
            $prescription->save();

            return $prescription->fresh('items');
        });
    }
}
