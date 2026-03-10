<?php

namespace App\Http\Middleware;

use App\Services\LicenseService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLicensed
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment(['local', 'testing'])) {
            return $next($request);
        }

        if (str_starts_with($request->path(), 'install')) {
            return $next($request);
        }

        /** @var LicenseService $licenses */
        $licenses = app(LicenseService::class);
        if (! $licenses->validate()) {
            return redirect('/install?step=license');
        }

        return $next($request);
    }
}
