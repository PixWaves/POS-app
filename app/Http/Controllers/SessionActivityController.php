<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnforceSessionInactivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SessionActivityController extends Controller
{
    public function keepAlive(Request $request): Response
    {
        $request->session()->put(EnforceSessionInactivity::SESSION_KEY, now()->timestamp);

        return response()->noContent();
    }

    public function expire(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with(
            'error',
            'Your session expired after 10 minutes of inactivity. Please sign in again.'
        );
    }

    public function expired(): RedirectResponse
    {
        return redirect()->route('login')->with(
            'error',
            'Your session expired after 10 minutes of inactivity. Please sign in again.'
        );
    }
}
