<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Services\SettingService;
use App\Support\CurrentPharmacy;
use Illuminate\Http\Request;

class SaleReceiptController extends Controller
{
    public function show(Request $request, Sale $sale, SettingService $settings)
    {
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();
        abort_if((int) $sale->pharmacy_id !== $pharmacyId, 403);

        $sale->load('items.batch.medicine', 'seller', 'pharmacy');

        return view('sales.receipt', [
            'sale' => $sale,
            'mode' => $request->query('mode', 'a4'),
            'pharmacy' => $sale->pharmacy,
            'settings' => $settings,
        ]);
    }
}
