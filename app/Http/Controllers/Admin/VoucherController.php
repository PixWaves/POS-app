<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVoucherRequest;
use App\Http\Requests\UpdateVoucherRequest;
use App\Models\Account;
use App\Models\AccountLedger;
use App\Models\AccountingTransaction;
use App\Models\Branch;
use App\Models\Dealer;
use App\Models\InvoicePayment;
use App\Models\Voucher;
use App\Services\AccountingPostingService;
use App\Services\AccountingSchemaService;
use App\Services\AccountingService;
use App\Services\VoucherNumberService;
use App\Support\RoleBranchSupport;
use App\Support\VoucherFinanceSupport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VoucherController extends Controller
{
    use RoleBranchSupport;
    use VoucherFinanceSupport;

    public function __construct(
        protected VoucherNumberService $voucherNumberService,
        protected AccountingService $accountingService,
        protected AccountingPostingService $accountingPostingService,
        protected AccountingSchemaService $accountingSchemaService,
    )
    {
    }

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    public function index(Request $request): View
    {
        $businessId = $this->businessId();
        $activeBranchId = $this->activeBranchId($request);
        $isBranchRestricted = $this->branchRestrictedRole();
        $rolePrefix = $this->rolePrefix();

        $query = Voucher::query()
            ->with(['ledger', 'paymentAccount', 'counterpartyLedger', 'secondaryLedger', 'creator', 'branch'])
            ->where('business_id', $businessId);

        if ($isBranchRestricted && $activeBranchId) {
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

        $vouchers = $query->latest('voucher_date')->latest('id')->paginate(20)->withQueryString();

        $summaryQuery = Voucher::query()->where('business_id', $businessId);

        if ($isBranchRestricted && $activeBranchId) {
            $summaryQuery->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $summaryQuery->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('from_date')) {
            $summaryQuery->whereDate('voucher_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $summaryQuery->whereDate('voucher_date', '<=', $request->to_date);
        }

        if ($request->filled('type')) {
            $summaryQuery->where('type', $request->type);
        }

        if ($request->filled('payment_mode')) {
            $this->applyPaymentModeFilter($summaryQuery, (string) $request->payment_mode);
        }

        if ($request->filled('ledger_id')) {
            $summaryQuery->where('ledger_id', $request->ledger_id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $summaryQuery->where(function ($nested) use ($search) {
                $nested->where('voucher_no', 'like', "%{$search}%")
                    ->orWhere('party_name', 'like', "%{$search}%")
                    ->orWhere('receiver_gstin', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('narration', 'like', "%{$search}%");
            });
        }

        $summaryRow = (clone $summaryQuery)
            ->selectRaw('
                COALESCE(SUM(CASE WHEN type = "income" THEN amount ELSE 0 END), 0) as income_total,
                COALESCE(SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END), 0) as expense_total,
                COALESCE(SUM(COALESCE(taxable_amount, amount - COALESCE(gst_amount, 0))), 0) as taxable_total,
                COALESCE(SUM(COALESCE(gst_amount, 0)), 0) as gst_total,
                COALESCE(SUM(CASE WHEN type = "income" THEN COALESCE(gst_amount, 0) ELSE 0 END), 0) as income_gst_total,
                COALESCE(SUM(CASE WHEN type = "expense" THEN COALESCE(gst_amount, 0) ELSE 0 END), 0) as expense_gst_total,
                COALESCE(SUM(COALESCE(tds_amount, 0)), 0) as tds_total,
                COALESCE(SUM(CASE WHEN COALESCE(tds_amount, 0) > 0 THEN 1 ELSE 0 END), 0) as tds_count,
                COALESCE(SUM(CASE WHEN payment_mode = "cash" THEN amount ELSE 0 END), 0) as cash_total,
                COALESCE(SUM(CASE WHEN payment_mode IN ("online", "bank", "upi", "card") THEN amount ELSE 0 END), 0) as online_total
            ')
            ->first();

        $totals = [
            'income' => (float) ($summaryRow->income_total ?? 0),
            'expense' => (float) ($summaryRow->expense_total ?? 0),
            'taxable' => (float) ($summaryRow->taxable_total ?? 0),
            'gst' => (float) ($summaryRow->gst_total ?? 0),
            'income_gst' => (float) ($summaryRow->income_gst_total ?? 0),
            'expense_gst' => (float) ($summaryRow->expense_gst_total ?? 0),
            'tds' => (float) ($summaryRow->tds_total ?? 0),
            'tds_count' => (int) ($summaryRow->tds_count ?? 0),
            'cash' => (float) ($summaryRow->cash_total ?? 0),
            'online' => (float) ($summaryRow->online_total ?? 0),
        ];
        $totals['net'] = $totals['income'] - $totals['expense'];
        $totals['filing_gst'] = $totals['income_gst'] - $totals['expense_gst'];

        $balanceBranchId = $isBranchRestricted
            ? $activeBranchId
            : ($request->filled('branch_id') ? (int) $request->branch_id : null);
        $balances = $this->paymentBalanceSnapshot($balanceBranchId);

        $ledgers = $this->voucherHeadLedgers();

        $branches = $this->branchesForUser($activeBranchId, $isBranchRestricted);

        return view('admin.vouchers.index', [
            'vouchers' => $vouchers,
            'totals' => $totals,
            'balances' => $balances,
            'ledgers' => $ledgers,
            'branches' => $branches,
            'activeBranchId' => $activeBranchId,
            'isBranchRestricted' => $isBranchRestricted,
            'rolePrefix' => $rolePrefix,
            'routeParams' => $this->routeParams($request),
            'canManageVouchers' => $this->canManageVouchers(),
            'paymentAccounts' => $this->paymentAccounts(),
        ]);
    }

    public function create(Request $request): View
    {
        $businessId = $this->businessId();
        $type = $request->get('type', 'expense');
        $category = $request->get('category', $this->defaultVoucherCategoryForType($type));
        $date = now()->toDateString();
        $activeBranchId = $this->activeBranchId($request) ?: $this->defaultBusinessBranchId();
        $isBranchRestricted = $this->branchRestrictedRole();

        $ledgers = $this->voucherHeadLedgers();
        $paymentAccounts = $this->paymentAccounts();

        $nextVoucherNo = DB::transaction(function () use ($businessId, $type, $date) {
            return $this->voucherNumberService->generate($businessId, $type, $date);
        });

        return view('admin.vouchers.create', [
            'ledgers' => $ledgers,
            'nextVoucherNo' => $nextVoucherNo,
            'type' => $type,
            'category' => $category,
            'date' => $date,
            'branches' => $this->branchesForUser($activeBranchId, $isBranchRestricted),
            'activeBranchId' => $activeBranchId,
            'isBranchRestricted' => $isBranchRestricted,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request),
            'paymentAccounts' => $paymentAccounts,
            'counterpartyLedgers' => $ledgers,
            'voucherCategories' => Voucher::CATEGORY_DEFINITIONS,
            'defaultPaymentAccountId' => $this->defaultPaymentAccountIdByMode(old('payment_mode', 'cash')),
            'tdsParties' => $this->tdsParties(),
        ]);
    }

    public function store(StoreVoucherRequest $request): RedirectResponse
    {
        $this->ensureVoucherStorageReady();

        $businessId = $this->businessId();
        $branchId = $this->resolvedBranchId($request);
        $paymentAccount = $this->resolvedPaymentAccount($request);
        $amounts = $this->normalizedVoucherAmounts($request);
        $isLoanRepayment = $request->voucher_category === 'loan_repayment';

        DB::transaction(function () use ($request, $businessId, $branchId, $paymentAccount, $amounts, $isLoanRepayment) {
            $attachmentPath = null;

            if ($request->hasFile('attachment')) {
                $attachmentPath = $request->file('attachment')->store('voucher-attachments', 'public');
            }

            $voucherNo = $this->voucherNumberService->generate(
                $businessId,
                $request->type,
                $request->voucher_date
            );

            $voucher = Voucher::create([
                'business_id' => $businessId,
                'voucher_date' => $request->voucher_date,
                'voucher_no' => $voucherNo,
                'type' => $request->type,
                'voucher_category' => $request->voucher_category,
                'ledger_id' => $request->ledger_id,
                'payment_account_id' => $paymentAccount?->id,
                'counterparty_ledger_id' => $request->counterparty_ledger_id,
                'secondary_ledger_id' => $isLoanRepayment ? $request->secondary_ledger_id : null,
                'principal_amount' => $isLoanRepayment ? round((float) $request->input('principal_amount', 0), 2) : 0,
                'interest_amount' => $isLoanRepayment ? round((float) $request->input('interest_amount', 0), 2) : 0,
                'taxable_amount' => $amounts['taxable_amount'],
                'gst_percent' => $amounts['gst_percent'],
                'gst_amount' => $amounts['gst_amount'],
                'tds_percent' => $amounts['tds_percent'],
                'tds_amount' => $amounts['tds_amount'],
                'amount' => $amounts['amount'],
                'party_name' => $request->party_name,
                'receiver_gstin' => $request->receiver_gstin,
                'narration' => $request->narration,
                'attachment_path' => $attachmentPath,
                'payment_mode' => $this->storedPaymentMode($request, $paymentAccount),
                'reference_number' => $request->reference_number,
                'created_by' => auth()->id(),
                'branch_id' => $branchId,
            ]);

            $this->accountingPostingService->postVoucher($voucher->fresh([
                'ledger',
                'paymentAccount',
                'counterpartyLedger',
                'secondaryLedger',
                'branch',
            ]));
        });

        return redirect()
            ->route($this->rolePrefix() . '.vouchers.index', $this->routeParams($request))
            ->with('success', 'Voucher created successfully.');
    }

    public function show(Request $request, Voucher|Branch|string|int $voucher, Voucher|string|int|null $nestedVoucher = null): View
    {
        $voucher = $this->resolveVoucher($voucher, $nestedVoucher);
        $this->ensureVoucherStorageReady();
        $this->authorizeVoucher($voucher);
        $voucher->load(['ledger', 'paymentAccount', 'counterpartyLedger', 'secondaryLedger', 'creator', 'business', 'branch']);
        $accountingTransaction = $this->accountingTransactionForVoucher($voucher);

        return view('admin.vouchers.show', [
            'voucher' => $voucher,
            'accountingTransaction' => $accountingTransaction,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request, $voucher->branch_id),
            'canManageVouchers' => $this->canManageVouchers(),
        ]);
    }

    public function edit(Request $request, Voucher|Branch|string|int $voucher, Voucher|string|int|null $nestedVoucher = null): View|RedirectResponse
    {
        $voucher = $this->resolveVoucher($voucher, $nestedVoucher);
        $this->ensureVoucherStorageReady();
        $this->authorizeVoucher($voucher);

        if ($voucher->is_system_generated) {
            return $this->systemVoucherRedirect($request, $voucher, 'System generated vouchers are managed from the linked invoice.');
        }

        $activeBranchId = $this->activeBranchId($request) ?: $voucher->branch_id ?: $this->defaultBusinessBranchId();
        $isBranchRestricted = $this->branchRestrictedRole();

        $ledgers = $this->voucherHeadLedgers((int) $voucher->ledger_id);
        $paymentAccounts = $this->paymentAccounts();

        return view('admin.vouchers.edit', [
            'voucher' => $voucher,
            'ledgers' => $ledgers,
            'branches' => $this->branchesForUser($activeBranchId, $isBranchRestricted),
            'activeBranchId' => $activeBranchId,
            'isBranchRestricted' => $isBranchRestricted,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request, $voucher->branch_id),
            'paymentAccounts' => $paymentAccounts,
            'counterpartyLedgers' => $ledgers,
            'voucherCategories' => Voucher::CATEGORY_DEFINITIONS,
            'defaultPaymentAccountId' => $voucher->payment_account_id ?: $this->defaultPaymentAccountIdByMode($voucher->payment_mode),
            'tdsParties' => $this->tdsParties(),
        ]);
    }

    public function nextNumberPreview(Request $request)
    {
        $request->validate([
            'type' => ['required', 'in:asset,liability,income,expense,equity'],
            'date' => ['nullable', 'date'],
        ]);

        $nextVoucherNo = DB::transaction(function () use ($request) {
            return $this->voucherNumberService->generate(
                $this->businessId(),
                (string) $request->query('type'),
                $request->query('date') ?: now()->toDateString(),
            );
        });

        return response()->json(['voucher_no' => $nextVoucherNo]);
    }

    public function update(UpdateVoucherRequest $request, Voucher|Branch|string|int $voucher, Voucher|string|int|null $nestedVoucher = null): RedirectResponse
    {
        $voucher = $this->resolveVoucher($voucher, $nestedVoucher);
        $this->ensureVoucherStorageReady();
        $this->authorizeVoucher($voucher);

        if ($voucher->is_system_generated) {
            return $this->systemVoucherRedirect($request, $voucher, 'System generated vouchers are managed from the linked invoice.');
        }

        $branchId = $this->resolvedBranchId($request, $voucher->branch_id);
        $paymentAccount = $this->resolvedPaymentAccount($request);
        $amounts = $this->normalizedVoucherAmounts($request);
        $isLoanRepayment = $request->voucher_category === 'loan_repayment';

        DB::transaction(function () use ($request, $voucher, $branchId, $paymentAccount, $amounts, $isLoanRepayment) {
            $attachmentPath = $voucher->attachment_path;

            if ($request->boolean('remove_attachment') && $attachmentPath) {
                Storage::disk('public')->delete($attachmentPath);
                $attachmentPath = null;
            }

            if ($request->hasFile('attachment')) {
                if ($attachmentPath) {
                    Storage::disk('public')->delete($attachmentPath);
                }
                $attachmentPath = $request->file('attachment')->store('voucher-attachments', 'public');
            }

            $voucher->update([
                'voucher_date' => $request->voucher_date,
                'type' => $request->type,
                'voucher_category' => $request->voucher_category,
                'ledger_id' => $request->ledger_id,
                'payment_account_id' => $paymentAccount?->id,
                'counterparty_ledger_id' => $request->counterparty_ledger_id,
                'secondary_ledger_id' => $isLoanRepayment ? $request->secondary_ledger_id : null,
                'principal_amount' => $isLoanRepayment ? round((float) $request->input('principal_amount', 0), 2) : 0,
                'interest_amount' => $isLoanRepayment ? round((float) $request->input('interest_amount', 0), 2) : 0,
                'taxable_amount' => $amounts['taxable_amount'],
                'gst_percent' => $amounts['gst_percent'],
                'gst_amount' => $amounts['gst_amount'],
                'tds_percent' => $amounts['tds_percent'],
                'tds_amount' => $amounts['tds_amount'],
                'amount' => $amounts['amount'],
                'party_name' => $request->party_name,
                'receiver_gstin' => $request->receiver_gstin,
                'narration' => $request->narration,
                'attachment_path' => $attachmentPath,
                'payment_mode' => $this->storedPaymentMode($request, $paymentAccount),
                'reference_number' => $request->reference_number,
                'branch_id' => $branchId,
            ]);

            $this->accountingPostingService->postVoucher($voucher->fresh([
                'ledger',
                'paymentAccount',
                'counterpartyLedger',
                'secondaryLedger',
                'branch',
            ]));
        });

        return redirect()
            ->route($this->rolePrefix() . '.vouchers.index', $this->routeParams($request, $branchId))
            ->with('success', 'Voucher updated successfully.');
    }

    public function destroy(Request $request, Voucher|Branch|string|int $voucher, Voucher|string|int|null $nestedVoucher = null): RedirectResponse
    {
        $voucher = $this->resolveVoucher($voucher, $nestedVoucher);
        $this->ensureVoucherStorageReady();
        $this->authorizeVoucher($voucher);

        if ($voucher->is_system_generated) {
            return $this->systemVoucherRedirect($request, $voucher, 'System generated vouchers cannot be deleted directly. Update the linked invoice instead.');
        }

        if ($voucher->attachment_path) {
            Storage::disk('public')->delete($voucher->attachment_path);
        }

        $branchId = $voucher->branch_id;
        $this->accountingPostingService->deleteVoucher($voucher);
        $voucher->delete();

        return redirect()
            ->route($this->rolePrefix() . '.vouchers.index', $this->routeParams($request, $branchId))
            ->with('success', 'Voucher deleted successfully.');
    }

    public function pdf(Request $request, Voucher|Branch|string|int $voucher, Voucher|string|int|null $nestedVoucher = null)
    {
        $voucher = $this->resolveVoucher($voucher, $nestedVoucher);
        $this->authorizeVoucher($voucher);
        $voucher->load(['ledger', 'paymentAccount', 'creator', 'business', 'branch']);

        $pdf = Pdf::loadView('documents.voucher.pdf', compact('voucher'))->setPaper('a4', 'portrait');

        return $pdf->download(($voucher->voucher_no ?? 'voucher') . '.pdf');
    }

    public function attachment(Request $request, Voucher|Branch|string|int $voucher, Voucher|string|int|null $nestedVoucher = null)
    {
        $voucher = $this->resolveVoucher($voucher, $nestedVoucher);
        $this->authorizeVoucher($voucher);

        $path = ltrim((string) $voucher->attachment_path, '/');

        abort_if($path === '', 404);

        if (Storage::disk('public')->exists($path)) {
            return response()->file(Storage::disk('public')->path($path));
        }

        $publicPath = public_path('storage/' . $path);

        abort_unless(File::exists($publicPath), 404);

        return response()->file($publicPath);
    }

    public function print(Request $request, Voucher|Branch|string|int $voucher, Voucher|string|int|null $nestedVoucher = null): View
    {
        $voucher = $this->resolveVoucher($voucher, $nestedVoucher);
        $this->authorizeVoucher($voucher);
        $voucher->load(['ledger', 'paymentAccount', 'creator', 'business', 'branch']);

        return view('documents.voucher.print', compact('voucher'));
    }

    public function updateOpeningBalances(Request $request): RedirectResponse
    {
        abort_unless($this->canManageVouchers(), 403);

        $request->validate([
            'opening_balances' => ['required', 'array'],
            'opening_balances.*' => ['nullable', 'numeric'],
        ]);

        $accounts = $this->paymentAccounts()->keyBy('id');

        foreach ($request->input('opening_balances', []) as $accountId => $openingBalance) {
            $account = $accounts->get((int) $accountId);
            if (!$account) {
                continue;
            }

            $account->update([
                'opening_balance' => round((float) $openingBalance, 2),
            ]);

            if ($account->account_id) {
                Account::query()
                    ->where('business_id', $this->businessId())
                    ->whereKey($account->account_id)
                    ->update([
                        'opening_balance' => round((float) $openingBalance, 2),
                    ]);
            }
        }

        return back()->with('success', 'Opening balances updated successfully.');
    }

    protected function authorizeVoucher(Voucher $voucher): void
    {
        abort_unless($voucher->business_id === $this->businessId(), 403);

        $activeBranchId = $this->activeBranchId(request());
        if ($this->branchRestrictedRole() && $activeBranchId && (int) $voucher->branch_id !== (int) $activeBranchId) {
            abort(403);
        }
    }

    protected function resolveVoucher(
        Voucher|Branch|string|int $voucher,
        Voucher|string|int|null $nestedVoucher = null
    ): Voucher {
        if ($voucher instanceof Voucher) {
            return $voucher;
        }

        if ($nestedVoucher instanceof Voucher) {
            return $nestedVoucher;
        }

        $id = $nestedVoucher ?: $voucher;

        return Voucher::query()->findOrFail((int) $id);
    }

    protected function branchesForUser(?int $activeBranchId, bool $isBranchRestricted)
    {
        $query = Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->orderBy('name');

        if ($isBranchRestricted && $activeBranchId) {
            $query->whereKey($activeBranchId);
        }

        return $query->get();
    }

    protected function routeParams(Request $request, ?int $branchId = null): array
    {
        return $this->rolePrefix() === 'admin'
            ? []
            : ['branch' => $branchId ?: $this->activeBranchId($request) ?: $this->defaultBusinessBranchId()];
    }

    protected function resolvedBranchId(Request $request, ?int $fallbackBranchId = null): ?int
    {
        $branchId = $this->branchRestrictedRole()
            ? ($this->activeBranchId($request) ?: $fallbackBranchId)
            : ($request->filled('branch_id') ? (int) $request->branch_id : ($fallbackBranchId ?: $this->activeBranchId($request)));

        if (!$branchId) {
            $branchId = $this->defaultBusinessBranchId();
        }

        return Branch::query()
            ->where('business_id', $this->businessId())
            ->whereKey($branchId)
            ->value('id');
    }

    protected function defaultBusinessBranchId(): ?int
    {
        return Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->orderBy('id')
            ->value('id');
    }

    protected function canManageVouchers(): bool
    {
        return in_array($this->rolePrefix(), ['admin', 'accounts', 'billing', 'store-manager', 'auditor'], true);
    }

    protected function ensureVoucherStorageReady(): void
    {
        $this->accountingSchemaService->ensureVoucherSchema();
    }

    protected function accountingTransactionForVoucher(Voucher $voucher): ?object
    {
        $sourceType = $voucher->source_type ?: 'voucher';
        $sourceId = $voucher->source_type ? (int) ($voucher->source_id ?? 0) : (int) $voucher->id;

        if ($sourceType === 'invoice' && $sourceId > 0) {
            $invoiceTransaction = AccountingTransaction::query()
                ->with('lines.account')
                ->where('business_id', $this->businessId())
                ->where('source_type', 'invoice')
                ->where('source_id', $sourceId)
                ->first();

            $paymentIds = InvoicePayment::query()
                ->where('business_id', $this->businessId())
                ->where('invoice_id', $sourceId)
                ->pluck('id');

            $paymentTransactions = $paymentIds->isEmpty()
                ? collect()
                : AccountingTransaction::query()
                    ->with('lines.account')
                    ->where('business_id', $this->businessId())
                    ->where('source_type', 'invoice_payment')
                    ->whereIn('source_id', $paymentIds)
                    ->orderBy('date')
                    ->orderBy('id')
                    ->get();

            $transactions = collect([$invoiceTransaction])
                ->filter()
                ->merge($paymentTransactions);

            if ($transactions->isEmpty()) {
                return null;
            }

            $lines = $transactions->flatMap(function (AccountingTransaction $transaction) {
                return $transaction->lines->map(function ($line) use ($transaction) {
                    return (object) [
                        'account' => $line->account,
                        'narration' => trim(($transaction->description ?: $transaction->voucher_type ?: '') . ($line->narration ? ' | ' . $line->narration : '')),
                        'debit' => $line->debit,
                        'credit' => $line->credit,
                    ];
                });
            });

            return (object) [
                'lines' => $lines,
                'total_debit' => round((float) $transactions->sum('total_debit'), 2),
                'total_credit' => round((float) $transactions->sum('total_credit'), 2),
            ];
        }

        return AccountingTransaction::query()
            ->with('lines.account')
            ->where('business_id', $this->businessId())
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();
    }

    protected function systemVoucherRedirect(Request $request, Voucher $voucher, string $message): RedirectResponse
    {
        return redirect()
            ->route($this->rolePrefix() . '.vouchers.show', $this->routeParams($request, $voucher->branch_id) + ['voucher' => $voucher->id])
            ->with('warning', $message);
    }

    protected function normalizedVoucherAmounts(Request $request): array
    {
        $enteredAmount = round((float) $request->input('amount', 0), 2);
        $gstMode = $request->input('gst_calculation_mode') === 'exclusive' ? 'exclusive' : 'inclusive';
        $gstPercent = round((float) $request->input('gst_percent', 0), 2);
        $gstAmountInput = round((float) $request->input('gst_amount', 0), 2);
        $tdsPercent = round((float) $request->input('tds_percent', 0), 2);
        $tdsAmountInput = round((float) $request->input('tds_amount', 0), 2);
        $gstAmount = 0.0;
        $tdsAmount = 0.0;
        $taxableAmount = $enteredAmount;
        $voucherTotal = $enteredAmount;

        if ($enteredAmount > 0 && $gstPercent > 0) {
            if ($gstMode === 'exclusive') {
                $taxableAmount = $enteredAmount;
                $gstAmount = round(($taxableAmount * $gstPercent) / 100, 2);
                $voucherTotal = round($taxableAmount + $gstAmount, 2);
            } else {
                $taxableAmount = round($enteredAmount / (1 + ($gstPercent / 100)), 2);
                $gstAmount = round(max(0, $enteredAmount - $taxableAmount), 2);
                $voucherTotal = $enteredAmount;
            }
        } elseif ($enteredAmount > 0 && $gstAmountInput > 0) {
            if ($gstMode === 'exclusive') {
                $taxableAmount = $enteredAmount;
                $gstAmount = round(max(0, $gstAmountInput), 2);
                $voucherTotal = round($taxableAmount + $gstAmount, 2);
            } else {
                $voucherTotal = $enteredAmount;
                $gstAmount = round(min($gstAmountInput, $voucherTotal), 2);
                $taxableAmount = round(max(0, $voucherTotal - $gstAmount), 2);
            }

            $gstPercent = $taxableAmount > 0 ? round(($gstAmount / $taxableAmount) * 100, 2) : 0;
        } else {
            $gstPercent = 0;
            $gstAmount = 0;
            $taxableAmount = $enteredAmount;
            $voucherTotal = $enteredAmount;
        }

        if ($taxableAmount > 0 && $tdsPercent > 0) {
            $tdsAmount = round(min($taxableAmount, ($taxableAmount * $tdsPercent) / 100), 2);
        } elseif ($taxableAmount > 0 && $tdsAmountInput > 0) {
            $tdsAmount = min($tdsAmountInput, $taxableAmount);
            $tdsPercent = round(($tdsAmount / $taxableAmount) * 100, 2);
        } else {
            $tdsPercent = 0;
            $tdsAmount = 0;
        }

        return [
            'taxable_amount' => round($taxableAmount, 2),
            'gst_percent' => round($gstPercent, 2),
            'gst_amount' => round($gstAmount, 2),
            'tds_percent' => round($tdsPercent, 2),
            'tds_amount' => round($tdsAmount, 2),
            'amount' => round($voucherTotal, 2),
        ];
    }

    protected function resolvedPaymentAccount(Request $request): ?AccountLedger
    {
        $this->ensureVoucherFinanceSetup();

        if (!$request->filled('payment_account_id')) {
            return null;
        }

        return AccountLedger::query()
            ->where('business_id', $this->businessId())
            ->where('status', 1)
            ->paymentAccounts()
            ->findOrFail((int) $request->payment_account_id);
    }

    protected function storedPaymentMode(Request $request, ?AccountLedger $paymentAccount): string
    {
        $paymentMode = strtolower(trim((string) $request->payment_mode));

        if (in_array($paymentMode, ['bank', 'upi', 'card'], true)) {
            return $paymentMode;
        }

        if ($paymentMode === 'online') {
            return strtolower(trim((string) $request->input('online_method', 'bank'))) ?: 'bank';
        }

        return $paymentAccount?->ledger_type ?: ($paymentMode ?: 'credit');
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

    protected function defaultVoucherCategoryForType(?string $type): string
    {
        return match ($type) {
            Account::TYPE_INCOME => 'income_voucher',
            Account::TYPE_EXPENSE => 'expense_voucher',
            Account::TYPE_ASSET => 'rent_advance',
            Account::TYPE_LIABILITY => 'loan_received',
            Account::TYPE_EQUITY => 'owner_capital',
            default => 'expense_voucher',
        };
    }

    protected function tdsParties()
    {
        return Dealer::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->orderByDesc('party_type')
            ->orderBy('business_name')
            ->get(['id', 'business_name', 'dealer_code', 'party_type', 'tds_enabled', 'default_tds_percent']);
    }
}
