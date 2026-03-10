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
        $medicines = Medicine::query()->orderBy('id')->get();

        foreach ($medicines as $index => $medicine) {
            $sellingPrice = $this->priceForIndex($index);

            $this->createBatch($medicine, 'A-' . $medicine->id, now()->addYears(2), 100, $sellingPrice);
            $this->createBatch($medicine, 'B-' . $medicine->id, now()->addMonths(3), 15, $sellingPrice);
            $this->createBatch($medicine, 'C-' . $medicine->id, now()->addMonth(), 5, $sellingPrice);
        }
    }

    private function priceForIndex(int $index): float
    {
        $price = 50 + ($index * 20);
        if ($price > 500) {
            $price = 500;
        }

        return (float) $price;
    }

    private function createBatch(Medicine $medicine, string $batchNumber, Carbon $expiry, int $quantity, float $sellingPrice): void
    {
        $purchasePrice = round($sellingPrice * 0.7, 2);

        Batch::query()->firstOrCreate(
            [
                'medicine_id' => $medicine->id,
                'batch_number' => $batchNumber,
            ],
            [
                'pharmacy_id' => $medicine->pharmacy_id ?: 1,
                'quantity_received' => $quantity,
                'quantity_remaining' => $quantity,
                'purchase_price' => $purchasePrice,
                'selling_price' => $sellingPrice,
                'expiry_date' => $expiry,
            ]
        );
    }
}