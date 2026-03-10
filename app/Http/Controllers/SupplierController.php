<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        return view('suppliers.index', [
            'rows' => Supplier::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        Supplier::query()->create([
            'name' => $validated['name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('suppliers.index')->with('status', 'Supplier created.');
    }

    public function ledger(Supplier $supplier)
    {
        $orders = PurchaseOrder::query()
            ->where('supplier_id', $supplier->id)
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $payments = PurchasePayment::query()
            ->where('supplier_id', $supplier->id)
            ->with('purchaseOrder', 'paidBy')
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $orderedTotal = (float) $orders->sum('total');
        $paidTotal = (float) $orders->sum('paid_total');

        return view('suppliers.ledger', [
            'supplier' => $supplier,
            'orders' => $orders,
            'payments' => $payments,
            'orderedTotal' => round($orderedTotal, 2),
            'paidTotal' => round($paidTotal, 2),
            'outstandingTotal' => round(max(0, $orderedTotal - $paidTotal), 2),
        ]);
    }
}
