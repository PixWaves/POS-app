<?php

namespace App\Support;

use App\Models\AccountLedger;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\AccountingPostingService;
use Illuminate\Support\Facades\Schema;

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

        $payment = InvoicePayment::create([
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

        app(AccountingPostingService::class)->postInvoicePayment($payment->fresh(['invoice', 'paymentAccount', 'branch']));
    }

    protected function syncInitialInvoicePayment(Invoice $invoice, float $requestedInitialPaid): void
    {
        $paymentMode = strtoupper(trim((string) $invoice->payment_mode));
        $grandTotal = round((float) ($invoice->grand_total ?? 0), 2);
        $advanceAppliedAmount = round((float) ($invoice->advance_applied_amount ?? 0), 2);
        $tdsAmount = Schema::hasColumn('invoices', 'tds_amount')
            ? round((float) ($invoice->tds_amount ?? 0), 2)
            : 0.0;
        $collectibleAmount = round(max(0, $grandTotal - $advanceAppliedAmount - $tdsAmount), 2);

        $manualPaid = round(
            (float) $this->invoicePaymentsQuery($invoice)
                ->whereNotIn('source', ['invoice', 'legacy'])
                ->sum('amount'),
            2,
        );

        if ($manualPaid > $collectibleAmount) {
            throw new \RuntimeException('Collected payment is greater than invoice total. Please adjust payment entries first.');
        }

        $allowedInitialPaid = max(0, round($collectibleAmount - $manualPaid, 2));
        $initialPaid = $paymentMode === 'CREDIT'
            ? 0
            : min(max(0, round($requestedInitialPaid, 2)), $allowedInitialPaid);

        $initialQuery = $this->invoicePaymentsQuery($invoice)->whereIn('source', ['invoice', 'legacy']);

        $deletedInitialPaymentIds = [];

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
            app(AccountingPostingService::class)->postInvoicePayment($initialPayment->fresh(['invoice', 'paymentAccount', 'branch']));
        } else {
            $deletedInitialPaymentIds = $initialQuery->pluck('id')->map(fn ($id) => (int) $id)->all();
            $initialQuery->delete();
        }

        $this->syncInvoicePaymentRelations($invoice);
        $this->recalculateInvoiceCollections($invoice);
        $this->syncInvoicePaymentJournals($invoice);

        foreach ($deletedInitialPaymentIds as $paymentId) {
            app(AccountingPostingService::class)->deleteInvoicePayment(new InvoicePayment([
                'id' => $paymentId,
                'business_id' => $invoice->business_id,
            ]));
        }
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
        $tdsAmount = Schema::hasColumn('invoices', 'tds_amount')
            ? round((float) ($invoice->tds_amount ?? 0), 2)
            : 0.0;
        $advanceAppliedAmount = Schema::hasColumn('invoices', 'advance_applied_amount')
            ? round((float) ($invoice->advance_applied_amount ?? 0), 2)
            : 0.0;
        $pendingAmount = round(max(0, $grandTotal - $paidAmount - $tdsAmount - $advanceAppliedAmount), 2);
        $settledAmount = round($paidAmount + $advanceAppliedAmount, 2);

        $invoice->paid_amount = $paidAmount;
        $invoice->pending_amount = $pendingAmount;
        $invoice->payment_status = $this->resolveInvoicePaymentStatus($settledAmount, $pendingAmount);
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

    protected function syncInvoicePaymentJournals(Invoice $invoice): void
    {
        $invoice->loadMissing('payments.paymentAccount');

        foreach ($this->invoicePaymentsQuery($invoice)->with(['invoice', 'paymentAccount', 'branch'])->get() as $payment) {
            app(AccountingPostingService::class)->postInvoicePayment($payment);
        }
    }
}
