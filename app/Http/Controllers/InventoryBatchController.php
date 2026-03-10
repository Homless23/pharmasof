<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\InventoryAdjustment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryBatchController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $risk = (string) $request->query('risk', 'all');
        $sort = (string) $request->query('sort', 'expiry_date');
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSort = ['expiry_date', 'quantity_remaining', 'batch_number', 'created_at'];
        if (! in_array($sort, $allowedSort, true)) {
            $sort = 'expiry_date';
        }

        $rowsQuery = Batch::query()->with('medicine');
        if ($q !== '') {
            $rowsQuery->where(function ($builder) use ($q): void {
                $builder->where('batch_number', 'like', '%'.$q.'%')
                    ->orWhereHas('medicine', function ($med) use ($q): void {
                        $med->where('name', 'like', '%'.$q.'%')
                            ->orWhere('sku', 'like', '%'.$q.'%');
                    });
            });
        }
        if ($risk === 'near_expiry') {
            $rowsQuery->whereDate('expiry_date', '>=', today()->toDateString())
                ->whereDate('expiry_date', '<=', now()->addDays(60)->toDateString());
        } elseif ($risk === 'expired') {
            $rowsQuery->whereDate('expiry_date', '<', today()->toDateString());
        } elseif ($risk === 'low_stock') {
            $rowsQuery->whereHas('medicine', function ($med): void {
                $med->where('reorder_level', '>', 0)
                    ->whereColumn('batches.quantity_remaining', '<=', 'medicines.reorder_level');
            });
        }

        return view('inventory.batches', [
            'rows' => $rowsQuery
                ->orderBy($sort, $dir)
                ->orderBy('id', 'asc')
                ->limit(400)
                ->get(),
            'adjustments' => InventoryAdjustment::query()
                ->with('medicine', 'batch', 'adjustedBy')
                ->orderByDesc('id')
                ->limit(100)
                ->get(),
            'q' => $q,
            'risk' => $risk,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function adjust(Batch $batch, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'quantity_after' => ['required', 'integer', 'min:0', 'max:1000000'],
            'expiry_date' => ['required', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($batch, $validated, $request): void {
            $locked = Batch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();
            $quantityBefore = (int) $locked->quantity_remaining;
            $quantityAfter = (int) $validated['quantity_after'];
            if ($quantityAfter > (int) $locked->quantity_received) {
                throw new RuntimeException('Quantity after correction cannot exceed quantity received.');
            }

            $oldExpiry = $locked->expiry_date?->toDateString();
            $oldPurchase = $locked->purchase_price !== null ? (float) $locked->purchase_price : null;
            $oldSelling = $locked->selling_price !== null ? (float) $locked->selling_price : null;

            $locked->update([
                'quantity_remaining' => $quantityAfter,
                'expiry_date' => (string) $validated['expiry_date'],
                'purchase_price' => $validated['purchase_price'] !== null && $validated['purchase_price'] !== ''
                    ? round((float) $validated['purchase_price'], 2)
                    : null,
                'selling_price' => $validated['selling_price'] !== null && $validated['selling_price'] !== ''
                    ? round((float) $validated['selling_price'], 2)
                    : null,
            ]);

            InventoryAdjustment::query()->create([
                'pharmacy_id' => $locked->pharmacy_id,
                'batch_id' => $locked->id,
                'medicine_id' => $locked->medicine_id,
                'adjusted_by' => $request->user()?->id,
                'quantity_before' => $quantityBefore,
                'quantity_after' => (int) $locked->quantity_remaining,
                'quantity_delta' => (int) $locked->quantity_remaining - $quantityBefore,
                'old_expiry_date' => $oldExpiry,
                'new_expiry_date' => $locked->expiry_date?->toDateString(),
                'old_purchase_price' => $oldPurchase,
                'new_purchase_price' => $locked->purchase_price !== null ? (float) $locked->purchase_price : null,
                'old_selling_price' => $oldSelling,
                'new_selling_price' => $locked->selling_price !== null ? (float) $locked->selling_price : null,
                'reason' => (string) $validated['reason'],
            ]);
        }, 5);

        return redirect()->route('inventory.batches.index')->with('status', 'Batch correction saved.');
    }
}
