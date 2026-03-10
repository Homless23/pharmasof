<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            ['Paracetamol 500 mg Tablet', 'Paracetamol', 'tablet', '500 mg'],
            ['Amoxicillin 500 mg Capsule', 'Amoxicillin', 'capsule', '500 mg'],
            ['Metformin 500 mg Tablet', 'Metformin', 'tablet', '500 mg'],
            ['Omeprazole 20 mg Capsule', 'Omeprazole', 'capsule', '20 mg'],
            ['Cetirizine 10 mg Tablet', 'Cetirizine', 'tablet', '10 mg'],
            ['Ibuprofen 400 mg Tablet', 'Ibuprofen', 'tablet', '400 mg'],
            ['Azithromycin 500 mg Tablet', 'Azithromycin', 'tablet', '500 mg'],
            ['Amlodipine 5 mg Tablet', 'Amlodipine', 'tablet', '5 mg'],
            ['Atorvastatin 10 mg Tablet', 'Atorvastatin', 'tablet', '10 mg'],
            ['Ciprofloxacin 500 mg Tablet', 'Ciprofloxacin', 'tablet', '500 mg'],
            ['Vitamin C 500 mg Tablet', 'Ascorbic Acid', 'tablet', '500 mg'],
            ['Zinc 20 mg Tablet', 'Zinc Sulphate', 'tablet', '20 mg'],
            ['ORS Sachet', 'Oral Rehydration Salts', 'sachet', '1 sachet'],
            ['Antacid Suspension', 'Aluminium Hydroxide + Magnesium Hydroxide', 'syrup', '170 ml'],
            ['Cough Syrup', 'Dextromethorphan + Guaifenesin', 'syrup', '100 ml'],
            ['Eye Drops Lubricant', 'Carboxymethylcellulose', 'drops', '10 ml'],
            ['Metronidazole 400 mg Tablet', 'Metronidazole', 'tablet', '400 mg'],
            ['Diclofenac 50 mg Tablet', 'Diclofenac Sodium', 'tablet', '50 mg'],
            ['Ranitidine 150 mg Tablet', 'Ranitidine', 'tablet', '150 mg'],
            ['Multivitamin Tablet', 'Multivitamin', 'tablet', '1 tablet'],
        ];

        foreach ($definitions as $index => [$name, $generic, $form, $strength]) {
            $selling = 50 + ($index * 20);
            if ($selling > 500) {
                $selling = 500;
            }
            $cost = round($selling * 0.7, 2);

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

