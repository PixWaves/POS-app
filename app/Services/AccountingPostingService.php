<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountLedger;
use App\Models\AccountingTransaction;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Voucher;
use App\Support\InvoiceTaxSplit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AccountingPostingService
{
    public function __construct(protected AccountingService $accountingService)
    {
    }

    public function postVoucher(Voucher $voucher): AccountingTransaction
    {
        $voucher->loadMissing(['ledger', 'paymentAccount', 'counterpartyLedger', 'secondaryLedger', 'branch']);

        $businessId = (int) $voucher->business_id;
        $this->accountingService->ensureBusinessSetup($businessId);

        $mainAccount = $this->requiredAccountFromLedger($voucher->ledger, 'ledger_id');
        $paymentAccount = $this->accountingService->accountForLedger($voucher->paymentAccount);
        $counterpartyAccount = $this->accountingService->accountForLedger($voucher->counterpartyLedger);
        $secondaryAccount = $this->accountingService->accountForLedger($voucher->secondaryLedger);

        $category = $voucher->voucher_category ?: $this->legacyVoucherCategory($voucher);
        $lines = [];

        $amount = round((float) $voucher->amount, 2);
        $gstAmount = round((float) $voucher->effective_gst_amount, 2);
        $taxableAmount = round((float) $voucher->effective_taxable_amount, 2);
        $tdsAmount = round((float) $voucher->effective_tds_amount, 2);
        $netAmount = round(max(0, $amount - $tdsAmount), 2);

        if ($category === 'loan_repayment') {
            $paymentAccount = $paymentAccount ?: $this->requiredPaymentAccount($businessId, $voucher->payment_mode, 'payment_account_id');
            $principalAmount = round((float) ($voucher->principal_amount ?? 0), 2);
            $interestAmount = round((float) ($voucher->interest_amount ?? 0), 2);

            if ($principalAmount <= 0 && $interestAmount <= 0) {
                $principalAmount = $amount;
            }

            if ($principalAmount <= 0) {
                $principalAmount = round(max(0, $amount - $interestAmount), 2);
            }

            if ($interestAmount > 0 && !$secondaryAccount) {
                $secondaryAccount = $this->findFirstAccountByNames($businessId, ['Interest Expense'], Account::TYPE_EXPENSE);
            }

            if (round($principalAmount + $interestAmount, 2) !== $amount) {
                throw ValidationException::withMessages([
                    'amount' => ['Principal amount plus interest amount must equal the total voucher amount.'],
                ]);
            }

            $lines[] = $this->debitLine($mainAccount, $principalAmount, 'Loan principal repayment');

            if ($interestAmount > 0) {
                if (!$secondaryAccount) {
                    throw ValidationException::withMessages([
                        'secondary_ledger_id' => ['Interest expense account is required for loan repayment split.'],
                    ]);
                }

                $lines[] = $this->debitLine($secondaryAccount, $interestAmount, 'Loan interest expense');
            }

            $lines[] = $this->creditLine($paymentAccount, $amount, 'Loan repayment through payment account');
        } else {
            $counterpartyAccount = $this->resolveVoucherCounterpartyAccount($voucher, $mainAccount, $paymentAccount, $counterpartyAccount);

            if (in_array($mainAccount->type, [Account::TYPE_INCOME, Account::TYPE_LIABILITY, Account::TYPE_EQUITY], true)) {
                $lines[] = $this->debitLine($counterpartyAccount, $netAmount, 'Counterparty debit');

                if ($tdsAmount > 0 && $mainAccount->type === Account::TYPE_INCOME) {
                    $lines[] = $this->debitLine(
                        $this->findFirstAccountByNames($businessId, ['TDS Receivable'], Account::TYPE_ASSET),
                        $tdsAmount,
                        'TDS receivable on income',
                    );
                }

                if ($mainAccount->type === Account::TYPE_INCOME) {
                    $incomeCredit = $gstAmount > 0 ? $taxableAmount : $amount;
                    $lines[] = $this->creditLine($mainAccount, $incomeCredit, 'Income credit');

                    if ($gstAmount > 0) {
                        $lines[] = $this->creditLine(
                            $this->findFirstAccountByNames($businessId, ['GST Output Payable'], Account::TYPE_LIABILITY),
                            $gstAmount,
                            'GST output payable',
                        );
                    }
                } else {
                    $lines[] = $this->creditLine($mainAccount, $amount, 'Liability/Equity credit');
                }
            } else {
                $debitAmount = $gstAmount > 0 ? $taxableAmount : $amount;
                $lines[] = $this->debitLine($mainAccount, $debitAmount, 'Primary debit entry');

                if ($gstAmount > 0) {
                    $lines[] = $this->debitLine(
                        $this->findFirstAccountByNames($businessId, ['GST Input Credit'], Account::TYPE_ASSET),
                        $gstAmount,
                        'GST input credit',
                    );
                }

                $lines[] = $this->creditLine($counterpartyAccount, $netAmount, 'Counterparty credit');

                if ($tdsAmount > 0 && $mainAccount->type === Account::TYPE_EXPENSE) {
                    $lines[] = $this->creditLine(
                        $this->findFirstAccountByNames($businessId, ['TDS Payable'], Account::TYPE_LIABILITY),
                        $tdsAmount,
                        'TDS payable on expense',
                    );
                }
            }
        }

        return $this->accountingService->upsertTransaction([
            'business_id' => $businessId,
            'branch_id' => $voucher->branch_id,
            'voucher_no' => $voucher->voucher_no,
            'date' => optional($voucher->voucher_date)->format('Y-m-d') ?: now()->toDateString(),
            'description' => $voucher->narration ?: ($voucher->party_name ?: 'Voucher entry'),
            'voucher_type' => $category,
            'reference_no' => $voucher->reference_number,
            'source_type' => 'voucher',
            'source_id' => (int) $voucher->id,
            'created_by' => $voucher->created_by,
        ], $this->collapseLines($lines));
    }

    public function postInvoice(Invoice $invoice): AccountingTransaction
    {
        $invoice->loadMissing(['items.product', 'branch']);

        $businessId = (int) $invoice->business_id;
        $this->accountingService->ensureBusinessSetup($businessId);

        $receivableAccount = $this->findFirstAccountByNames($businessId, ['Trade Receivables'], Account::TYPE_ASSET);
        $tdsReceivableAccount = $this->findFirstAccountByNames($businessId, ['TDS Receivable'], Account::TYPE_ASSET);
        $customerAdvanceAccount = $this->findFirstAccountByNames($businessId, ['Customer Advance / Deposit'], Account::TYPE_LIABILITY);
        $gstOutputAccount = $this->findFirstAccountByNames($businessId, ['GST Output Payable', 'IGST Output Payable'], Account::TYPE_LIABILITY);
        $defaultSalesAccount = $this->findFirstAccountByNames($businessId, ['Sales Income', 'Direct Income', 'Sales'], Account::TYPE_INCOME);
        $defaultInventoryAccount = $this->findFirstAccountByNames($businessId, ['Inventory / Stock', 'Inventory Asset'], Account::TYPE_ASSET);
        $defaultCogsAccount = $this->findFirstAccountByNames($businessId, ['Cost of Goods Sold'], Account::TYPE_EXPENSE);

        $lines = [];
        $grandTotal = round((float) ($invoice->grand_total ?? 0), 2);
        $tdsAmount = round((float) ($invoice->tds_amount ?? 0), 2);
        $advanceAppliedAmount = round((float) ($invoice->advance_applied_amount ?? 0), 2);
        $invoiceReceivable = round(max(0, $grandTotal - $tdsAmount - $advanceAppliedAmount), 2);

        if ($invoiceReceivable > 0) {
            $lines[] = $this->debitLine($receivableAccount, $invoiceReceivable, 'Invoice receivable');
        }

        if ($tdsAmount > 0) {
            $lines[] = $this->debitLine($tdsReceivableAccount, $tdsAmount, 'TDS receivable from invoice');
        }

        if ($advanceAppliedAmount > 0) {
            $lines[] = $this->debitLine($customerAdvanceAccount, $advanceAppliedAmount, 'Customer advance adjusted');
        }

        $salesCredits = [];
        $inventoryCredits = [];
        $cogsTotal = 0.0;
        $itemTax = round((float) $invoice->items->sum('tax_amount'), 2);
        $chargesTax = round((float) ($invoice->additional_charges_tax ?? 0), 2);
        $headerTax = round((float) ($invoice->tax_total ?? 0), 2);
        $gstTotal = max($headerTax, round($itemTax + $chargesTax, 2));

        foreach ($invoice->items as $item) {
            $taxableValue = round((float) ($item->taxable_value ?? 0), 2);

            $product = $item->product;
            $salesAccount = $defaultSalesAccount;
            $inventoryAccount = $defaultInventoryAccount;

            if ($product) {
                if ($product->sales_account_id) {
                    $salesLedger = AccountLedger::query()->find($product->sales_account_id);
                    $salesAccount = $this->accountingService->accountForLedger($salesLedger) ?: $salesAccount;
                }

                if ($product->inventory_account_id) {
                    $inventoryLedger = AccountLedger::query()->find($product->inventory_account_id);
                    $inventoryAccount = $this->accountingService->accountForLedger($inventoryLedger) ?: $inventoryAccount;
                }
            }

            $salesCredits[$salesAccount->id] = [
                'account' => $salesAccount,
                'amount' => round(($salesCredits[$salesAccount->id]['amount'] ?? 0) + $taxableValue, 2),
            ];

            $qty = round((float) ($item->qty ?? 0), 2);
            $unitCost = round((float) ($product?->purchase_price ?? 0), 2);
            $cogsAmount = ($product && (int) ($product->track_inventory ?? 0))
                ? round($qty * $unitCost, 2)
                : 0;

            if ($cogsAmount > 0) {
                $inventoryCredits[$inventoryAccount->id] = [
                    'account' => $inventoryAccount,
                    'amount' => round(($inventoryCredits[$inventoryAccount->id]['amount'] ?? 0) + $cogsAmount, 2),
                ];
                $cogsTotal += $cogsAmount;
            }
        }

        $salesCreditTotal = 0.0;
        foreach ($salesCredits as $row) {
            $salesCreditTotal += $row['amount'];
        }

        $residualCredit = round($grandTotal - $tdsAmount - $gstTotal - $salesCreditTotal, 2);
        if ($residualCredit !== 0.0) {
            $salesCredits[$defaultSalesAccount->id] = [
                'account' => $defaultSalesAccount,
                'amount' => round(($salesCredits[$defaultSalesAccount->id]['amount'] ?? 0) + $residualCredit, 2),
            ];
        }

        foreach ($salesCredits as $row) {
            if ($row['amount'] > 0) {
                $lines[] = $this->creditLine($row['account'], $row['amount'], 'Invoice sales income');
            }
        }

        if ($gstTotal > 0) {
            foreach ($this->invoiceOutputTaxLines($businessId, $invoice, $gstTotal, $gstOutputAccount) as $taxLine) {
                $lines[] = $taxLine;
            }
        }

        if ($cogsTotal > 0) {
            $lines[] = $this->debitLine($defaultCogsAccount, $cogsTotal, 'Cost of goods sold');

            foreach ($inventoryCredits as $row) {
                if ($row['amount'] > 0) {
                    $lines[] = $this->creditLine($row['account'], $row['amount'], 'Inventory reduction on sale');
                }
            }
        }

        return $this->accountingService->upsertTransaction([
            'business_id' => $businessId,
            'branch_id' => $invoice->branch_id,
            'voucher_no' => $invoice->document_no,
            'date' => optional($invoice->document_date)->format('Y-m-d') ?: now()->toDateString(),
            'description' => 'Tax invoice ' . ($invoice->document_no ?: $invoice->id),
            'voucher_type' => 'tax_invoice',
            'reference_no' => $invoice->document_no,
            'source_type' => 'invoice',
            'source_id' => (int) $invoice->id,
            'created_by' => $invoice->created_by,
        ], $this->collapseLines($lines));
    }

    public function postInvoicePayment(InvoicePayment $payment): AccountingTransaction
    {
        $payment->loadMissing(['invoice', 'paymentAccount', 'branch']);

        if (!$payment->invoice) {
            throw ValidationException::withMessages([
                'invoice_id' => ['Invoice payment must belong to an invoice.'],
            ]);
        }

        $businessId = (int) $payment->business_id;
        $this->accountingService->ensureBusinessSetup($businessId);

        $collectionAccount = $this->accountingService->accountForLedger($payment->paymentAccount)
            ?: $this->requiredPaymentAccount($businessId, $payment->payment_mode, 'payment_mode');
        $receivableAccount = $this->findFirstAccountByNames($businessId, ['Trade Receivables'], Account::TYPE_ASSET);

        return $this->accountingService->upsertTransaction([
            'business_id' => $businessId,
            'branch_id' => $payment->branch_id,
            'voucher_no' => $payment->invoice?->document_no,
            'date' => optional($payment->payment_date)->format('Y-m-d') ?: now()->toDateString(),
            'description' => 'Invoice payment collection for ' . ($payment->invoice?->document_no ?: $payment->invoice_id),
            'voucher_type' => 'invoice_collection',
            'reference_no' => $payment->reference_number ?: $payment->invoice?->document_no,
            'source_type' => 'invoice_payment',
            'source_id' => (int) $payment->id,
            'created_by' => $payment->created_by,
        ], $this->collapseLines([
            $this->debitLine($collectionAccount, round((float) $payment->amount, 2), 'Collection received'),
            $this->creditLine($receivableAccount, round((float) $payment->amount, 2), 'Receivable reduced'),
        ]));
    }

    public function deleteInvoicePayment(InvoicePayment $payment): void
    {
        $this->accountingService->deleteTransactionForSource((int) $payment->business_id, 'invoice_payment', (int) $payment->id);
    }

    public function deleteVoucher(Voucher $voucher): void
    {
        $this->accountingService->deleteTransactionForSource((int) $voucher->business_id, 'voucher', (int) $voucher->id);
    }

    public function refreshInvoicePostings(int $businessId, ?int $branchId = null): void
    {
        $this->accountingService->ensureBusinessSetup($businessId);

        Invoice::query()
            ->where('business_id', $businessId)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('id')
            ->chunkById(50, function ($invoices) {
                foreach ($invoices as $invoice) {
                    $this->postInvoice($invoice);
                }
            });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function invoiceOutputTaxLines(int $businessId, Invoice $invoice, float $gstTotal, Account $fallbackAccount): array
    {
        $split = InvoiceTaxSplit::split($gstTotal, $invoice->tax_label);
        $lines = [];

        if ($split['igst'] > 0) {
            $account = $this->accountingService->accountByName($businessId, 'IGST Output Payable', Account::TYPE_LIABILITY)
                ?: $fallbackAccount;
            $lines[] = $this->creditLine($account, $split['igst'], 'Invoice IGST output payable');
        }

        if ($split['cgst'] > 0) {
            $account = $this->accountingService->accountByName($businessId, 'CGST Output Payable', Account::TYPE_LIABILITY)
                ?: $fallbackAccount;
            $lines[] = $this->creditLine($account, $split['cgst'], 'Invoice CGST output payable');
        }

        if ($split['sgst'] > 0) {
            $account = $this->accountingService->accountByName($businessId, 'SGST Output Payable', Account::TYPE_LIABILITY)
                ?: $fallbackAccount;
            $lines[] = $this->creditLine($account, $split['sgst'], 'Invoice SGST output payable');
        }

        if ($lines === [] && $gstTotal > 0) {
            $lines[] = $this->creditLine($fallbackAccount, $gstTotal, 'Invoice tax output payable');
        }

        return $lines;
    }

    public function backfillExistingData(?int $businessId = null): void
    {
        $businessIds = collect();

        if ($businessId) {
            $businessIds->push($businessId);
        } elseif (Schema::hasTable('businesses')) {
            $businessIds = DB::table('businesses')->pluck('id');
        }

        $businessIds->filter()->unique()->each(function ($id) {
            $id = (int) $id;
            $this->accountingService->ensureBusinessSetup($id);

            Voucher::query()
                ->where('business_id', $id)
                ->orderBy('id')
                ->chunkById(100, function ($vouchers) {
                    foreach ($vouchers as $voucher) {
                        $this->postVoucher($voucher);
                    }
                });

            Invoice::query()
                ->where('business_id', $id)
                ->orderBy('id')
                ->chunkById(50, function ($invoices) {
                    foreach ($invoices as $invoice) {
                        $this->ensureLegacyInvoicePaymentRow($invoice);
                        $this->postInvoice($invoice);
                    }
                });

            InvoicePayment::query()
                ->where('business_id', $id)
                ->orderBy('id')
                ->chunkById(100, function ($payments) {
                    foreach ($payments as $payment) {
                        $this->postInvoicePayment($payment);
                    }
                });
        });
    }

    protected function resolveVoucherCounterpartyAccount(
        Voucher $voucher,
        Account $mainAccount,
        ?Account $paymentAccount,
        ?Account $counterpartyAccount
    ): Account {
        $businessId = (int) $voucher->business_id;
        $category = $voucher->voucher_category ?: $this->legacyVoucherCategory($voucher);

        return match ($category) {
            'credit_sale' => $counterpartyAccount ?: $this->findFirstAccountByNames($businessId, ['Trade Receivables'], Account::TYPE_ASSET),
            'salary_payable' => $counterpartyAccount ?: $this->findFirstAccountByNames($businessId, ['Salary Payable'], Account::TYPE_LIABILITY),
            'inventory_purchase' => $paymentAccount ?: ($counterpartyAccount ?: $this->findFirstAccountByNames($businessId, ['Supplier Payable'], Account::TYPE_LIABILITY)),
            default => $paymentAccount ?: $counterpartyAccount ?: $this->fallbackCounterpartyAccount($businessId, $mainAccount),
        };
    }

    protected function fallbackCounterpartyAccount(int $businessId, Account $mainAccount): Account
    {
        return match ($mainAccount->type) {
            Account::TYPE_INCOME => $this->findFirstAccountByNames($businessId, ['Trade Receivables'], Account::TYPE_ASSET),
            Account::TYPE_EXPENSE => $this->findFirstAccountByNames($businessId, ['Supplier Payable'], Account::TYPE_LIABILITY),
            Account::TYPE_ASSET => $this->findFirstAccountByNames($businessId, ['Cash In Hand'], Account::TYPE_ASSET),
            Account::TYPE_LIABILITY, Account::TYPE_EQUITY => $this->findFirstAccountByNames($businessId, ['Cash In Hand'], Account::TYPE_ASSET),
            default => throw ValidationException::withMessages([
                'account' => ['Unable to determine counterparty account.'],
            ]),
        };
    }

    protected function requiredAccountFromLedger(?AccountLedger $ledger, string $field): Account
    {
        $account = $this->accountingService->accountForLedger($ledger);

        if ($account) {
            return $account;
        }

        throw ValidationException::withMessages([
            $field => ['A valid account ledger is required.'],
        ]);
    }

    protected function requiredPaymentAccount(int $businessId, ?string $mode, string $field): Account
    {
        $account = match (strtolower(trim((string) $mode))) {
            'cash' => $this->findFirstAccountByNames($businessId, ['Cash In Hand'], Account::TYPE_ASSET),
            'bank', 'online', 'card', 'cheque' => $this->findFirstAccountByNames($businessId, ['Bank Account'], Account::TYPE_ASSET),
            'upi' => $this->findFirstAccountByNames($businessId, ['UPI Account'], Account::TYPE_ASSET),
            default => null,
        };

        if ($account) {
            return $account;
        }

        throw ValidationException::withMessages([
            $field => ['A cash, bank, or UPI account is required for this voucher type.'],
        ]);
    }

    protected function findFirstAccountByNames(int $businessId, array $names, ?string $type = null): Account
    {
        foreach ($names as $name) {
            $account = $this->accountingService->accountByName($businessId, $name, $type);

            if ($account) {
                return $account;
            }
        }

        throw ValidationException::withMessages([
            'account' => ['Required accounting account is missing: ' . implode(', ', $names)],
        ]);
    }

    protected function legacyVoucherCategory(Voucher $voucher): string
    {
        return $voucher->type === Account::TYPE_INCOME ? 'income_voucher' : 'expense_voucher';
    }

    protected function ensureLegacyInvoicePaymentRow(Invoice $invoice): void
    {
        if ((float) ($invoice->paid_amount ?? 0) <= 0) {
            return;
        }

        if (InvoicePayment::query()
            ->where('business_id', $invoice->business_id)
            ->where('invoice_id', $invoice->id)
            ->exists()) {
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
            'payment_account_id' => AccountLedger::query()
                ->where('business_id', $invoice->business_id)
                ->when(
                    $paymentMode === 'CASH',
                    fn ($query) => $query->where('ledger_type', 'cash'),
                    fn ($query) => $query->where('ledger_type', $paymentMode === 'UPI' ? 'upi' : 'bank'),
                )
                ->value('id'),
            'reference_number' => $invoice->document_no,
            'notes' => 'Legacy payment backfilled from invoice record.',
            'source' => 'legacy',
            'created_by' => $invoice->created_by,
        ]);
    }

    protected function debitLine(Account $account, float $amount, ?string $narration = null): array
    {
        return [
            'account_id' => (int) $account->id,
            'debit' => round($amount, 2),
            'credit' => 0,
            'narration' => $narration,
        ];
    }

    protected function creditLine(Account $account, float $amount, ?string $narration = null): array
    {
        return [
            'account_id' => (int) $account->id,
            'debit' => 0,
            'credit' => round($amount, 2),
            'narration' => $narration,
        ];
    }

    protected function collapseLines(array $lines): array
    {
        return collect($lines)
            ->filter(fn (array $line) => round((float) ($line['debit'] ?? 0), 2) > 0 || round((float) ($line['credit'] ?? 0), 2) > 0)
            ->groupBy('account_id')
            ->map(function (Collection $group, int $accountId) {
                $debit = round((float) $group->sum('debit'), 2);
                $credit = round((float) $group->sum('credit'), 2);
                $narration = $group->pluck('narration')->filter()->implode('; ');

                if ($debit > 0 && $credit > 0) {
                    if ($debit > $credit) {
                        $debit = round($debit - $credit, 2);
                        $credit = 0;
                    } elseif ($credit > $debit) {
                        $credit = round($credit - $debit, 2);
                        $debit = 0;
                    } else {
                        $debit = 0;
                        $credit = 0;
                    }
                }

                return [
                    'account_id' => $accountId,
                    'debit' => $debit,
                    'credit' => $credit,
                    'narration' => $narration ?: null,
                ];
            })
            ->filter(fn (array $line) => $line['debit'] > 0 || $line['credit'] > 0)
            ->values()
            ->all();
    }
}
