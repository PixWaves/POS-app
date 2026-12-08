<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Dealer;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\AccountingPostingService;
use App\Services\InvoiceVoucherService;
use App\Support\InvoicePaymentSupport;
use App\Support\RoleBranchSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoicePaymentController extends Controller
{
    use InvoicePaymentSupport;
    use RoleBranchSupport;

    public function __construct(
        protected AccountingPostingService $accountingPostingService,
        protected InvoiceVoucherService $invoiceVoucherService,
    ) {}

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function resolveInvoicePayment(
        InvoicePayment|Branch|string|int $invoicePayment,
        InvoicePayment|string|int|null $nestedInvoicePayment = null
    ): InvoicePayment {
        if ($invoicePayment instanceof InvoicePayment) {
            return $invoicePayment;
        }

        if ($nestedInvoicePayment instanceof InvoicePayment) {
            return $nestedInvoicePayment;
        }

        $id = $nestedInvoicePayment ?: $invoicePayment;

        return InvoicePayment::query()->findOrFail((int) $id);
    }

    public function index(Request $request): View
    {
        $query = InvoicePayment::query()
            ->with(['invoice', 'dealer', 'customer', 'branch', 'creator'])
            ->where('business_id', $this->businessId());

        $this->applyPaymentFilters($query, $request);

        $payments = $query
            ->latest('payment_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $summary = (clone $query)
            ->reorder()
            ->selectRaw('COUNT(*) as total_entries, COALESCE(SUM(amount), 0) as total_amount')
            ->first();

        $pendingInvoicesBase = $this->pendingInvoicesQuery($request);
        $pendingInvoiceCount = (clone $pendingInvoicesBase)->count();
        $pendingInvoices = $pendingInvoicesBase
            ->latest('document_date')
            ->latest('id')
            ->limit(20)
            ->get();

        return view('admin.invoice-payments.index', [
            'payments' => $payments,
            'summary' => $summary,
            'pendingInvoices' => $pendingInvoices,
            'pendingInvoiceCount' => $pendingInvoiceCount,
            'dealers' => $this->visibleDealers($request),
            'branches' => $this->visibleBranches($request),
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request),
            'isBranchRestricted' => $this->branchRestrictedRole(),
            'activeBranchId' => $this->activeBranchId($request),
            'canManagePayments' => $this->canManagePayments(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($this->canManagePayments(), 403);

        $selectedInvoiceId = (int) old('invoice_id', $request->input('invoice_id', 0));
        $selectedBranchId = $this->branchRestrictedRole()
            ? $this->resolvedBranchId($request)
            : ($request->filled('branch_id') ? $this->resolvedBranchId($request) : null);
        $outstandingInvoices = $this->outstandingInvoices($request, $selectedInvoiceId ?: null)->get();
        $selectedInvoice = $outstandingInvoices->firstWhere('id', $selectedInvoiceId);
        $selectedDealerId = (int) old('dealer_id', $selectedInvoice?->dealer_id ?? 0);

        return view('admin.invoice-payments.create', [
            'payment' => new InvoicePayment([
                'payment_date' => now()->toDateString(),
                'payment_mode' => 'CASH',
                'branch_id' => $selectedBranchId,
                'dealer_id' => $selectedDealerId ?: null,
                'invoice_id' => $selectedInvoiceId ?: null,
            ]),
            'dealers' => $this->visibleDealers($request),
            'branches' => $this->visibleBranches($request),
            'outstandingInvoices' => $outstandingInvoices,
            'selectedDealerId' => $selectedDealerId,
            'selectedInvoiceId' => $selectedInvoiceId,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request, $selectedBranchId),
            'isBranchRestricted' => $this->branchRestrictedRole(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->canManagePayments(), 403);

        $validated = $this->validatePayment($request);
        $invoice = $this->resolveInvoice((int) $validated['invoice_id'], $request);
        $branchId = (int) $invoice->branch_id;
        $amount = round((float) $validated['amount'], 2);

        DB::transaction(function () use ($validated, $branchId, $invoice, $amount) {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->assertCollectibleAmount($invoice, $amount);

            $payment = InvoicePayment::create([
                'business_id' => $this->businessId(),
                'branch_id' => $branchId,
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'dealer_id' => $invoice->dealer_id,
                'payment_date' => $validated['payment_date'],
                'amount' => $amount,
                'payment_mode' => strtoupper((string) $validated['payment_mode']),
                'payment_account_id' => $this->resolveInvoiceCollectionAccountId(
                    $this->businessId(),
                    strtoupper((string) $validated['payment_mode'])
                ),
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'source' => 'manual',
                'created_by' => auth()->id(),
            ]);

            $this->recalculateInvoiceCollections($invoice->fresh());
            $this->accountingPostingService->postInvoicePayment($payment->fresh(['invoice', 'paymentAccount', 'branch']));
            $this->invoiceVoucherService->syncInvoiceVoucher($invoice->fresh(['items', 'dealer']));
        });

        return redirect()
            ->route($this->rolePrefix().'.invoice-payments.index', $this->routeParams($request, $branchId))
            ->with('success', 'Payment entry recorded successfully.');
    }

    public function show(Request $request, InvoicePayment|Branch|string|int $invoicePayment, InvoicePayment|string|int|null $nestedInvoicePayment = null): View
    {
        $invoicePayment = $this->resolveInvoicePayment($invoicePayment, $nestedInvoicePayment);
        $this->authorizePayment($invoicePayment, $request);
        $invoicePayment->load(['invoice', 'dealer', 'customer', 'branch', 'creator']);

        return view('admin.invoice-payments.show', [
            'payment' => $invoicePayment,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request, $invoicePayment->branch_id),
            'canManagePayments' => $this->canManagePayments(),
        ]);
    }

    public function edit(Request $request, InvoicePayment|Branch|string|int $invoicePayment, InvoicePayment|string|int|null $nestedInvoicePayment = null): View
    {
        $invoicePayment = $this->resolveInvoicePayment($invoicePayment, $nestedInvoicePayment);
        abort_unless($this->canManagePayments(), 403);
        $this->authorizePayment($invoicePayment, $request);

        $selectedDealerId = (int) old('dealer_id', $invoicePayment->dealer_id);
        $selectedInvoiceId = (int) old('invoice_id', $invoicePayment->invoice_id);

        return view('admin.invoice-payments.edit', [
            'payment' => $invoicePayment,
            'dealers' => $this->visibleDealers($request),
            'branches' => $this->visibleBranches($request),
            'outstandingInvoices' => $this->outstandingInvoices($request, $selectedInvoiceId)
                ->orderByDesc('document_date')
                ->get(),
            'selectedDealerId' => $selectedDealerId,
            'selectedInvoiceId' => $selectedInvoiceId,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request, $invoicePayment->branch_id),
            'isBranchRestricted' => $this->branchRestrictedRole(),
        ]);
    }

    public function update(Request $request, InvoicePayment|Branch|string|int $invoicePayment, InvoicePayment|string|int|null $nestedInvoicePayment = null): RedirectResponse
    {
        $invoicePayment = $this->resolveInvoicePayment($invoicePayment, $nestedInvoicePayment);
        abort_unless($this->canManagePayments(), 403);
        $this->authorizePayment($invoicePayment, $request);

        $validated = $this->validatePayment($request);
        $oldInvoice = $invoicePayment->invoice()->firstOrFail();
        $invoice = $this->resolveInvoice((int) $validated['invoice_id'], $request);
        $branchId = (int) $invoice->branch_id;
        $amount = round((float) $validated['amount'], 2);

        DB::transaction(function () use ($validated, $branchId, $invoice, $invoicePayment, $oldInvoice, $amount) {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $invoicePayment = InvoicePayment::query()->whereKey($invoicePayment->id)->lockForUpdate()->firstOrFail();
            $this->assertCollectibleAmount($invoice, $amount, $invoicePayment);

            $invoicePayment->update([
                'branch_id' => $branchId ?: $invoice->branch_id,
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'dealer_id' => $invoice->dealer_id,
                'payment_date' => $validated['payment_date'],
                'amount' => $amount,
                'payment_mode' => strtoupper((string) $validated['payment_mode']),
                'payment_account_id' => $this->resolveInvoiceCollectionAccountId(
                    $this->businessId(),
                    strtoupper((string) $validated['payment_mode'])
                ),
                'reference_number' => $validated['reference_number'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->accountingPostingService->postInvoicePayment($invoicePayment->fresh(['invoice', 'paymentAccount', 'branch']));
            $this->recalculateInvoiceCollections($oldInvoice->fresh());

            if ((int) $oldInvoice->id !== (int) $invoice->id) {
                $this->invoiceVoucherService->syncInvoiceVoucher($oldInvoice->fresh(['items', 'dealer']));
                $this->recalculateInvoiceCollections($invoice->fresh());
            }

            $this->invoiceVoucherService->syncInvoiceVoucher($invoice->fresh(['items', 'dealer']));
        });

        return redirect()
            ->route($this->rolePrefix().'.invoice-payments.index', $this->routeParams($request, $branchId))
            ->with('success', 'Payment entry updated successfully.');
    }

    public function destroy(Request $request, InvoicePayment|Branch|string|int $invoicePayment, InvoicePayment|string|int|null $nestedInvoicePayment = null): RedirectResponse
    {
        $invoicePayment = $this->resolveInvoicePayment($invoicePayment, $nestedInvoicePayment);
        abort_unless($this->canManagePayments(), 403);
        $this->authorizePayment($invoicePayment, $request);

        $invoice = $invoicePayment->invoice()->first();
        $branchId = $invoicePayment->branch_id;

        DB::transaction(function () use ($invoicePayment, $invoice) {
            $this->accountingPostingService->deleteInvoicePayment($invoicePayment);
            $invoicePayment->delete();

            if ($invoice) {
                $this->recalculateInvoiceCollections($invoice->fresh());
                $this->invoiceVoucherService->syncInvoiceVoucher($invoice->fresh(['items', 'dealer']));
            }
        });

        return redirect()
            ->route($this->rolePrefix().'.invoice-payments.index', $this->routeParams($request, $branchId))
            ->with('success', 'Payment entry deleted successfully.');
    }

    public function dealerInvoicesJson(Request $request)
    {
        $dealerId = (int) $request->input('dealer_id');
        $includeInvoiceId = (int) $request->input('include_invoice_id');

        $invoices = $this->outstandingInvoices($request, $includeInvoiceId ?: null)
            ->when($dealerId > 0, fn ($query) => $query->where('dealer_id', $dealerId))
            ->orderByDesc('document_date')
            ->get()
            ->map(function (Invoice $invoice) {
                return [
                    'id' => (int) $invoice->id,
                    'document_no' => $invoice->document_no,
                    'document_date' => optional($invoice->document_date)->format('Y-m-d'),
                    'grand_total' => round((float) ($invoice->grand_total ?? 0), 2),
                    'paid_amount' => round((float) ($invoice->paid_amount ?? 0), 2),
                    'pending_amount' => round((float) ($invoice->pending_amount ?? 0), 2),
                    'branch_name' => $invoice->branch?->name ?: '-',
                    'customer_name' => $invoice->dealer?->business_name ?: $invoice->customer_name,
                    'party_type' => $invoice->dealer?->party_type ?: 'customer',
                    'dealer_id' => $invoice->dealer_id ? (int) $invoice->dealer_id : null,
                ];
            })
            ->values();

        return response()->json($invoices);
    }

    protected function validatePayment(Request $request): array
    {
        return $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'dealer_id' => ['nullable', 'integer', Rule::exists('dealers', 'id')->where('business_id', $this->businessId())],
            'invoice_id' => ['required', 'integer', Rule::exists('invoices', 'id')],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_mode' => ['required', Rule::in(['CASH', 'UPI', 'CARD', 'ONLINE', 'CHEQUE', 'BANK'])],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    protected function authorizePayment(InvoicePayment $invoicePayment, Request $request): void
    {
        abort_unless((int) $invoicePayment->business_id === $this->businessId(), 403);

        $activeBranchId = $this->activeBranchId($request);
        if ($this->branchRestrictedRole() && $activeBranchId && (int) $invoicePayment->branch_id !== (int) $activeBranchId) {
            abort(403);
        }
    }

    protected function resolveDealer(int $dealerId, Request $request): Dealer
    {
        $query = Dealer::query()
            ->where('business_id', $this->businessId())
            ->where('party_type', 'dealer')
            ->whereKey($dealerId);

        return $query->firstOrFail();
    }

    protected function resolveInvoice(int $invoiceId, Request $request): Invoice
    {
        $query = Invoice::query()
            ->with('branch')
            ->where('business_id', $this->businessId())
            ->whereKey($invoiceId);

        $activeBranchId = $this->activeBranchId($request);
        if ($this->branchRestrictedRole() && $activeBranchId) {
            $query->where('branch_id', $activeBranchId);
        }

        return $query->firstOrFail();
    }

    protected function assertCollectibleAmount(Invoice $invoice, float $amount, ?InvoicePayment $existingPayment = null): void
    {
        $allowedPending = round((float) ($invoice->pending_amount ?? 0), 2);

        if ($existingPayment && (int) $existingPayment->invoice_id === (int) $invoice->id) {
            $allowedPending += round((float) $existingPayment->amount, 2);
        }

        if ($amount > $allowedPending) {
            throw new \RuntimeException('Payment amount cannot be greater than pending amount.');
        }
    }

    protected function visibleDealers(Request $request)
    {
        $query = Dealer::query()
            ->where('business_id', $this->businessId())
            ->whereIn('party_type', ['dealer', 'reseller'])
            ->where('status', true)
            ->orderBy('business_name');

        $activeBranchId = $this->activeBranchId($request);

        return $query->get();
    }

    protected function visibleBranches(Request $request)
    {
        $query = Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->orderBy('name');

        $activeBranchId = $this->activeBranchId($request);
        if ($this->branchRestrictedRole() && $activeBranchId) {
            $query->whereKey($activeBranchId);
        }

        return $query->get();
    }

    protected function routeParams(Request $request, ?int $branchId = null): array
    {
        return $this->rolePrefix() === 'admin'
            ? []
            : ['branch' => $branchId ?: $this->activeBranchId($request)];
    }

    protected function resolvedBranchId(Request $request, ?int $fallbackBranchId = null): ?int
    {
        if ($this->branchRestrictedRole()) {
            return $this->activeBranchId($request);
        }

        $branchId = $request->filled('branch_id')
            ? (int) $request->branch_id
            : $fallbackBranchId;

        if (! $branchId) {
            return Branch::query()
                ->where('business_id', $this->businessId())
                ->where('status', true)
                ->orderBy('id')
                ->value('id');
        }

        return Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->whereKey($branchId)
            ->value('id');
    }

    protected function pendingInvoicesQuery(Request $request)
    {
        $query = Invoice::query()
            ->with(['dealer', 'branch'])
            ->where('business_id', $this->businessId())
            ->where('pending_amount', '>', 0);

        $activeBranchId = $this->activeBranchId($request);
        if ($this->branchRestrictedRole() && $activeBranchId) {
            $query->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('dealer_id')) {
            $query->where('dealer_id', (int) $request->dealer_id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($nested) use ($search) {
                $nested->where('document_no', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    protected function outstandingInvoices(Request $request, ?int $includeInvoiceId = null)
    {
        $query = Invoice::query()
            ->with(['branch', 'dealer', 'customer'])
            ->where('business_id', $this->businessId())
            ->where(function ($nested) use ($includeInvoiceId) {
                $nested->where('pending_amount', '>', 0);

                if ($includeInvoiceId) {
                    $nested->orWhere('id', $includeInvoiceId);
                }
            });

        $activeBranchId = $this->activeBranchId($request);
        if ($this->branchRestrictedRole() && $activeBranchId) {
            $query->where('branch_id', $activeBranchId);
        }

        return $query;
    }

    protected function applyPaymentFilters($query, Request $request): void
    {
        $activeBranchId = $this->activeBranchId($request);

        if ($this->branchRestrictedRole() && $activeBranchId) {
            $query->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('dealer_id')) {
            $query->where('dealer_id', (int) $request->dealer_id);
        }

        if ($request->filled('payment_mode')) {
            $query->where('payment_mode', strtoupper((string) $request->payment_mode));
        }

        if ($request->filled('from_date')) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($nested) use ($search) {
                $nested->where('reference_number', 'like', "%{$search}%")
                    ->orWhereHas('invoice', function ($invoiceQuery) use ($search) {
                        $invoiceQuery->where('document_no', 'like', "%{$search}%")
                            ->orWhere('customer_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('dealer', function ($dealerQuery) use ($search) {
                        $dealerQuery->where('business_name', 'like', "%{$search}%")
                            ->orWhere('dealer_code', 'like', "%{$search}%");
                    });
            });
        }
    }

    protected function canManagePayments(): bool
    {
        return in_array($this->rolePrefix(), ['admin', 'billing', 'crm', 'store-manager', 'sales', 'auditor'], true);
    }
}
