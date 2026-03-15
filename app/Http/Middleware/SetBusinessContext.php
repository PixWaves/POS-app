<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetBusinessContext
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            $user = auth()->user();

            if (! $user->isSuperAdmin() && empty($user->business_id)) {
                abort(403, 'Business is not assigned to this user.');
            }
        }

        return $next($request);
    }
}
