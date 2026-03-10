<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Medicine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class BatchSeeder extends Seeder
{
    public function run(): void
    {
        $medicines = Medicine::query()->get();

        foreach ($medicines as $medicine) {
            $baseSelling = 100.0;

            // Batch 1: long expiry, healthy stock
            $this->createBatch($medicine, 'A-' . $medicine->id, now()->addYears(2), 100, $baseSelling);

            // Batch 2: 3 months to expiry, moderate stock
            $this->createBatch($medicine, 'B-' . $medicine->id, now()->addMonths(3), 15, $baseSelling);

            // Batch 3: 1 month to expiry, low stock
            $this->createBatch($medicine, 'C-' . $medicine->id, now()->addMonth(), 5, $baseSelling);
        }
    }

    private function createBatch(Medicine $medicine, string $suffix, Carbon $expiry, int $quantity, float $sellingPrice): void
    {
        $purchasePrice = round($sellingPrice * 0.7, 2);

        Batch::query()->firstOrCreate(
            [
                'medicine_id' => $medicine->id,
                'batch_number' => $suffix,
            ],
            [
                'pharmacy_id' => $medicine->pharmacy_id,
                'quantity_received' => $quantity,
                'quantity_remaining' => $quantity,
                'purchase_price' => $purchasePrice,
                'selling_price' => $sellingPrice,
                'manufactured_at' => now()->subMonths(6),
                'received_at' => now()->subMonths(1),
                'expiry_date' => $expiry,
                'supplier_name' => 'Nepali Supplier',
            ]
        );
    }
}

