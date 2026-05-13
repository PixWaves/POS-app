<?php

namespace App\Support;

use App\Models\AccountLedger;
use App\Models\Invoice;
use App\Models\InvoicePayment;

trait InvoicePaymentSupport
{
    protected function invoicePaymentsQuery(Invoice $invoice)
    {
        return InvoicePayment::query()
            ->where('business_id', (int) $invoice->business_id)
            ->where('invoice_id', (int) $invoice->id);
    }

    protected function ensureLegacyInvoicePaymentRow(Invoice $invoice): void
    {
        if ((float) ($invoice->paid_amount ?? 0) <= 0) {
            return;
        }

        if ($this->invoicePaymentsQuery($invoice)->exists()) {
            return;
        }

        $paymentMode = strtoupper(trim((string) $invoice->payment_mode));
        if ($paymentMode === '' || $paymentMode === 'CREDIT') {
            return;
        }

        InvoicePayment::create([
            'business_id' => $invoice->business_id,
            'branch_id' => $invoice->branch_id,
            'invoice_id' => $invoice->id,
            'customer_id' => $invoice->customer_id,
            'dealer_id' => $invoice->dealer_id,
            'payment_date' => $invoice->document_date ?: now()->toDateString(),
            'amount' => round((float) $invoice->paid_amount, 2),
            'payment_mode' => $paymentMode,
            'payment_account_id' => $this->resolveInvoiceCollectionAccountId((int) $invoice->business_id, $paymentMode),
            'reference_number' => $invoice->document_no,
            'notes' => 'Legacy payment backfilled from invoice record.',
            'source' => 'legacy',
            'created_by' => $invoice->created_by,
        ]);
    }

    protected function syncInitialInvoicePayment(Invoice $invoice, float $requestedInitialPaid): void
    {
        $paymentMode = strtoupper(trim((string) $invoice->payment_mode));
        $grandTotal = round((float) ($invoice->grand_total ?? 0), 2);

        $manualPaid = round(
            (float) $this->invoicePaymentsQuery($invoice)
                ->whereNotIn('source', ['invoice', 'legacy'])
                ->sum('amount'),
            2,
        );

        if ($manualPaid > $grandTotal) {
            throw new \RuntimeException('Collected payment is greater than invoice total. Please adjust payment entries first.');
        }

        $allowedInitialPaid = max(0, round($grandTotal - $manualPaid, 2));
        $initialPaid = $paymentMode === 'CREDIT'
            ? 0
            : min(max(0, round($requestedInitialPaid, 2)), $allowedInitialPaid);

        $initialQuery = $this->invoicePaymentsQuery($invoice)->whereIn('source', ['invoice', 'legacy']);

        if ($initialPaid > 0 && $paymentMode !== '') {
            $initialPayment = $initialQuery->first() ?: new InvoicePayment([
                'business_id' => $invoice->business_id,
                'invoice_id' => $invoice->id,
                'source' => 'invoice',
            ]);

            $initialPayment->branch_id = $invoice->branch_id;
            $initialPayment->customer_id = $invoice->customer_id;
            $initialPayment->dealer_id = $invoice->dealer_id;
            $initialPayment->payment_date = $invoice->document_date ?: now()->toDateString();
            $initialPayment->amount = $initialPaid;
            $initialPayment->payment_mode = $paymentMode;
            $initialPayment->payment_account_id = $this->resolveInvoiceCollectionAccountId((int) $invoice->business_id, $paymentMode);
            $initialPayment->reference_number = $invoice->document_no;
            $initialPayment->notes = 'Initial collection recorded from invoice.';
            $initialPayment->source = 'invoice';
            $initialPayment->created_by = $invoice->created_by ?: auth()->id();
            $initialPayment->save();
        } else {
            $initialQuery->delete();
        }

        $this->syncInvoicePaymentRelations($invoice);
        $this->recalculateInvoiceCollections($invoice);
    }

    protected function syncInvoicePaymentRelations(Invoice $invoice): void
    {
        $this->invoicePaymentsQuery($invoice)->update([
            'branch_id' => $invoice->branch_id,
            'customer_id' => $invoice->customer_id,
            'dealer_id' => $invoice->dealer_id,
            'reference_number' => $invoice->document_no,
        ]);
    }

    protected function recalculateInvoiceCollections(Invoice $invoice): void
    {
        $this->ensureLegacyInvoicePaymentRow($invoice);

        $paidAmount = round((float) $this->invoicePaymentsQuery($invoice)->sum('amount'), 2);
        $grandTotal = round((float) ($invoice->grand_total ?? 0), 2);
        $pendingAmount = round(max(0, $grandTotal - $paidAmount), 2);

        $invoice->paid_amount = $paidAmount;
        $invoice->pending_amount = $pendingAmount;
        $invoice->payment_status = $this->resolveInvoicePaymentStatus($paidAmount, $pendingAmount);
        $invoice->save();
    }

    protected function resolveInvoicePaymentStatus(float $paidAmount, float $pendingAmount): string
    {
        if ($paidAmount <= 0) {
            return 'unpaid';
        }

        if ($pendingAmount <= 0) {
            return 'paid';
        }

        return 'partial';
    }

    protected function resolveInvoiceCollectionAccountId(int $businessId, ?string $paymentMode): ?int
    {
        $ledgerType = match (strtoupper(trim((string) $paymentMode))) {
            'CASH' => 'cash',
            'UPI' => 'upi',
            'BANK', 'ONLINE', 'CARD', 'CHEQUE' => 'bank',
            default => null,
        };

        if (!$ledgerType) {
            return null;
        }

        AccountLedger::ensureDefaultFinanceLedgers($businessId);

        return AccountLedger::query()
            ->where('business_id', $businessId)
            ->where('status', 1)
            ->where('ledger_type', $ledgerType)
            ->orderBy('id')
            ->value('id');
    }
}
