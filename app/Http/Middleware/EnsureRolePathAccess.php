<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRolePathAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            abort(403);
        }

        $user = auth()->user();
        $path = $request->path();

        if ($user->hasRole('Super Admin')) {
            if (str_starts_with($path, 'admin/') || $path === 'admin/dashboard') {
                abort(403, 'Super Admin cannot access Admin routes directly.');
            }

            if (str_starts_with($path, 'billing/') || $path === 'billing/dashboard') {
                abort(403, 'Super Admin cannot access Billing routes directly.');
            }
        }

        if ($user->hasRole('Admin')) {
            if (str_starts_with($path, 'super-admin/') || $path === 'super-admin/dashboard') {
                abort(403, 'Admin cannot access Super Admin routes.');
            }

            if (str_starts_with($path, 'billing/') || $path === 'billing/dashboard') {
                abort(403, 'Admin cannot access Billing routes.');
            }
        }

        if ($user->hasRole('Billing')) {
            if (str_starts_with($path, 'super-admin/') || $path === 'super-admin/dashboard') {
                abort(403, 'Billing cannot access Super Admin routes.');
            }

            if (str_starts_with($path, 'admin/') || $path === 'admin/dashboard') {
                abort(403, 'Billing cannot access Admin routes.');
            }
        }

        return $next($request);
    }
}
