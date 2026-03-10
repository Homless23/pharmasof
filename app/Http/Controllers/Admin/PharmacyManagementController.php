<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use App\Services\ActivityLogService;
use App\Support\CurrentPharmacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PharmacyManagementController extends Controller
{
    public function index()
    {
        return view('admin.pharmacies.index', [
            'rows' => Pharmacy::query()->orderBy('name')->get(),
            'currentPharmacyId' => app(CurrentPharmacy::class)->id(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:40', 'alpha_dash', Rule::unique('pharmacies', 'code')],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $pharmacy = Pharmacy::query()->create([
            'name' => $validated['name'],
            'code' => strtoupper($validated['code']),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);
        app(ActivityLogService::class)->log(
            'created',
            'pharmacies',
            (int) $pharmacy->id,
            [],
            ['name' => $pharmacy->name, 'code' => $pharmacy->code, 'is_active' => $pharmacy->is_active],
            (int) $request->user()->id,
            $request
        );

        return redirect()->route('admin.pharmacies.index')->with('status', 'Pharmacy created.');
    }

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pharmacy_id' => ['required', 'integer', Rule::exists('pharmacies', 'id')],
        ]);

        $target = Pharmacy::query()->where('id', $validated['pharmacy_id'])->where('is_active', true)->firstOrFail();
        $request->session()->put('pharmacy_id', (int) $target->id);
        app(ActivityLogService::class)->log(
            'switch',
            'pharmacies',
            (int) $target->id,
            ['previous_pharmacy_id' => app(CurrentPharmacy::class)->id()],
            ['current_pharmacy_id' => (int) $target->id],
            (int) $request->user()->id,
            $request
        );

        return redirect()->route('admin.pharmacies.index')->with('status', "Switched context to {$target->name}.");
    }
}
