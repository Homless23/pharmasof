<?php
$rx = App\Models\Prescription::first();
if ($rx && $rx->patient_id) {
    if (!App\Models\Sale::where('patient_id', $rx->patient_id)->exists()) {
        $sale = App\Models\Sale::create([
            'patient_id' => $rx->patient_id,
            'user_id' => 1,
            'status' => 'completed',
            'subtotal' => 20,
            'total' => 20,
            'payment_method' => 'Cash',
            'sold_at' => now()->subDays(2)
        ]);
        App\Models\SaleItem::create([
            'sale_id' => $sale->id,
            'medicine_id' => App\Models\Medicine::first()->id ?? 1,
            'batch_id' => App\Models\Batch::first()->id ?? 1,
            'quantity' => 1,
            'unit_price' => 20,
            'subtotal' => 20
        ]);
        echo "Past sale seeded for patient " . $rx->patient_id . "\n";
    } else {
        echo "Sale already exists.\n";
    }
} else {
    echo "No RX found.\n";
}
