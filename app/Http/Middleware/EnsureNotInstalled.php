<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('testing')) {
            return $next($request);
        }

        $lockPath = storage_path('app/installed.lock');
        if (file_exists($lockPath)) {
            return redirect('/login');
        }

        return $next($request);
    }
}
