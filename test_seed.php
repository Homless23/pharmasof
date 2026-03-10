<?php
$m1 = App\Models\Medicine::firstOrCreate(['name' => 'Sildenafil'], ['sku' => 'MED-SIL', 'generic_name' => 'Sildenafil', 'dosage_form' => 'Tablet', 'strength' => '50mg', 'manufacturer' => 'Pharma', 'reorder_level' => 10, 'is_active' => true]);
$m2 = App\Models\Medicine::firstOrCreate(['name' => 'Nitroglycerin'], ['sku' => 'MED-NIT', 'generic_name' => 'Nitroglycerin', 'dosage_form' => 'Sublingual', 'strength' => '0.4mg', 'manufacturer' => 'Heart', 'reorder_level' => 5, 'is_active' => true]);
App\Models\Batch::firstOrCreate(['medicine_id' => $m1->id, 'batch_number' => 'B-SIL-1'], ['quantity_received' => 100, 'quantity_remaining' => 100, 'purchase_price' => 10, 'selling_price' => 20, 'expiry_date' => '2026-12-31']);
App\Models\Batch::firstOrCreate(['medicine_id' => $m2->id, 'batch_number' => 'B-NIT-1'], ['quantity_received' => 50, 'quantity_remaining' => 50, 'purchase_price' => 15, 'selling_price' => 30, 'expiry_date' => '2026-12-31']);
echo "Test data inserted!\n";
