<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVoucherRequest;
use App\Http\Requests\UpdateVoucherRequest;
use App\Models\AccountLedger;
use App\Models\Branch;
use App\Models\Voucher;
use App\Services\VoucherNumberService;
use App\Support\RoleBranchSupport;
use App\Support\VoucherFinanceSupport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class VoucherController extends Controller
{
    use RoleBranchSupport;
    use VoucherFinanceSupport;

    public function __construct(protected VoucherNumberService $voucherNumberService)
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
            ->with(['ledger', 'paymentAccount', 'creator', 'branch'])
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
            $query->where('payment_mode', $request->payment_mode);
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
            $summaryQuery->where('payment_mode', $request->payment_mode);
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
                COALESCE(SUM(CASE WHEN payment_mode = "cash" THEN amount ELSE 0 END), 0) as cash_total,
                COALESCE(SUM(CASE WHEN payment_mode IN ("bank", "upi") THEN amount ELSE 0 END), 0) as online_total
            ')
            ->first();

        $totals = [
            'income' => (float) ($summaryRow->income_total ?? 0),
            'expense' => (float) ($summaryRow->expense_total ?? 0),
            'taxable' => (float) ($summaryRow->taxable_total ?? 0),
            'gst' => (float) ($summaryRow->gst_total ?? 0),
            'income_gst' => (float) ($summaryRow->income_gst_total ?? 0),
            'expense_gst' => (float) ($summaryRow->expense_gst_total ?? 0),
            'cash' => (float) ($summaryRow->cash_total ?? 0),
            'online' => (float) ($summaryRow->online_total ?? 0),
        ];
        $totals['net'] = $totals['income'] - $totals['expense'];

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
            'date' => $date,
            'branches' => $this->branchesForUser($activeBranchId, $isBranchRestricted),
            'activeBranchId' => $activeBranchId,
            'isBranchRestricted' => $isBranchRestricted,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request),
            'paymentAccounts' => $paymentAccounts,
            'defaultPaymentAccountId' => $this->defaultPaymentAccountIdByMode(old('payment_mode', 'cash')),
        ]);
    }

    public function store(StoreVoucherRequest $request): RedirectResponse
    {
        $businessId = $this->businessId();
        $branchId = $this->resolvedBranchId($request);
        $paymentAccount = $this->resolvedPaymentAccount($request);
        $amounts = $this->normalizedVoucherAmounts($request);

        DB::transaction(function () use ($request, $businessId, $branchId, $paymentAccount, $amounts) {
            $attachmentPath = null;

            if ($request->hasFile('attachment')) {
                $attachmentPath = $request->file('attachment')->store('voucher-attachments', 'public');
            }

            $voucherNo = $this->voucherNumberService->generate(
                $businessId,
                $request->type,
                $request->voucher_date
            );

            Voucher::create([
                'business_id' => $businessId,
                'voucher_date' => $request->voucher_date,
                'voucher_no' => $voucherNo,
                'type' => $request->type,
                'ledger_id' => $request->ledger_id,
                'payment_account_id' => $paymentAccount->id,
                'taxable_amount' => $amounts['taxable_amount'],
                'gst_percent' => $amounts['gst_percent'],
                'gst_amount' => $amounts['gst_amount'],
                'amount' => $amounts['amount'],
                'party_name' => $request->party_name,
                'receiver_gstin' => $request->receiver_gstin,
                'narration' => $request->narration,
                'attachment_path' => $attachmentPath,
                'payment_mode' => $paymentAccount->ledger_type,
                'reference_number' => $request->reference_number,
                'created_by' => auth()->id(),
                'branch_id' => $branchId,
            ]);
        });

        return redirect()
            ->route($this->rolePrefix() . '.vouchers.index', $this->routeParams($request))
            ->with('success', 'Voucher created successfully.');
    }

    public function show(Request $request, Voucher $voucher): View
    {
        $this->authorizeVoucher($voucher);
        $voucher->load(['ledger', 'paymentAccount', 'creator', 'business', 'branch']);

        return view('admin.vouchers.show', [
            'voucher' => $voucher,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request, $voucher->branch_id),
            'canManageVouchers' => $this->canManageVouchers(),
        ]);
    }

    public function edit(Request $request, Voucher $voucher): View
    {
        $this->authorizeVoucher($voucher);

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
            'defaultPaymentAccountId' => $voucher->payment_account_id ?: $this->defaultPaymentAccountIdByMode($voucher->payment_mode),
        ]);
    }

    public function update(UpdateVoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $this->authorizeVoucher($voucher);
        $branchId = $this->resolvedBranchId($request, $voucher->branch_id);
        $paymentAccount = $this->resolvedPaymentAccount($request);
        $amounts = $this->normalizedVoucherAmounts($request);

        DB::transaction(function () use ($request, $voucher, $branchId, $paymentAccount, $amounts) {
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
                'ledger_id' => $request->ledger_id,
                'payment_account_id' => $paymentAccount->id,
                'taxable_amount' => $amounts['taxable_amount'],
                'gst_percent' => $amounts['gst_percent'],
                'gst_amount' => $amounts['gst_amount'],
                'amount' => $amounts['amount'],
                'party_name' => $request->party_name,
                'receiver_gstin' => $request->receiver_gstin,
                'narration' => $request->narration,
                'attachment_path' => $attachmentPath,
                'payment_mode' => $paymentAccount->ledger_type,
                'reference_number' => $request->reference_number,
                'branch_id' => $branchId,
            ]);
        });

        return redirect()
            ->route($this->rolePrefix() . '.vouchers.index', $this->routeParams($request, $branchId))
            ->with('success', 'Voucher updated successfully.');
    }

    public function destroy(Request $request, Voucher $voucher): RedirectResponse
    {
        $this->authorizeVoucher($voucher);

        if ($voucher->attachment_path) {
            Storage::disk('public')->delete($voucher->attachment_path);
        }

        $branchId = $voucher->branch_id;
        $voucher->delete();

        return redirect()
            ->route($this->rolePrefix() . '.vouchers.index', $this->routeParams($request, $branchId))
            ->with('success', 'Voucher deleted successfully.');
    }

    public function pdf(Request $request, Voucher $voucher)
    {
        $this->authorizeVoucher($voucher);
        $voucher->load(['ledger', 'paymentAccount', 'creator', 'business', 'branch']);

        $pdf = Pdf::loadView('documents.voucher.pdf', compact('voucher'))->setPaper('a4', 'portrait');

        return $pdf->download(($voucher->voucher_no ?? 'voucher') . '.pdf');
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
        return in_array($this->rolePrefix(), ['admin', 'billing', 'store-manager', 'auditor'], true);
    }

    protected function normalizedVoucherAmounts(Request $request): array
    {
        $requestedTotal = round((float) $request->input('amount', 0), 2);
        $gstPercent = round((float) $request->input('gst_percent', 0), 2);
        $gstAmountInput = round((float) $request->input('gst_amount', 0), 2);
        $gstAmount = 0.0;
        $taxableAmount = $requestedTotal;

        if ($requestedTotal > 0 && $gstPercent > 0) {
            $taxableAmount = round($requestedTotal / (1 + ($gstPercent / 100)), 2);
            $gstAmount = round($requestedTotal - $taxableAmount, 2);
        } elseif ($requestedTotal > 0 && $gstAmountInput > 0) {
            $gstAmount = min($gstAmountInput, $requestedTotal);
            $taxableAmount = round(max(0, $requestedTotal - $gstAmount), 2);
            $gstPercent = $taxableAmount > 0 ? round(($gstAmount / $taxableAmount) * 100, 2) : 0;
        } else {
            $gstPercent = 0;
            $gstAmount = 0;
            $taxableAmount = $requestedTotal;
        }

        return [
            'taxable_amount' => round($taxableAmount, 2),
            'gst_percent' => round($gstPercent, 2),
            'gst_amount' => round($gstAmount, 2),
            'amount' => round($requestedTotal, 2),
        ];
    }

    protected function resolvedPaymentAccount(Request $request): AccountLedger
    {
        $this->ensureVoucherFinanceSetup();

        $paymentAccount = AccountLedger::query()
            ->where('business_id', $this->businessId())
            ->where('status', 1)
            ->paymentAccounts()
            ->findOrFail((int) $request->payment_account_id);

        return $paymentAccount;
    }
}
