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
                ['name' => $name, 'pharmacy_id' => 1],
                [
                    'contact_person' => 'Contact ' . ($index + 1),
                    'phone' => '98' . str_pad((string) (10000000 + $index), 8, '0', STR_PAD_LEFT),
                    'email' => 'supplier' . ($index + 1) . '@example.com',
                    'address' => 'Kathmandu, Nepal',
                    'is_active' => true,
                    'notes' => 'Credit limit: 50000 NPR, balance: 0',
                ]
            );
        }
    }
}

