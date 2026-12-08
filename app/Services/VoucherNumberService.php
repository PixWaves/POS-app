<?php

namespace App\Services;

use App\Models\Voucher;
use Carbon\Carbon;

class VoucherNumberService
{
    public function generate(int $businessId, string $type, ?string $date = null): string
    {
        $voucherDate = $date ? Carbon::parse($date) : now();
        $year = $voucherDate->format('Y');
        $prefix = match ($type) {
            'asset' => 'AST',
            'liability' => 'LIA',
            'income' => 'INC',
            'expense' => 'EXP',
            'equity' => 'EQT',
            default => 'JNL',
        };

        $latest = Voucher::query()
            ->where('business_id', $businessId)
            ->where('type', $type)
            ->whereYear('voucher_date', $year)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->first();

        $next = 1;

        if ($latest && preg_match('/(\d{4})$/', $latest->voucher_no, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $year, $next);
    }
}
