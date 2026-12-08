<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\InvoiceCollectionFollowup;
use App\Support\RoleBranchSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PendingCollectionController extends Controller
{
    use RoleBranchSupport;

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    public function index(Request $request): View
    {
        $query = Invoice::query()
            ->with(['branch', 'dealer', 'latestCollectionFollowup.creator', 'collectionFollowups.creator'])
            ->where('business_id', $this->businessId())
            ->where('pending_amount', '>', 0);

        $activeBranchId = $this->activeBranchId($request);
        if ($this->branchRestrictedRole() && $activeBranchId) {
            $query->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($nested) use ($search) {
                $nested->where('document_no', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhereHas('dealer', fn ($dealer) => $dealer
                        ->where('business_name', 'like', "%{$search}%")
                        ->orWhere('dealer_code', 'like', "%{$search}%"));
            });
        }

        $summaryQuery = clone $query;
        $summary = [
            'invoice_count' => (clone $summaryQuery)->count(),
            'pending_total' => (float) (clone $summaryQuery)->sum('pending_amount'),
            'overdue_count' => (clone $summaryQuery)->get()->filter(
                fn (Invoice $invoice) => $invoice->due_date?->isBefore(today())
            )->count(),
        ];

        $invoices = $query
            ->orderBy('document_date')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.pending-collections.index', [
            'invoices' => $invoices,
            'summary' => $summary,
            'branches' => $this->visibleBranches($request),
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request),
            'isBranchRestricted' => $this->branchRestrictedRole(),
        ]);
    }

    public function storeFeedback(Request $request, mixed $branchOrInvoice, Invoice|string|int|null $nestedInvoice = null): RedirectResponse
    {
        $invoice = $this->resolveInvoice($branchOrInvoice, $nestedInvoice);
        $this->authorizeInvoice($invoice, $request);

        abort_if((float) $invoice->pending_amount <= 0, 422, 'This invoice is already fully collected.');

        $validated = $request->validate([
            'contact_status' => ['required', Rule::in(['contacted', 'no_answer', 'promised', 'disputed', 'callback', 'other'])],
            'feedback' => ['required', 'string', 'max:3000'],
            'next_follow_up_date' => ['nullable', 'date'],
        ]);

        InvoiceCollectionFollowup::create([
            'business_id' => $this->businessId(),
            'branch_id' => $invoice->branch_id,
            'invoice_id' => $invoice->id,
            'contact_status' => $validated['contact_status'],
            'feedback' => trim($validated['feedback']),
            'contacted_at' => now(),
            'next_follow_up_date' => $validated['next_follow_up_date'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Collection feedback updated successfully.');
    }

    protected function resolveInvoice(mixed $branchOrInvoice, Invoice|string|int|null $nestedInvoice): Invoice
    {
        if ($branchOrInvoice instanceof Invoice) {
            return $branchOrInvoice;
        }

        if ($nestedInvoice instanceof Invoice) {
            return $nestedInvoice;
        }

        return Invoice::query()->findOrFail((int) ($nestedInvoice ?: $branchOrInvoice));
    }

    protected function authorizeInvoice(Invoice $invoice, Request $request): void
    {
        abort_unless((int) $invoice->business_id === $this->businessId(), 403);

        $activeBranchId = $this->activeBranchId($request);
        if ($this->branchRestrictedRole() && $activeBranchId) {
            abort_unless((int) $invoice->branch_id === (int) $activeBranchId, 403);
        }
    }

    protected function visibleBranches(Request $request)
    {
        return Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->when(
                $this->branchRestrictedRole() && $this->activeBranchId($request),
                fn ($query) => $query->whereKey($this->activeBranchId($request)),
            )
            ->orderBy('name')
            ->get();
    }

    protected function routeParams(Request $request, ?int $branchId = null): array
    {
        return $this->rolePrefix() === 'admin'
            ? []
            : ['branch' => $branchId ?: $this->activeBranchId($request)];
    }
}
