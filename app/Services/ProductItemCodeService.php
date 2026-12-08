<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Product;

class ProductItemCodeService
{
    public function generate(int $businessId, int $branchId): string
    {
        $branchCode = Branch::query()
            ->where('business_id', $businessId)
            ->whereKey($branchId)
            ->value('code');
        $branchCode = strtoupper((string) preg_replace('/[^A-Z0-9]+/i', '', (string) $branchCode));
        $branchCode = $branchCode !== '' ? $branchCode : 'MAIN';
        $prefix = 'ITEM-'.$branchCode.'-';

        $latestCode = Product::query()
            ->where('business_id', $businessId)
            ->where('branch_id', $branchId)
            ->where('item_code', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('item_code');

        $next = 1;
        if ($latestCode && preg_match('/(\d+)$/', $latestCode, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        do {
            $code = $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $next++;
        } while (Product::query()->where('business_id', $businessId)->where('item_code', $code)->exists());

        return $code;
    }
}
