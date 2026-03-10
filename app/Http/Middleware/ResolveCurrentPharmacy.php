<?php

namespace App\Http\Middleware;

use App\Support\CurrentPharmacy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveCurrentPharmacy
{
    public function handle(Request $request, Closure $next): Response
    {
        $pharmacyId = $request->session()->get('pharmacy_id');
        $user = $request->user();

        if ($user) {
            if ($user->hasRole('Owner')) {
                if (! $pharmacyId) {
                    $pharmacyId = (int) ($user->pharmacy_id ?: app(CurrentPharmacy::class)->defaultId());
                }
                $request->session()->put('pharmacy_id', (int) $pharmacyId);
            } else {
                $pharmacyId = (int) $user->pharmacy_id;
                $request->session()->put('pharmacy_id', $pharmacyId);
            }
        }

        /** @var CurrentPharmacy $current */
        $current = app(CurrentPharmacy::class);
        $current->set($pharmacyId ? (int) $pharmacyId : null);

        return $next($request);
    }
}
