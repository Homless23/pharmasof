<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            ['Paracetamol 500mg', 'Paracetamol', 'tablet', '500 mg'],
            ['Amoxicillin 500mg', 'Amoxicillin', 'capsule', '500 mg'],
            ['Metformin 500mg', 'Metformin', 'tablet', '500 mg'],
            ['Omeprazole 20mg', 'Omeprazole', 'capsule', '20 mg'],
            ['Cetirizine 10mg', 'Cetirizine', 'tablet', '10 mg'],
            ['Ibuprofen 400mg', 'Ibuprofen', 'tablet', '400 mg'],
            ['Azithromycin 500mg', 'Azithromycin', 'tablet', '500 mg'],
            ['Amlodipine 5mg', 'Amlodipine', 'tablet', '5 mg'],
            ['Atorvastatin 10mg', 'Atorvastatin', 'tablet', '10 mg'],
            ['Ciprofloxacin 500mg', 'Ciprofloxacin', 'tablet', '500 mg'],
            ['Vitamin C 500mg', 'Ascorbic Acid', 'tablet', '500 mg'],
            ['Zinc 20mg', 'Zinc Sulphate', 'tablet', '20 mg'],
            ['ORS Sachet', 'Oral Rehydration Salts', 'sachet', '1 sachet'],
            ['Antacid 200mg', 'Antacid', 'tablet', '200 mg'],
            ['Cough Syrup 100ml', 'Dextromethorphan + Guaifenesin', 'syrup', '100 ml'],
            ['Eye Drops 10ml', 'Carboxymethylcellulose', 'drops', '10 ml'],
            ['Metronidazole 400mg', 'Metronidazole', 'tablet', '400 mg'],
            ['Diclofenac 50mg', 'Diclofenac Sodium', 'tablet', '50 mg'],
            ['Ranitidine 150mg', 'Ranitidine', 'tablet', '150 mg'],
            ['Multivitamin tablet', 'Multivitamin', 'tablet', '1 tablet'],
        ];

        foreach ($definitions as $index => [$name, $generic, $form, $strength]) {
            Medicine::query()->firstOrCreate(
                ['sku' => 'NP-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'pharmacy_id' => 1,
                    'name' => $name,
                    'generic_name' => $generic,
                    'dosage_form' => $form,
                    'strength' => $strength,
                    'manufacturer' => 'Local Nepali Manufacturer',
                    'reorder_level' => 10,
                    'is_active' => true,
                    'notes' => null,
                ]
            );
        }
    }
}