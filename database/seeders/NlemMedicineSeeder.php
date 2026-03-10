<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;

class NlemMedicineSeeder extends Seeder
{
    public function run(): void
    {
        $medicines = [
            ['pharmacy_id' => 1, 'sku' => 'NLEM-0001', 'name' => 'Muscle Relaxants', 'generic_name' => 'Muscle Relaxants', 'dosage_form' => '3', 'strength' => 'To increase the range', 'manufacturer' => 'Generic NLEM', 'reorder_level' => 20, 'is_active' => true],
            ['pharmacy_id' => 1, 'sku' => 'NLEM-0002', 'name' => 'Oxytocics And Antioxytocics', 'generic_name' => 'Oxytocics and Antioxytocics', 'dosage_form' => '1', 'strength' => 'Safer alternative available', 'manufacturer' => 'Generic NLEM', 'reorder_level' => 20, 'is_active' => true],
            ['pharmacy_id' => 1, 'sku' => 'NLEM-0003', 'name' => 'Psychotherapeuti C Medicines', 'generic_name' => 'Psychotherapeuti c Medicines', 'dosage_form' => '1', 'strength' => 'Not easily available', 'manufacturer' => 'Generic NLEM', 'reorder_level' => 20, 'is_active' => true],
            ['pharmacy_id' => 1, 'sku' => 'NLEM-0004', 'name' => 'Medicines Acting On The Respiratory Tract', 'generic_name' => 'Medicines Acting on the Respiratory Tract', 'dosage_form' => '2', 'strength' => 'Not common', 'manufacturer' => 'Generic NLEM', 'reorder_level' => 20, 'is_active' => true],
            ['pharmacy_id' => 1, 'sku' => 'NLEM-0005', 'name' => 'Vitamins And Minerals', 'generic_name' => 'Vitamins and Minerals', 'dosage_form' => '0', 'strength' => '0', 'manufacturer' => 'Generic NLEM', 'reorder_level' => 20, 'is_active' => true],
            ['pharmacy_id' => 1, 'sku' => 'NLEM-0006', 'name' => 'Specific Medicines For Neonatal Care', 'generic_name' => 'Specific Medicines for Neonatal care', 'dosage_form' => '1', 'strength' => 'For Paedriatic patients', 'manufacturer' => 'Generic NLEM', 'reorder_level' => 20, 'is_active' => true],
        ];

        foreach ($medicines as $med) {
            Medicine::query()->firstOrCreate(
                ['sku' => $med['sku']],
                $med
            );
        }
    }
}
