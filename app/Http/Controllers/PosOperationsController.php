<?php

namespace App\Http\Controllers;

use App\Services\SaleService;
use Illuminate\Http\Request;

class PosOperationsController extends Controller
{
    public function index()
    {
        return view('pos.operations');
    }

    public function void(Request $request, SaleService $sales)
    {
        $validated = $request->validate([
            'sale_number' => ['required', 'string', 'max:40'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $sale = $sales->voidSale($validated['sale_number'], (int) $request->user()->id, $validated['reason']);

        return redirect()->route('pos.operations')->with('status', "Sale {$sale->sale_number} voided.");
    }
}
