<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Invalid email or password.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('pharmacy_id', (int) (Auth::user()?->pharmacy_id ?? 0));
        app(ActivityLogService::class)->log(
            'login',
            'users',
            (int) Auth::id(),
            [],
            ['message' => 'User logged in'],
            (int) Auth::id(),
            $request
        );

        return redirect('/dashboard');
    }

    public function logout(Request $request)
    {
        $userId = (int) ($request->user()?->id ?? 0);
        if ($userId > 0) {
            app(ActivityLogService::class)->log(
                'logout',
                'users',
                $userId,
                [],
                ['message' => 'User logged out'],
                $userId,
                $request
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
