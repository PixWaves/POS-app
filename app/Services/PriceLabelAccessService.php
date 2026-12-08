<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\PriceLabel;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PriceLabelAccessService
{
    public const ROLES = ['Admin', 'Billing', 'Store Manager'];

    public function ensureRole(User $user): void
    {
        abort_unless($user->hasAnyRole(self::ROLES), 403, 'You are not allowed to access price labels.');
    }

    /**
     * @return array<int>
     */
    public function branchIds(User $user): array
    {
        $this->ensureRole($user);

        $query = Branch::query()
            ->where('business_id', $user->business_id)
            ->where('status', true);

        if (! $user->hasBusinessWideBranchAccess()) {
            $assignedIds = $user->branches()->pluck('branches.id');

            if ($user->default_branch_id) {
                $assignedIds->push((int) $user->default_branch_id);
            }

            $query->whereIn('id', $assignedIds->unique()->values());
        }

        return $query->orderBy('name')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function scopeLabels(Builder $query, User $user): Builder
    {
        return $query
            ->where('business_id', $user->business_id)
            ->whereIn('branch_id', $this->branchIds($user));
    }

    public function ensureLabel(User $user, PriceLabel $label): void
    {
        abort_unless(
            (int) $label->business_id === (int) $user->business_id
                && in_array((int) $label->branch_id, $this->branchIds($user), true),
            404,
        );
    }
}
