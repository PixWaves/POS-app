<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureBranchAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();
        $branch = $request->route('branch');

        if (! $user || ! $branch) {
            abort(403, 'Unauthorized branch access.');
        }

        $branchId = is_object($branch) ? $branch->id : (int) $branch;
        $branchBusinessId = is_object($branch) ? $branch->business_id : null;

        if ($user->hasRole('Super Admin')) {
            return $next($request);
        }

        if ($branchBusinessId && (int) $user->business_id !== (int) $branchBusinessId) {
            abort(403, 'Business mismatch.');
        }

        if (! $user->hasBranchAccess($branchId)) {
            abort(403, 'You are not allowed to access this branch.');
        }

        return $next($request);
    }
}
