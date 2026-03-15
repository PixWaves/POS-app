<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
{
    $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    if (! Auth::attempt($request->only('email', 'password'), $request->boolean('remember'))) {
        throw ValidationException::withMessages([
            'email' => __('auth.failed'),
        ]);
    }

    $request->session()->regenerate();

    $user = Auth::user();

    if (! $user->status) {
        Auth::logout();

        return redirect()->route('login')->withErrors([
            'email' => 'Your account is inactive.',
        ]);
    }

    if (! $user->can_login) {
        Auth::logout();

        return redirect()->route('login')->withErrors([
            'email' => 'Login access is disabled for this account.',
        ]);
    }

    $user->update(['last_login_at' => now()]);

    if (! $user->hasVerifiedEmail()) {
        return redirect()->route('verification.notice');
    }

    return redirect()->intended($this->redirectTo($user));
}

    protected function redirectTo($user): string
    {
        if ($user->hasRole('Super Admin')) {
            return route('super-admin.dashboard');
        }

        if ($user->hasRole('Admin')) {
            return route('admin.dashboard');
        }

        if ($user->hasRole('Billing')) {
            return route('billing.dashboard');
        }

        return route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
