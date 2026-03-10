<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\SaleItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReorderService
{
    /**
     * Calculate intelligent reorder suggestions based on stock velocity.
     *
     * For each active medicine with a reorder_level, we compute:
     *  - Total non-expired stock on hand
     *  - Sales velocity (units/day) from the last $lookbackDays days
     *  - Estimated days until stockout
     *  - Suggested reorder quantity to cover $coverageDays
     *
     * @return Collection<int, object{
     *     medicine: Medicine,
     *     totalStock: int,
     *     velocityPerDay: float,
     *     daysUntilStockout: float,
     *     suggestedQty: int,
     *     urgency: string
     * }>
     */
    public function getSmartReorderSuggestions(
        int $pharmacyId,
        int $lookbackDays = 30,
        int $coverageDays = 30,
    ): Collection {
        $today = CarbonImmutable::today();
        $lookbackStart = $today->subDays($lookbackDays);

        // 1. Get all active medicines with reorder levels for this pharmacy
        $medicines = Medicine::query()
            ->where('pharmacy_id', $pharmacyId)
            ->where('is_active', true)
            ->where('reorder_level', '>', 0)
            ->with(['batches' => function ($q) use ($today): void {
                $q->where('quantity_remaining', '>', 0)
                    ->whereDate('expiry_date', '>=', $today->toDateString());
            }])
            ->get();

        if ($medicines->isEmpty()) {
            return collect();
        }

        // 2. Batch-fetch sales velocity for all medicine IDs at once (1 query)
        $velocities = SaleItem::query()
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.pharmacy_id', $pharmacyId)
            ->where('sales.status', '!=', 'voided')
            ->whereDate('sales.sold_at', '>=', $lookbackStart->toDateString())
            ->whereDate('sales.sold_at', '<=', $today->toDateString())
            ->whereIn('sale_items.medicine_id', $medicines->pluck('id'))
            ->groupBy('sale_items.medicine_id')
            ->select('sale_items.medicine_id', DB::raw('SUM(sale_items.quantity) as total_sold'))
            ->pluck('total_sold', 'medicine_id');

        // 3. Build suggestions
        $suggestions = collect();

        foreach ($medicines as $medicine) {
            $totalStock = (int) $medicine->batches->sum('quantity_remaining');
            $unitsSold = (int) ($velocities[$medicine->id] ?? 0);
            $velocityPerDay = $lookbackDays > 0 ? round($unitsSold / $lookbackDays, 2) : 0;

            // Skip medicines with zero velocity (no recent sales = no prediction possible)
            if ($velocityPerDay <= 0) {
                continue;
            }

            $daysUntilStockout = $totalStock > 0
                ? round($totalStock / $velocityPerDay, 1)
                : 0;

            $suggestedQty = (int) max(0, ceil(($velocityPerDay * $coverageDays) - $totalStock));

            // Skip if no reorder needed
            if ($suggestedQty <= 0) {
                continue;
            }

            $urgency = match (true) {
                $daysUntilStockout <= 7 => 'critical',
                $daysUntilStockout <= 14 => 'warning',
                default => 'ok',
            };

            $suggestions->push((object) [
                'medicine' => $medicine,
                'totalStock' => $totalStock,
                'velocityPerDay' => $velocityPerDay,
                'daysUntilStockout' => $daysUntilStockout,
                'suggestedQty' => $suggestedQty,
                'urgency' => $urgency,
            ]);
        }

        return $suggestions->sortBy('daysUntilStockout')->values();
    }
}
