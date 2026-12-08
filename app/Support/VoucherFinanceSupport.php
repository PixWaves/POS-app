<?php

namespace App\Support;

use App\Models\AccountLedger;
use App\Services\AccountingService;
use Illuminate\Database\Eloquent\Collection;

trait VoucherFinanceSupport
{
    protected function ensureVoucherFinanceSetup(): void
    {
        app(AccountingService::class)->ensureBusinessSetup($this->businessId());
    }

    protected function voucherHeadLedgers(?int $selectedLedgerId = null): Collection
    {
        $this->ensureVoucherFinanceSetup();

        return AccountLedger::query()
            ->where('business_id', $this->businessId())
            ->where('status', 1)
            ->where(function ($query) use ($selectedLedgerId) {
                $query->voucherHeads();

                if ($selectedLedgerId) {
                    $query->orWhere('id', $selectedLedgerId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    protected function paymentAccounts(): Collection
    {
        $this->ensureVoucherFinanceSetup();

        return AccountLedger::query()
            ->where('business_id', $this->businessId())
            ->where('status', 1)
            ->paymentAccounts()
            ->orderByRaw("CASE ledger_type WHEN 'cash' THEN 0 WHEN 'bank' THEN 1 WHEN 'upi' THEN 2 ELSE 99 END")
            ->orderBy('name')
            ->get();
    }

    protected function defaultPaymentAccountIdByMode(?string $mode): ?int
    {
        $normalizedMode = $this->voucherPaymentTypeFromMode($mode);
        if (!$normalizedMode) {
            return null;
        }

        return $this->paymentAccounts()
            ->firstWhere('ledger_type', $normalizedMode)
            ?->id;
    }

    protected function paymentBalanceSnapshot(?int $branchId = null): array
    {
        return app(AccountingService::class)->paymentAccountBalances($this->businessId(), $branchId);
    }

    protected function voucherPaymentTypeFromMode(?string $mode): ?string
    {
        return match (strtolower(trim((string) $mode))) {
            'cash' => 'cash',
            'online', 'bank', 'upi', 'card' => 'bank',
            default => null,
        };
    }

    protected function invoicePaymentTypeFromMode(?string $mode): ?string
    {
        return match (strtoupper(trim((string) $mode))) {
            'CASH' => 'cash',
            'UPI' => 'upi',
            'BANK', 'ONLINE', 'CARD', 'CHEQUE', 'CREDIT' => 'bank',
            default => null,
        };
    }
}
