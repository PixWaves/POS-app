<?php

namespace App\Services;

use App\Models\AccountLedger;
use App\Models\Invoice;
use App\Models\Voucher;

class InvoiceVoucherService
{
    public function __construct(
        protected AccountingSchemaService $accountingSchemaService,
        protected VoucherNumberService $voucherNumberService,
    ) {
    }

    public function syncInvoiceVoucher(Invoice $invoice): Voucher
    {
        $this->accountingSchemaService->ensureVoucherSchema();

        $invoice->loadMissing(['items', 'dealer']);

        $businessId = (int) $invoice->business_id;
        AccountLedger::ensureDefaultFinanceLedgers($businessId);

        $voucher = Voucher::query()
            ->where('business_id', $businessId)
            ->where('source_type', 'invoice')
            ->where('source_id', (int) $invoice->id)
            ->first();

        $salesLedgerId = $this->ledgerIdByNames($businessId, ['Sales Income', 'Sales', 'Direct Income']);
        $receivableLedgerId = $this->ledgerIdByNames($businessId, ['Trade Receivables']);
        $paymentAccountId = $this->paymentLedgerIdFromInvoiceMode($businessId, (string) $invoice->payment_mode);

        $category = $this->voucherCategoryForInvoice($invoice);
        $paymentMode = $category === 'income_voucher'
            ? $this->voucherPaymentMode((string) $invoice->payment_mode)
            : 'credit';

        if (!$voucher) {
            $voucher = new Voucher([
                'business_id' => $businessId,
                'source_type' => 'invoice',
                'source_id' => (int) $invoice->id,
                'is_system_generated' => true,
                'created_by' => $invoice->created_by,
                'voucher_no' => $this->voucherNumberService->generate(
                    $businessId,
                    'income',
                    optional($invoice->document_date)->format('Y-m-d') ?: now()->toDateString(),
                ),
            ]);
        }

        $voucher->fill([
            'voucher_date' => optional($invoice->document_date)->format('Y-m-d') ?: now()->toDateString(),
            'type' => 'income',
            'voucher_category' => $category,
            'ledger_id' => $salesLedgerId,
            'payment_account_id' => $category === 'income_voucher' ? $paymentAccountId : null,
            'counterparty_ledger_id' => $category === 'credit_sale' ? $receivableLedgerId : null,
            'secondary_ledger_id' => null,
            'principal_amount' => 0,
            'interest_amount' => 0,
            'taxable_amount' => $this->invoiceTaxableAmount($invoice),
            'gst_percent' => $this->invoiceGstPercent($invoice),
            'gst_amount' => round((float) ($invoice->tax_total ?? 0), 2),
            'tds_percent' => round((float) ($invoice->tds_percent ?? 0), 2),
            'tds_amount' => round((float) ($invoice->tds_amount ?? 0), 2),
            'amount' => round((float) ($invoice->grand_total ?? 0), 2),
            'party_name' => $invoice->dealer?->business_name ?: ($invoice->customer_name ?: null),
            'receiver_gstin' => $invoice->customer_gstin ?: null,
            'narration' => $this->invoiceNarration($invoice),
            'attachment_path' => null,
            'payment_mode' => $paymentMode,
            'reference_number' => $invoice->document_no,
            'branch_id' => $invoice->branch_id,
            'source_type' => 'invoice',
            'source_id' => (int) $invoice->id,
            'is_system_generated' => true,
        ]);

        $voucher->save();

        return $voucher->fresh(['ledger', 'paymentAccount', 'counterpartyLedger']);
    }

    public function voucherForInvoice(Invoice $invoice): ?Voucher
    {
        $this->accountingSchemaService->ensureVoucherSchema();

        return Voucher::query()
            ->where('business_id', (int) $invoice->business_id)
            ->where('source_type', 'invoice')
            ->where('source_id', (int) $invoice->id)
            ->first();
    }

    protected function voucherCategoryForInvoice(Invoice $invoice): string
    {
        $pendingAmount = round((float) ($invoice->pending_amount ?? 0), 2);
        $paymentMode = strtoupper(trim((string) $invoice->payment_mode));

        if ($paymentMode === 'CREDIT' || $pendingAmount > 0) {
            return 'credit_sale';
        }

        return 'income_voucher';
    }

    protected function voucherPaymentMode(string $invoicePaymentMode): string
    {
        return match (strtoupper(trim($invoicePaymentMode))) {
            'CASH' => 'cash',
            'UPI' => 'upi',
            default => 'bank',
        };
    }

    protected function paymentLedgerIdFromInvoiceMode(int $businessId, string $invoicePaymentMode): ?int
    {
        $ledgerType = match (strtoupper(trim($invoicePaymentMode))) {
            'CASH' => 'cash',
            'UPI' => 'upi',
            'BANK', 'ONLINE', 'CARD', 'CHEQUE' => 'bank',
            default => null,
        };

        if (!$ledgerType) {
            return null;
        }

        return AccountLedger::query()
            ->where('business_id', $businessId)
            ->where('status', 1)
            ->where('ledger_type', $ledgerType)
            ->orderBy('id')
            ->value('id');
    }

    protected function ledgerIdByNames(int $businessId, array $names): ?int
    {
        foreach ($names as $name) {
            $ledgerId = AccountLedger::query()
                ->where('business_id', $businessId)
                ->where('name', $name)
                ->orderBy('id')
                ->value('id');

            if ($ledgerId) {
                return (int) $ledgerId;
            }
        }

        return null;
    }

    protected function invoiceTaxableAmount(Invoice $invoice): float
    {
        $taxableAmount = round((float) $invoice->items->sum('taxable_value'), 2);

        if ($taxableAmount > 0) {
            return $taxableAmount;
        }

        return round(
            max(
                0,
                (float) ($invoice->grand_total ?? 0)
                    - (float) ($invoice->tax_total ?? 0)
                    - (float) ($invoice->round_off ?? 0)
            ),
            2,
        );
    }

    protected function invoiceGstPercent(Invoice $invoice): float
    {
        $taxableAmount = $this->invoiceTaxableAmount($invoice);
        $gstAmount = round((float) ($invoice->tax_total ?? 0), 2);

        if ($taxableAmount <= 0 || $gstAmount <= 0) {
            return 0.0;
        }

        return round(($gstAmount / $taxableAmount) * 100, 2);
    }

    protected function invoiceNarration(Invoice $invoice): string
    {
        $note = 'Auto-created from tax invoice ' . ($invoice->document_no ?: $invoice->id);
        $advanceApplied = round((float) ($invoice->advance_applied_amount ?? 0), 2);

        if ($advanceApplied > 0) {
            $note .= ' | Advance adjusted: ' . number_format($advanceApplied, 2, '.', '');
        }

        return $note;
    }
}
