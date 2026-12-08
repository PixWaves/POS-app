<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionInactivity
{
    public const SESSION_KEY = 'last_activity_at';

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $timeoutSeconds = max(60, (int) config('session.inactivity_timeout', 600));
        $lastActivity = (int) $request->session()->get(self::SESSION_KEY, now()->timestamp);

        if (now()->timestamp - $lastActivity >= $timeoutSeconds) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Your session expired after 10 minutes of inactivity. Please sign in again.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'code' => 'SESSION_EXPIRED',
                ], 401);
            }

            return redirect()->route('login')->with('error', $message);
        }

        $request->session()->put(self::SESSION_KEY, now()->timestamp);

        return $next($request);
    }
}
