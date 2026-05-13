<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use Closure;
use Illuminate\Http\Request;

class SetActiveBranchContext
{
    public function handle(Request $request, Closure $next)
    {
        $routeBranch = $request->route('branch');

        if ($routeBranch) {
            if (is_object($routeBranch)) {
                $branchId = (int) ($routeBranch->id ?? 0);
                $branchName = $routeBranch->name ?? null;
            } else {
                $branchId = (int) $routeBranch;

                $branch = Branch::query()
                    ->select('id', 'name')
                    ->find($branchId);

                $branchName = $branch?->name;
            }

            if ($branchId > 0) {
                session([
                    'active_branch_id' => $branchId,
                    'active_branch_name' => $branchName,
                ]);
            }
        }

        return $next($request);
    }
}
