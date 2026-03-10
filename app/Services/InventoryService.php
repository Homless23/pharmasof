<?php

namespace App\Services;

use App\Models\Batch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryService
{
    public function receiveBatch(array $data): Batch
    {
        return Batch::query()->create($data);
    }

    public function allocateFefo(int $medicineId, int $requiredQty, int $pharmacyId): Collection
    {
        $allocations = collect();
        $remaining = $requiredQty;

        $batches = Batch::query()
            ->where('pharmacy_id', $pharmacyId)
            ->where('medicine_id', $medicineId)
            ->where('quantity_remaining', '>', 0)
            ->whereDate('expiry_date', '>=', CarbonImmutable::today()->toDateString())
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, $batch->quantity_remaining);
            if ($take <= 0) {
                continue;
            }

            $allocations->push([
                'batch' => $batch,
                'quantity' => $take,
            ]);
            $remaining -= $take;
        }

        if ($remaining > 0) {
            throw new RuntimeException('Insufficient non-expired stock.');
        }

        return $allocations;
    }

    public function adjustStock(Batch $batch, int $deltaQty): Batch
    {
        if ($deltaQty < 0) {
            $affected = Batch::query()
                ->whereKey($batch->id)
                ->where('quantity_remaining', '>=', abs($deltaQty))
                ->update([
                    'quantity_remaining' => DB::raw(
                        "quantity_remaining + ($deltaQty)"
                    )
                ]);
            if ($affected === 0) {
                throw new RuntimeException(
                    'Negative stock is not allowed.'
                );
            }
        } else {
            Batch::query()
                ->whereKey($batch->id)
                ->update([
                    'quantity_remaining' => DB::raw(
                        "quantity_remaining + ($deltaQty)"
                    )
                ]);
        }
        $batch->refresh();
        return $batch;
    }
}
