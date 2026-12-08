<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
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
        $request->session()->forget('url.intended');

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

        // Auto-mark verified on first successful login
        if (method_exists($user, 'markEmailAsVerified') && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $request->session()->put('previous_login_at', $user->last_login_at);
        $request->session()->put('current_login_at', now());

        if (method_exists($user, 'preferredBranchId')) {
            $activeBranchId = $user->preferredBranchId();

            if ($activeBranchId) {
                $request->session()->put('active_branch_id', $activeBranchId);
            }
        }

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        return redirect()->route('home');
    }

    protected function redirectPath($user): string
    {
        if ($user->hasRole('Super Admin')) return route('super-admin.dashboard');
        if ($user->hasRole('Admin')) return route('admin.dashboard');
        if ($user->hasRole('Directors')) return route('directors.dashboard');
        if ($user->hasRole('Accounts')) return route('accounts.dashboard');
        if ($user->hasRole('Auditor')) return route('auditor.dashboard');
        if ($user->hasRole('Store Manager')) return route('store-manager.dashboard');
        if ($user->hasRole('Billing')) return route('billing.dashboard');
        if ($user->hasRole('Sales')) return route('sales.dashboard');
        if ($user->hasRole('CRM')) return route('crm.dashboard');
        if ($user->hasRole('Delivery')) return route('delivery.dashboard');

        return route('login');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
