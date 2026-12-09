<?php

namespace App\Http\Controllers\Admin;

use App\Exports\VoucherReportExport;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\Voucher;
use App\Services\AccountingPostingService;
use App\Services\AccountingService;
use App\Support\InvoiceTaxSplit;
use App\Support\RoleBranchSupport;
use App\Support\VoucherFinanceSupport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoucherReportController extends Controller
{
    use RoleBranchSupport;
    use VoucherFinanceSupport;

    public function __construct(
        protected AccountingService $accountingService,
        protected AccountingPostingService $accountingPostingService,
    ) {
    }

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function filteredVoucherQuery(Request $request)
    {
        $query = Voucher::query()
            ->with(['ledger', 'paymentAccount', 'counterpartyLedger', 'secondaryLedger', 'creator', 'branch'])
            ->where('business_id', $this->businessId());

        if (Schema::hasColumn('vouchers', 'source_type')) {
            $query->where(function ($nested) {
                $nested->whereNull('source_type')
                    ->orWhere('source_type', '!=', 'invoice');
            });
        }

        $activeBranchId = $this->activeBranchId($request);
        if ($this->branchRestrictedRole() && $activeBranchId) {
            $query->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('voucher_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('voucher_date', '<=', $request->to_date);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('payment_mode')) {
            $this->applyPaymentModeFilter($query, (string) $request->payment_mode);
        }

        if ($request->filled('ledger_id')) {
            $query->where('ledger_id', $request->ledger_id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($nested) use ($search) {
                $nested->where('voucher_no', 'like', "%{$search}%")
                    ->orWhere('party_name', 'like', "%{$search}%")
                    ->orWhere('receiver_gstin', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('narration', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    protected function filteredInvoiceQuery(Request $request)
    {
        $query = Invoice::query()
            ->with(['branch', 'creator'])
            ->withSum('items as items_taxable_sum', 'taxable_value')
            ->withSum('items as items_tax_amount_sum', 'tax_amount')
            ->where('business_id', $this->businessId());

        $activeBranchId = $this->activeBranchId($request);
        if ($this->branchRestrictedRole() && $activeBranchId) {
            $query->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('document_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('document_date', '<=', $request->to_date);
        }

        if ($request->filled('type') && $request->type !== 'income') {
            $query->whereRaw('1 = 0');
        }

        if ($request->filled('payment_mode')) {
            $query->where(function ($nested) use ($request) {
                match ($request->payment_mode) {
                    'cash' => $nested->where('payment_mode', 'CASH'),
                    'online' => $nested->whereIn('payment_mode', ['UPI', 'BANK', 'ONLINE', 'CARD', 'CHEQUE', 'CREDIT']),
                    'upi' => $nested->where('payment_mode', 'UPI'),
                    'bank' => $nested->whereIn('payment_mode', ['BANK', 'ONLINE', 'CARD', 'CHEQUE', 'CREDIT']),
                    default => null,
                };
            });
        }

        if ($request->filled('ledger_id')) {
            $query->whereRaw('1 = 0');
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($nested) use ($search) {
                $nested->where('document_no', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('customer_gstin', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        return view('admin.vouchers.report', $this->reportData($request, true));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = $this->reportData($request, false)['rows'];

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Date',
                'Source',
                'Reference No',
                'Branch',
                'Type',
                'Category',
                'Ledger',
                'Payment Account',
                'Party Name',
                'Receiver GSTIN',
                'Taxable Amount',
                'GST %',
                'GST Amount',
                'TDS %',
                'TDS Amount',
                'Net After TDS',
                'Amount',
                'Payment Mode',
                'Reference Number',
                'Created By',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    optional($row->entry_date)->format('Y-m-d'),
                    $row->entry_source_label,
                    $row->voucher_no,
                    $row->branch_name,
                    ucfirst($row->type),
                    $row->category_label,
                    $row->ledger_name,
                    $row->payment_account_name,
                    $row->party_name,
                    $row->receiver_gstin,
                    number_format((float) $row->effective_taxable_amount, 2, '.', ''),
                    number_format((float) $row->effective_gst_percent, 2, '.', ''),
                    number_format((float) $row->effective_gst_amount, 2, '.', ''),
                    number_format((float) ($row->effective_tds_percent ?? 0), 2, '.', ''),
                    number_format((float) ($row->effective_tds_amount ?? 0), 2, '.', ''),
                    number_format(max(0, (float) $row->amount - (float) ($row->effective_tds_amount ?? 0)), 2, '.', ''),
                    number_format((float) $row->amount, 2, '.', ''),
                    strtoupper((string) $row->payment_mode),
                    $row->reference_number,
                    $row->creator_name,
                ]);
            }

            fclose($handle);
        }, 'voucher-report.csv');
    }

    public function exportPdf(Request $request)
    {
        $data = $this->reportData($request, false);
        $pdf = Pdf::loadView('admin.vouchers.report-pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->download('voucher-report.pdf');
    }

    public function exportExcel(Request $request)
    {
        $rows = $this->reportData($request, false)['rows'];

        return Excel::download(
            new VoucherReportExport(collect($rows)),
            'voucher-report-' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    protected function reportData(Request $request, bool $paginate = true): array
    {
        $rows = $this->normalizedRows($request);
        $paginatedRows = $paginate ? $this->paginateRows($rows, $request) : $rows;
        $summary = $this->summaryFromRows($rows);
        $modeWise = $this->modeWiseSummary($rows);
        $typeWise = $this->typeWiseSummary($rows);
        $ledgerWise = $this->ledgerWiseSummary($rows);
        $partyWise = $this->partyWiseSummary($rows);
        $branchWise = $this->branchWiseSummary($rows);
        $ledgers = $this->voucherHeadLedgers();

        $branchesQuery = Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->orderBy('name');
        $activeBranchId = $this->activeBranchId($request);
        $isBranchRestricted = $this->branchRestrictedRole();
        if ($isBranchRestricted && $activeBranchId) {
            $branchesQuery->whereKey($activeBranchId);
        }
        $branches = $branchesQuery->get();
        $balanceBranchId = $isBranchRestricted ? $activeBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $balances = $this->paymentBalanceSnapshot($balanceBranchId);
        $this->accountingPostingService->refreshInvoicePostings($this->businessId(), $balanceBranchId);
        $statementSummary = $this->accountingService->statementSummary($this->businessId(), [
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
            'branch_id' => $balanceBranchId,
        ]);
        $tallyProfitAndLoss = $this->accountingService->tallyProfitAndLoss(
            $statementSummary['profit_and_loss'] ?? [],
        );
        $chartOfAccounts = $this->accountingService
            ->accountBalances($this->businessId(), $request->input('to_date') ?: now()->toDateString(), $balanceBranchId)
            ->groupBy('type');

        return [
            'rows' => $paginatedRows,
            'summary' => $summary,
            'balances' => $balances,
            'statementSummary' => $statementSummary,
            'tallyProfitAndLoss' => $tallyProfitAndLoss,
            'chartOfAccounts' => $chartOfAccounts,
            'modeWise' => $modeWise,
            'typeWise' => $typeWise,
            'ledgerWise' => $ledgerWise,
            'partyWise' => $partyWise,
            'branchWise' => $branchWise,
            'ledgers' => $ledgers,
            'branches' => $branches,
            'paymentAccounts' => $this->paymentAccounts(),
            'rolePrefix' => $this->rolePrefix(),
            'canManageVouchers' => in_array($this->rolePrefix(), ['admin', 'accounts', 'billing', 'store-manager', 'auditor'], true),
            'filters' => [
                'from_date' => $request->input('from_date'),
                'to_date' => $request->input('to_date'),
                'type' => $request->input('type'),
                'payment_mode' => $request->input('payment_mode'),
                'ledger_id' => $request->input('ledger_id'),
                'branch_id' => $isBranchRestricted ? $activeBranchId : $request->input('branch_id'),
                'search' => $request->input('search'),
            ],
            'activeBranchId' => $activeBranchId,
            'isBranchRestricted' => $isBranchRestricted,
        ];
    }

    protected function normalizedRows(Request $request): Collection
    {
        $voucherRows = $this->filteredVoucherQuery($request)
            ->latest('voucher_date')
            ->latest('id')
            ->get()
            ->map(function (Voucher $voucher) {
                return (object) [
                    'id' => (int) $voucher->id,
                    'entry_source' => 'voucher',
                    'entry_source_label' => 'Voucher',
                    'entry_date' => $voucher->voucher_date,
                    'voucher_date' => $voucher->voucher_date,
                    'voucher_no' => $voucher->voucher_no,
                    'branch_id' => $voucher->branch_id,
                    'branch_name' => optional($voucher->branch)->name ?: 'Unassigned',
                    'type' => $voucher->type,
                    'category_label' => $voucher->category_label,
                    'ledger_name' => optional($voucher->ledger)->name ?: '-',
                    'payment_account_name' => optional($voucher->paymentAccount)->name ?: strtoupper((string) $voucher->payment_mode),
                    'party_name' => $voucher->display_party_name,
                    'receiver_gstin' => $voucher->receiver_gstin ?: '-',
                    'payment_mode' => strtolower((string) $voucher->payment_mode),
                    'normalized_payment_mode' => $this->voucherPaymentTypeFromMode($voucher->payment_mode) ?: strtolower((string) $voucher->payment_mode),
                    'reference_number' => $voucher->reference_number ?: '-',
                    'effective_taxable_amount' => (float) $voucher->effective_taxable_amount,
                    'effective_gst_percent' => (float) $voucher->effective_gst_percent,
                    'effective_gst_amount' => (float) $voucher->effective_gst_amount,
                    'effective_tds_percent' => (float) $voucher->effective_tds_percent,
                    'effective_tds_amount' => (float) $voucher->effective_tds_amount,
                    'amount' => (float) $voucher->amount,
                    'creator_name' => optional($voucher->creator)->name ?: '-',
                ];
            });

        $invoiceRows = $this->filteredInvoiceQuery($request)
            ->latest('document_date')
            ->latest('id')
            ->get()
            ->map(function (Invoice $invoice) {
                $taxableAmount = round((float) ($invoice->items_taxable_sum ?? 0), 2);
                if ($taxableAmount <= 0) {
                    $taxableAmount = round(
                        max(
                            0,
                            (float) ($invoice->grand_total ?? 0)
                                - (float) ($invoice->tax_total ?? 0)
                                - (float) ($invoice->courier_charge ?? 0)
                                - (float) ($invoice->round_off ?? 0)
                        ),
                        2
                    );
                }

                $gstAmount = round((float) ($invoice->tax_total ?? $invoice->items_tax_amount_sum ?? 0), 2);
                $gstPercent = $taxableAmount > 0 && $gstAmount > 0
                    ? round(($gstAmount / $taxableAmount) * 100, 2)
                    : round((float) ($invoice->overall_tax_percent ?? 0), 2);

                return (object) [
                    'id' => (int) $invoice->id,
                    'entry_source' => 'invoice',
                    'entry_source_label' => 'Invoice',
                    'entry_date' => $invoice->document_date,
                    'voucher_date' => $invoice->document_date,
                    'voucher_no' => $invoice->document_no,
                    'branch_id' => $invoice->branch_id,
                    'branch_name' => optional($invoice->branch)->name ?: 'Unassigned',
                    'type' => 'income',
                    'category_label' => 'Tax Invoice',
                    'ledger_name' => 'Invoice Sales',
                    'payment_account_name' => strtoupper((string) ($invoice->payment_mode ?: '-')),
                    'party_name' => $invoice->customer_name ?: '-',
                    'receiver_gstin' => $invoice->customer_gstin ?: '-',
                    'payment_mode' => strtolower((string) ($invoice->payment_mode ?: '')),
                    'normalized_payment_mode' => $this->invoicePaymentTypeFromMode($invoice->payment_mode) ?: strtolower((string) ($invoice->payment_mode ?: '')),
                    'reference_number' => $invoice->document_no ?: '-',
                    'effective_taxable_amount' => $taxableAmount,
                    'effective_gst_percent' => $gstPercent,
                    'effective_gst_amount' => $gstAmount,
                    'tax_label' => InvoiceTaxSplit::split($gstAmount, $invoice->tax_label)['label'],
                    'effective_tds_percent' => (float) ($invoice->tds_percent ?? 0),
                    'effective_tds_amount' => (float) ($invoice->tds_amount ?? 0),
                    'amount' => (float) ($invoice->grand_total ?? 0),
                    'creator_name' => optional($invoice->creator)->name ?: '-',
                ];
            });

        return $voucherRows
            ->concat($invoiceRows)
            ->sortByDesc(function ($row) {
                return sprintf(
                    '%s-%010d-%s',
                    optional($row->entry_date)->format('YmdHis') ?: '00000000000000',
                    (int) $row->id,
                    $row->entry_source,
                );
            })
            ->values();
    }

    protected function paginateRows(Collection $rows, Request $request, int $perPage = 25): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage() ?: 1;
        $pageRows = $rows->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $pageRows,
            $rows->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    protected function summaryFromRows(Collection $rows): array
    {
        $incomeRows = $rows->where('type', 'income');
        $expenseRows = $rows->where('type', 'expense');
        $cashRows = $rows->where('normalized_payment_mode', 'cash');
        $onlineRows = $rows->filter(fn ($row) => in_array($row->normalized_payment_mode, ['bank', 'upi'], true));
        $voucherRows = $rows->where('entry_source', 'voucher');
        $invoiceRows = $rows->where('entry_source', 'invoice');
        $tdsRows = $rows->filter(fn ($row) => (float) $row->effective_tds_amount > 0);

        $summary = [
            'income_total' => round((float) $incomeRows->sum('amount'), 2),
            'expense_total' => round((float) $expenseRows->sum('amount'), 2),
            'voucher_income_total' => round((float) $voucherRows->where('type', 'income')->sum('amount'), 2),
            'invoice_income_total' => round((float) $invoiceRows->where('type', 'income')->sum('amount'), 2),
            'voucher_expense_total' => round((float) $voucherRows->where('type', 'expense')->sum('amount'), 2),
            'invoice_expense_total' => round((float) $invoiceRows->where('type', 'expense')->sum('amount'), 2),
            'taxable_total' => round((float) $rows->sum('effective_taxable_amount'), 2),
            'gst_total' => round((float) $rows->sum('effective_gst_amount'), 2),
            'voucher_gst_total' => round((float) $voucherRows->sum('effective_gst_amount'), 2),
            'invoice_gst_total' => round((float) $invoiceRows->sum('effective_gst_amount'), 2),
            'income_taxable_total' => round((float) $incomeRows->sum('effective_taxable_amount'), 2),
            'expense_taxable_total' => round((float) $expenseRows->sum('effective_taxable_amount'), 2),
            'income_gst_total' => round((float) $incomeRows->sum('effective_gst_amount'), 2),
            'expense_gst_total' => round((float) $expenseRows->sum('effective_gst_amount'), 2),
            'tds_total' => round((float) $rows->sum('effective_tds_amount'), 2),
            'tds_count' => $tdsRows->count(),
            'cash_total' => round((float) $cashRows->sum('amount'), 2),
            'online_total' => round((float) $onlineRows->sum('amount'), 2),
        ];
        $summary['net_total'] = round($summary['income_total'] - $summary['expense_total'], 2);
        $summary['filing_gst_total'] = round($summary['income_gst_total'] - $summary['expense_gst_total'], 2);

        return $summary;
    }

    protected function modeWiseSummary(Collection $rows): Collection
    {
        return $rows
            ->groupBy(fn ($row) => $row->normalized_payment_mode ?: 'unknown')
            ->map(function (Collection $group, string $mode) {
                return (object) [
                    'payment_mode' => $mode,
                    'total_amount' => round((float) $group->sum('amount'), 2),
                    'gst_amount' => round((float) $group->sum('effective_gst_amount'), 2),
                ];
            })
            ->sortBy('payment_mode')
            ->values();
    }

    protected function typeWiseSummary(Collection $rows): Collection
    {
        return $rows
            ->groupBy('type')
            ->map(function (Collection $group, string $type) {
                return (object) [
                    'type' => $type,
                    'total_amount' => round((float) $group->sum('amount'), 2),
                    'gst_amount' => round((float) $group->sum('effective_gst_amount'), 2),
                ];
            })
            ->sortBy('type')
            ->values();
    }

    protected function ledgerWiseSummary(Collection $rows): Collection
    {
        return $rows
            ->groupBy('ledger_name')
            ->map(function (Collection $group, string $ledgerName) {
                return (object) [
                    'ledger_name' => $ledgerName,
                    'total_amount' => round((float) $group->sum('amount'), 2),
                    'gst_amount' => round((float) $group->sum('effective_gst_amount'), 2),
                ];
            })
            ->sortBy('ledger_name')
            ->values();
    }

    protected function partyWiseSummary(Collection $rows): Collection
    {
        return $rows
            ->groupBy(fn ($row) => trim((string) $row->party_name) ?: '-')
            ->map(function (Collection $group, string $partyName) {
                return (object) [
                    'party_name' => $partyName,
                    'income_total' => round((float) $group->where('type', 'income')->sum('amount'), 2),
                    'expense_total' => round((float) $group->where('type', 'expense')->sum('amount'), 2),
                    'gst_total' => round((float) $group->sum('effective_gst_amount'), 2),
                    'tds_total' => round((float) $group->sum('effective_tds_amount'), 2),
                    'net_total' => round(
                        (float) $group->where('type', 'income')->sum('amount')
                            - (float) $group->where('type', 'expense')->sum('amount'),
                        2
                    ),
                ];
            })
            ->sortBy('party_name')
            ->values();
    }

    protected function applyPaymentModeFilter($query, string $paymentMode): void
    {
        $paymentMode = strtolower(trim($paymentMode));

        if ($paymentMode === 'online') {
            $query->whereIn('payment_mode', ['online', 'bank', 'upi', 'card']);
            return;
        }

        $query->where('payment_mode', $paymentMode);
    }

    protected function branchWiseSummary(Collection $rows): Collection
    {
        return $rows
            ->groupBy(fn ($row) => ($row->branch_id ?: 0) . '|' . $row->branch_name)
            ->map(function (Collection $group, string $key) {
                [$branchId, $branchName] = explode('|', $key, 2);

                return (object) [
                    'branch_id' => (int) $branchId,
                    'branch_name' => $branchName,
                    'income_total' => round((float) $group->where('type', 'income')->sum('amount'), 2),
                    'expense_total' => round((float) $group->where('type', 'expense')->sum('amount'), 2),
                    'gst_total' => round((float) $group->sum('effective_gst_amount'), 2),
                    'net_total' => round(
                        (float) $group->where('type', 'income')->sum('amount')
                            - (float) $group->where('type', 'expense')->sum('amount'),
                        2
                    ),
                ];
            })
            ->sortBy('branch_name')
            ->values();
    }
}
