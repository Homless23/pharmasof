<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Support\CurrentPharmacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MedicineController extends Controller
{
    public function index(Request $request)
    {
        $includeArchived = $request->boolean('include_archived');
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $sort = (string) $request->query('sort', 'name');
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSort = ['name', 'sku', 'reorder_level', 'created_at'];
        if (! in_array($sort, $allowedSort, true)) {
            $sort = 'name';
        }

        $query = Medicine::query();
        if ($includeArchived) {
            $query->withTrashed();
        }
        if ($q !== '') {
            $query->where(function ($builder) use ($q): void {
                $builder->where('name', 'like', '%'.$q.'%')
                    ->orWhere('sku', 'like', '%'.$q.'%')
                    ->orWhere('generic_name', 'like', '%'.$q.'%');
            });
        }
        if ($status === 'active') {
            $query->whereNull('deleted_at')->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->whereNull('deleted_at')->where('is_active', false);
        } elseif ($status === 'archived') {
            $query->onlyTrashed();
        }

        return view('medicines.index', [
            'rows' => $query->orderBy($sort, $dir)->limit(500)->get(),
            'includeArchived' => $includeArchived,
            'q' => $q,
            'status' => $status,
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:64', Rule::unique('medicines', 'sku')
                ->where('pharmacy_id', $pharmacyId)
            ],
            'name' => ['required', 'string', 'max:150'],
            'generic_name' => ['nullable', 'string', 'max:150'],
            'dosage_form' => ['nullable', 'string', 'max:100'],
            'strength' => ['nullable', 'string', 'max:100'],
            'manufacturer' => ['nullable', 'string', 'max:150'],
            'reorder_level' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string'],
        ]);

        Medicine::query()->create([
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'generic_name' => $validated['generic_name'] ?? null,
            'dosage_form' => $validated['dosage_form'] ?? null,
            'strength' => $validated['strength'] ?? null,
            'manufacturer' => $validated['manufacturer'] ?? null,
            'reorder_level' => (int) ($validated['reorder_level'] ?? 0),
            'notes' => $validated['notes'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('medicines.index')->with('status', 'Medicine created.');
    }

    public function update(Medicine $medicine, Request $request): RedirectResponse
    {
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:64', Rule::unique('medicines', 'sku')
                ->where('pharmacy_id', $pharmacyId)
                ->ignore($medicine->id)
            ],
            'name' => ['required', 'string', 'max:150'],
            'generic_name' => ['nullable', 'string', 'max:150'],
            'dosage_form' => ['nullable', 'string', 'max:100'],
            'strength' => ['nullable', 'string', 'max:100'],
            'manufacturer' => ['nullable', 'string', 'max:150'],
            'reorder_level' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string'],
        ]);

        $medicine->update([
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'generic_name' => $validated['generic_name'] ?? null,
            'dosage_form' => $validated['dosage_form'] ?? null,
            'strength' => $validated['strength'] ?? null,
            'manufacturer' => $validated['manufacturer'] ?? null,
            'reorder_level' => (int) ($validated['reorder_level'] ?? 0),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()->route('medicines.index', ['include_archived' => request()->boolean('include_archived') ? 1 : 0])
            ->with('status', 'Medicine updated.');
    }

    public function toggleStatus(Medicine $medicine): RedirectResponse
    {
        abort_if(
            $medicine->pharmacy_id !== app(CurrentPharmacy::class)->id(),
            403
        );

        $medicine->update(['is_active' => ! (bool) $medicine->is_active]);

        return redirect()->route('medicines.index', ['include_archived' => request()->boolean('include_archived') ? 1 : 0])
            ->with('status', 'Medicine status updated.');
    }

    public function archive(Medicine $medicine): RedirectResponse
    {
        $medicine->update(['is_active' => false]);
        $medicine->delete();

        return redirect()->route('medicines.index', ['include_archived' => 1])->with('status', 'Medicine archived.');
    }

    public function restore(int $medicineId): RedirectResponse
    {
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();
        $medicine = Medicine::query()
            ->withTrashed()
            ->where('pharmacy_id', $pharmacyId)
            ->whereKey($medicineId)
            ->firstOrFail();
        $medicine->restore();
        $medicine->update(['is_active' => true]);

        return redirect()->route('medicines.index', ['include_archived' => 1])->with('status', 'Medicine restored.');
    }
}
