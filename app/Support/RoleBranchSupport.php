<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Http\Request;

trait RoleBranchSupport
{
    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Auditor')) return 'auditor';
        if ($user->hasRole('Billing')) return 'billing';
        if ($user->hasRole('Sales')) return 'sales';
        if ($user->hasRole('Store Manager')) return 'store-manager';
        if ($user->hasRole('Directors')) return 'directors';
        if ($user->hasRole('Accounts')) return 'accounts';
        if ($user->hasRole('CRM')) return 'crm';
        if ($user->hasRole('Delivery')) return 'delivery';

        return 'admin';
    }

    protected function activeBranchId(?Request $request = null): ?int
    {
        $request = $request ?: request();

        if ($request->route('branch')) {
            $branch = $request->route('branch');
            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        if (session()->has('active_branch_id')) {
            return (int) session('active_branch_id');
        }

        $user = auth()->user();

        if ($user && !empty($user->default_branch_id)) {
            return (int) $user->default_branch_id;
        }

        return Branch::where('business_id', auth()->user()->business_id)
            ->where('status', true)
            ->orderBy('id')
            ->value('id');
    }

    protected function branchRestrictedRole(): bool
    {
        return auth()->user()->hasAnyRole([
            'Store Manager',
            'Billing',
            'Sales',
            'CRM',
            'Delivery',
        ]);
    }

    protected function branchRouteParams(array $extra = []): array
    {
        return array_merge(['branch' => $this->activeBranchId()], $extra);
    }
}
