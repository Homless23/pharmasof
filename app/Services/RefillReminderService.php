<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RefillReminderService
{
    /**
     * Identify patients who may be running low on chronic medications.
     *
     * For each (patient, medicine) pair with a completed sale, we estimate
     * when the dispensed supply runs out using (last_sale_date + quantity days).
     * Patients whose estimated refill date falls within the next $windowDays
     * are returned.
     *
     * @return Collection<int, object{
     *     patient_id: int,
     *     patient_name: string,
     *     medicine_id: int,
     *     medicine_name: string,
     *     lastDispensedDate: string,
     *     quantityDispensed: int,
     *     estimatedRefillDate: string,
     *     daysUntilRefill: int
     * }>
     */
    public function getPatientsNeedingRefills(
        int $pharmacyId,
        int $windowDays = 7,
    ): Collection {
        $today = CarbonImmutable::today();
        $windowEnd = $today->addDays($windowDays);

        // Find the most recent sale for each (patient, medicine) pair,
        // but only for sales that actually have a patient attached.
        $latestSales = SaleItem::query()
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('patients', 'sales.patient_id', '=', 'patients.id')
            ->join('medicines', 'sale_items.medicine_id', '=', 'medicines.id')
            ->where('sales.pharmacy_id', $pharmacyId)
            ->where('sales.status', '!=', 'voided')
            ->whereNotNull('sales.patient_id')
            ->groupBy([
                'sales.patient_id',
                'sale_items.medicine_id',
                'patients.first_name',
                'patients.last_name',
                'medicines.name',
            ])
            ->select([
                'sales.patient_id',
                DB::raw("CONCAT(patients.first_name, ' ', patients.last_name) as patient_name"),
                'sale_items.medicine_id',
                'medicines.name as medicine_name',
                DB::raw('MAX(sales.sold_at) as last_sold_at'),
                // Get the quantity from the most recent sale
                // (aggregate approximation: use the latest quantity dispensed)
                DB::raw('SUM(CASE WHEN sales.sold_at = (
                    SELECT MAX(s2.sold_at) FROM sales s2
                    JOIN sale_items si2 ON si2.sale_id = s2.id
                    WHERE s2.patient_id = sales.patient_id
                    AND si2.medicine_id = sale_items.medicine_id
                    AND s2.pharmacy_id = ' . $pharmacyId . '
                    AND s2.status != \'voided\'
                ) THEN sale_items.quantity ELSE 0 END) as qty_dispensed'),
            ])
            ->get();

        $reminders = collect();

        foreach ($latestSales as $row) {
            $lastDate = CarbonImmutable::parse($row->last_sold_at);
            $qtyDispensed = max(1, (int) $row->qty_dispensed);

            // Heuristic: 1 unit = 1 day supply (common for daily-dose medications)
            $estimatedRefillDate = $lastDate->addDays($qtyDispensed);
            $daysUntilRefill = (int) $today->diffInDays($estimatedRefillDate, false);

            // Include if refill date is within the window (including overdue)
            if ($daysUntilRefill <= $windowDays && $estimatedRefillDate >= $today->subDays(7)) {
                $reminders->push((object) [
                    'patient_id' => $row->patient_id,
                    'patient_name' => $row->patient_name,
                    'medicine_id' => $row->medicine_id,
                    'medicine_name' => $row->medicine_name,
                    'lastDispensedDate' => $lastDate->toDateString(),
                    'quantityDispensed' => $qtyDispensed,
                    'estimatedRefillDate' => $estimatedRefillDate->toDateString(),
                    'daysUntilRefill' => $daysUntilRefill,
                ]);
            }
        }

        return $reminders->sortBy('daysUntilRefill')->values();
    }
}
