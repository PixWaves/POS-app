<?php

namespace App\Support;

use App\Models\AccountLedger;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

trait VoucherFinanceSupport
{
    protected function ensureVoucherFinanceSetup(): void
    {
        AccountLedger::ensureDefaultFinanceLedgers($this->businessId());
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
        $paymentAccounts = $this->paymentAccounts()->keyBy('ledger_type');

        $balances = [];
        foreach (AccountLedger::PAYMENT_ACCOUNT_TYPES as $type) {
            $account = $paymentAccounts->get($type);
            $balances[$type] = [
                'id' => $account?->id,
                'name' => $account?->name ?? ucfirst($type),
                'opening_balance' => round((float) ($account?->opening_balance ?? 0), 2),
                'voucher_balance' => 0.0,
                'invoice_collection_balance' => 0.0,
                'current_balance' => round((float) ($account?->opening_balance ?? 0), 2),
            ];
        }

        $voucherAdjustments = Voucher::query()
            ->where('business_id', $this->businessId())
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->selectRaw('payment_account_id, payment_mode, SUM(CASE WHEN type = "income" THEN amount ELSE -amount END) as net_amount')
            ->groupBy('payment_account_id', 'payment_mode')
            ->get();

        foreach ($voucherAdjustments as $row) {
            $type = null;

            if ($row->payment_account_id) {
                $type = optional($paymentAccounts->firstWhere('id', (int) $row->payment_account_id))->ledger_type;
            }

            if (!$type) {
                $type = $this->voucherPaymentTypeFromMode($row->payment_mode);
            }

            if ($type && isset($balances[$type])) {
                $balances[$type]['voucher_balance'] += round((float) $row->net_amount, 2);
            }
        }

        if (Schema::hasTable('invoice_payments')) {
            $invoiceCollections = InvoicePayment::query()
                ->where('business_id', $this->businessId())
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->selectRaw('payment_account_id, payment_mode, SUM(amount) as total_paid')
                ->groupBy('payment_account_id', 'payment_mode')
                ->get();

            foreach ($invoiceCollections as $row) {
                $type = null;

                if ($row->payment_account_id) {
                    $type = optional($paymentAccounts->firstWhere('id', (int) $row->payment_account_id))->ledger_type;
                }

                if (!$type) {
                    $type = $this->invoicePaymentTypeFromMode($row->payment_mode);
                }

                if ($type && isset($balances[$type])) {
                    $balances[$type]['invoice_collection_balance'] += round((float) $row->total_paid, 2);
                }
            }
        }

        $legacyInvoiceCollections = Schema::hasTable('invoice_payments')
            ? Invoice::query()
                ->leftJoin('invoice_payments', 'invoice_payments.invoice_id', '=', 'invoices.id')
                ->where('invoices.business_id', $this->businessId())
                ->when($branchId, fn ($query) => $query->where('invoices.branch_id', $branchId))
                ->where('invoices.paid_amount', '>', 0)
                ->whereNotNull('invoices.payment_mode')
                ->where('invoices.payment_mode', '!=', '')
                ->whereNull('invoice_payments.id')
                ->selectRaw('invoices.payment_mode, SUM(invoices.paid_amount) as total_paid')
                ->groupBy('invoices.payment_mode')
                ->get()
            : Invoice::query()
                ->where('business_id', $this->businessId())
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->where('paid_amount', '>', 0)
                ->whereNotNull('payment_mode')
                ->where('payment_mode', '!=', '')
                ->selectRaw('payment_mode, SUM(paid_amount) as total_paid')
                ->groupBy('payment_mode')
                ->get();

        foreach ($legacyInvoiceCollections as $row) {
            $type = $this->invoicePaymentTypeFromMode($row->payment_mode);

            if ($type && isset($balances[$type])) {
                $balances[$type]['invoice_collection_balance'] += round((float) $row->total_paid, 2);
            }
        }

        foreach ($balances as $type => $balance) {
            $balances[$type]['current_balance'] = round(
                $balance['opening_balance'] + $balance['voucher_balance'] + $balance['invoice_collection_balance'],
                2,
            );
        }

        return [
            'accounts' => collect($balances)->values(),
            'current_cash_balance' => $balances['cash']['current_balance'] ?? 0,
            'current_bank_balance' => $balances['bank']['current_balance'] ?? 0,
            'current_upi_balance' => $balances['upi']['current_balance'] ?? 0,
            'current_online_balance' => round(($balances['bank']['current_balance'] ?? 0) + ($balances['upi']['current_balance'] ?? 0), 2),
            'current_total_balance' => round(array_sum(array_column($balances, 'current_balance')), 2),
        ];
    }

    protected function voucherPaymentTypeFromMode(?string $mode): ?string
    {
        return match (strtolower(trim((string) $mode))) {
            'cash' => 'cash',
            'bank' => 'bank',
            'upi' => 'upi',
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
