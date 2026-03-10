<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            'Nepal Pharma Distributors',
            'Kathmandu Medical Suppliers',
            'Himalayan Drug House',
        ];

        foreach ($suppliers as $index => $name) {
            Supplier::query()->firstOrCreate(
                ['pharmacy_id' => 1, 'name' => $name],
                [
                    'contact_person' => 'Contact ' . ($index + 1),
                    'phone' => '98' . str_pad((string) (10000000 + $index), 8, '0', STR_PAD_LEFT),
                    'email' => 'supplier' . ($index + 1) . '@example.com',
                    'address' => 'Kathmandu, Nepal',
                    'is_active' => true,
                    'notes' => null,
                ]
            );
        }
    }
}