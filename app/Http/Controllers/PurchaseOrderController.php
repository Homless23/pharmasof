<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Support\CurrentPharmacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'payment_status' => ['nullable', 'in:unpaid,partial,paid'],
        ]);

        $paymentStatus = $validated['payment_status'] ?? null;
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();
        $query = PurchaseOrder::query()
            ->where('pharmacy_id', $pharmacyId)
            ->with('supplier');
        if ($paymentStatus) {
            $query->where('payment_status', $paymentStatus);
        }

        return view('purchases.index', [
            'rows' => $query
                ->orderByDesc('id')
                ->limit(300)
                ->get(),
            'paymentStatus' => $paymentStatus,
            'paymentStatusCounts' => [
                'all' => PurchaseOrder::query()
                    ->where('pharmacy_id', $pharmacyId)
                    ->count(),
                'unpaid' => PurchaseOrder::query()
                    ->where('pharmacy_id', $pharmacyId)
                    ->where('payment_status', 'unpaid')
                    ->count(),
                'partial' => PurchaseOrder::query()
                    ->where('pharmacy_id', $pharmacyId)
                    ->where('payment_status', 'partial')
                    ->count(),
                'paid' => PurchaseOrder::query()
                    ->where('pharmacy_id', $pharmacyId)
                    ->where('payment_status', 'paid')
                    ->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('purchases.create', [
            'suppliers' => Supplier::query()
                ->where('pharmacy_id', (int) app(CurrentPharmacy::class)->id())
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'medicines' => Medicine::query()
                ->where('pharmacy_id', (int) app(CurrentPharmacy::class)->id())
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request, PurchaseService $service): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'ordered_at' => ['nullable', 'date'],
            'expected_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'item_medicine_id' => ['required', 'array', 'min:1'],
            'item_medicine_id.*' => ['required', 'integer', 'exists:medicines,id'],
            'item_ordered_qty' => ['required', 'array', 'min:1'],
            'item_ordered_qty.*' => ['required', 'integer', 'min:1'],
            'item_unit_cost' => ['required', 'array', 'min:1'],
            'item_unit_cost.*' => ['required', 'numeric', 'min:0'],
            'item_selling_price' => ['nullable', 'array'],
        ]);

        $items = [];
        foreach ($validated['item_medicine_id'] as $idx => $medicineId) {
            $qty = (int) ($validated['item_ordered_qty'][$idx] ?? 0);
            $cost = (float) ($validated['item_unit_cost'][$idx] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $items[] = [
                'medicine_id' => (int) $medicineId,
                'ordered_qty' => $qty,
                'unit_cost' => $cost,
                'suggested_selling_price' => isset($validated['item_selling_price'][$idx]) && $validated['item_selling_price'][$idx] !== ''
                    ? (float) $validated['item_selling_price'][$idx]
                    : null,
            ];
        }

        $order = $service->createOrder([
            'supplier_id' => (int) $validated['supplier_id'],
            'ordered_at' => $validated['ordered_at'] ?? null,
            'expected_at' => $validated['expected_at'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'items' => $items,
        ], (int) $request->user()->id);

        return redirect()->route('purchases.show', $order)->with('status', 'Purchase order created.');
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        abort_if($purchaseOrder->pharmacy_id !== (int) app(CurrentPharmacy::class)->id(), 403);

        return view('purchases.show', [
            'row' => $purchaseOrder->load('supplier', 'items.medicine', 'payments.paidBy'),
        ]);
    }

    public function approve(PurchaseOrder $purchaseOrder, Request $request, PurchaseService $service): RedirectResponse
    {
        abort_if($purchaseOrder->pharmacy_id !== (int) app(CurrentPharmacy::class)->id(), 403);

        $service->approveOrder($purchaseOrder, (int) $request->user()->id);
        return redirect()->route('purchases.show', $purchaseOrder)->with('status', 'Purchase order approved.');
    }

    public function receive(PurchaseOrder $purchaseOrder, Request $request, PurchaseService $service): RedirectResponse
    {
        abort_if($purchaseOrder->pharmacy_id !== (int) app(CurrentPharmacy::class)->id(), 403);

        $validated = $request->validate([
            'receive_item_id' => ['required', 'array'],
            'receive_item_id.*' => ['required', 'integer'],
            'receive_qty' => ['required', 'array'],
            'receive_qty.*' => ['nullable', 'integer', 'min:0'],
            'receive_batch' => ['required', 'array'],
            'receive_batch.*' => ['nullable', 'string', 'max:80'],
            'receive_expiry' => ['required', 'array'],
            'receive_expiry.*' => ['nullable', 'date'],
            'receive_selling' => ['required', 'array'],
            'receive_selling.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $lines = [];
        foreach ($validated['receive_item_id'] as $idx => $itemId) {
            $qty = (int) ($validated['receive_qty'][$idx] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $lines[] = [
                'purchase_order_item_id' => (int) $itemId,
                'received_qty' => $qty,
                'batch_number' => (string) ($validated['receive_batch'][$idx] ?? ''),
                'expiry_date' => (string) ($validated['receive_expiry'][$idx] ?? ''),
                'selling_price' => $validated['receive_selling'][$idx] ?? null,
            ];
        }

        $service->receiveOrder($purchaseOrder, $lines, (int) $request->user()->id);
        return redirect()->route('purchases.show', $purchaseOrder)->with('status', 'Purchase receive posted to stock.');
    }

    public function pay(PurchaseOrder $purchaseOrder, Request $request, PurchaseService $service): RedirectResponse
    {
        abort_if($purchaseOrder->pharmacy_id !== (int) app(CurrentPharmacy::class)->id(), 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,bank,card,mobile,other'],
            'paid_at' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);

        $service->recordPayment($purchaseOrder, $validated, (int) $request->user()->id);

        return redirect()->route('purchases.show', $purchaseOrder)->with('status', 'Purchase payment recorded.');
    }
}
