<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Dealer;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Support\RoleBranchSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DealerController extends Controller
{
    use RoleBranchSupport;

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    public function index(Request $request): View
    {
        $partyType = $this->partyType($request);

        $query = Dealer::query()
            ->with(['branch'])
            ->withSum('invoices as total_purchase_amount', 'grand_total')
            ->withSum('invoices as total_paid_amount', 'paid_amount')
            ->withSum('invoices as total_pending_amount', 'pending_amount')
            ->where('business_id', $this->businessId())
            ->where('party_type', $partyType);

        $activeBranchId = $this->activeBranchId($request);
        if ($partyType === 'vendor' && $this->branchRestrictedRole() && $activeBranchId) {
            $query->where(function ($nested) use ($activeBranchId) {
                $nested->where('branch_id', $activeBranchId)
                    ->orWhereNull('branch_id');
            });
        } elseif ($partyType === 'vendor' && $request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('state')) {
            $query->where('state', $request->state);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->boolean('status'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($nested) use ($search) {
                $nested->where('dealer_code', 'like', "%{$search}%")
                    ->orWhere('business_name', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('gstin', 'like', "%{$search}%");
            });
        }

        $dealers = $query->latest('id')->paginate(20)->withQueryString();
        $summary = $this->dealerSummary($request);

        $states = Dealer::query()
            ->where('business_id', $this->businessId())
            ->where('party_type', $partyType)
            ->whereNotNull('state')
            ->where('state', '!=', '')
            ->distinct()
            ->orderBy('state')
            ->pluck('state');

        return view('admin.dealers.index', [
            'dealers' => $dealers,
            'summary' => $summary,
            'states' => $states,
            'branches' => $this->visibleBranches($request),
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request),
            'isBranchRestricted' => $this->branchRestrictedRole(),
            'canManageDealers' => $this->canManageDealers(),
            'partyType' => $partyType,
            'partyLabel' => $this->partyLabel($partyType),
            'resourceName' => $this->resourceName($partyType),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($this->canManageDealers(), 403);

        return view('admin.dealers.create', [
            'dealer' => new Dealer([
                'party_type' => $this->partyType($request),
                'status' => true,
                'country' => 'India',
                'payment_terms_days' => 0,
                'opening_balance' => 0,
                'credit_limit' => 0,
                'tds_enabled' => false,
                'default_tds_percent' => 0,
            ]),
            'branches' => $this->visibleBranches($request),
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request),
            'partyType' => $this->partyType($request),
            'partyLabel' => $this->partyLabel($this->partyType($request)),
            'resourceName' => $this->resourceName($this->partyType($request)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->canManageDealers(), 403);

        $partyType = $this->partyType($request);
        $request->merge(['party_type' => $partyType]);
        $validated = $this->validateDealer($request);
        $branchId = in_array($partyType, ['dealer', 'reseller'], true)
            ? null
            : $this->resolvedBranchId($request, $validated['branch_id'] ?? null);
        if ($partyType === 'vendor' && $request->filled('branch_id') && ! $branchId) {
            return back()->withInput()->with('error', 'Selected branch is invalid.');
        }

        DB::transaction(function () use ($request, $validated, $branchId, $partyType) {
            $applicationPath = $request->hasFile('application_file')
                ? $request->file('application_file')->store('dealer-applications', 'public')
                : null;

            Dealer::create([
                'business_id' => $this->businessId(),
                'branch_id' => $branchId,
                'dealer_code' => $this->generateDealerCode($branchId, (string) $validated['business_name']),
                'party_type' => $validated['party_type'] ?? $partyType,
                'business_name' => Str::upper((string) $validated['business_name']),
                'type_of_business' => $validated['type_of_business'] ?? null,
                'year_established' => $validated['year_established'] ?? null,
                'contact_person' => $validated['contact_person'] ?? null,
                'designation' => $validated['designation'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'alternate_phone' => $validated['alternate_phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'gstin' => ! empty($validated['gstin']) ? Str::upper((string) $validated['gstin']) : null,
                'pan_no' => ! empty($validated['pan_no']) ? Str::upper((string) $validated['pan_no']) : null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'pin_code' => $validated['pin_code'] ?? null,
                'country' => $validated['country'] ?? null,
                'billing_address' => $validated['billing_address'] ?? null,
                'shipping_address' => $validated['shipping_address'] ?? null,
                'current_business_activity' => $validated['current_business_activity'] ?? null,
                'existing_brands' => $validated['existing_brands'] ?? null,
                'monthly_turnover' => $validated['monthly_turnover'] ?? null,
                'experience_years' => $validated['experience_years'] ?? null,
                'opening_balance' => round((float) ($validated['opening_balance'] ?? 0), 2),
                'credit_limit' => round((float) ($validated['credit_limit'] ?? 0), 2),
                'payment_terms_days' => (int) ($validated['payment_terms_days'] ?? 0),
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_ifsc' => ! empty($validated['bank_ifsc']) ? Str::upper((string) $validated['bank_ifsc']) : null,
                'credit_requirement' => $validated['credit_requirement'] ?? null,
                'application_path' => $applicationPath,
                'document_checklist' => $request->input('document_checklist', []),
                'tds_enabled' => $request->boolean('tds_enabled'),
                'default_tds_percent' => round((float) ($validated['default_tds_percent'] ?? 0), 2),
                'notes' => $validated['notes'] ?? null,
                'status' => $request->boolean('status', true),
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route($this->rolePrefix().'.'.$this->resourceName($partyType).'.index', $this->routeParams($request, $branchId))
            ->with('success', $this->partyLabel($partyType).' created successfully.');
    }

    public function show(Request $request, mixed $branchOrDealer, ?Dealer $dealer = null): View
    {
        $dealer = $this->resolveDealerFromRoute($branchOrDealer, $dealer);
        $this->authorizeDealer($dealer, $request);
        $partyType = $this->partyType($request, $dealer);

        $dealer->load(['branch', 'creator']);
        $salesSummary = Invoice::query()
            ->where('business_id', $this->businessId())
            ->where('dealer_id', $dealer->id)
            ->selectRaw('
                COUNT(*) as invoice_count,
                COALESCE(SUM(grand_total), 0) as total_sales,
                COALESCE(SUM(paid_amount), 0) as total_paid,
                COALESCE(SUM(pending_amount), 0) as total_pending
            ')
            ->first();

        $invoiceQuery = Invoice::query()
            ->where('business_id', $this->businessId())
            ->where('dealer_id', $dealer->id)
            ->with('branch')
            ->latest('document_date')
            ->latest('id');

        $invoices = $invoiceQuery->paginate(10)->withQueryString();

        $stockSummary = DB::table('invoice_items')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.business_id', $this->businessId())
            ->where('invoices.dealer_id', $dealer->id)
            ->selectRaw('
                COALESCE(NULLIF(invoice_items.item_name, ""), "Item") as item_name,
                COALESCE(NULLIF(invoice_items.model_number, ""), "-") as model_number,
                COALESCE(NULLIF(invoice_items.hsn_code, ""), "-") as hsn_code,
                COALESCE(SUM(invoice_items.qty), 0) as total_qty,
                COALESCE(SUM(invoice_items.taxable_value), 0) as taxable_total,
                COALESCE(SUM(invoice_items.line_total), 0) as line_total
            ')
            ->groupBy('invoice_items.item_name', 'invoice_items.model_number', 'invoice_items.hsn_code')
            ->orderBy('item_name')
            ->get();

        $paymentHistory = InvoicePayment::query()
            ->with(['invoice', 'branch', 'creator'])
            ->where('business_id', $this->businessId())
            ->where('dealer_id', $dealer->id)
            ->latest('payment_date')
            ->latest('id')
            ->paginate(10, ['*'], 'payments_page')
            ->withQueryString();

        $creditDetails = [
            'opening_balance' => (float) ($dealer->opening_balance ?? 0),
            'credit_limit' => (float) ($dealer->credit_limit ?? 0),
            'invoice_pending' => (float) ($salesSummary->total_pending ?? 0),
        ];
        $creditDetails['current_outstanding'] = $creditDetails['opening_balance'] + $creditDetails['invoice_pending'];
        $creditDetails['available_credit'] = max(0, $creditDetails['credit_limit'] - $creditDetails['current_outstanding']);

        return view('admin.dealers.show', [
            'dealer' => $dealer,
            'salesSummary' => $salesSummary,
            'invoices' => $invoices,
            'stockSummary' => $stockSummary,
            'paymentHistory' => $paymentHistory,
            'creditDetails' => $creditDetails,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request, $dealer->branch_id),
            'canManageDealers' => $this->canManageDealers(),
            'partyType' => $partyType,
            'partyLabel' => $this->partyLabel($partyType),
            'resourceName' => $this->resourceName($partyType),
        ]);
    }

    public function edit(Request $request, mixed $branchOrDealer, ?Dealer $dealer = null): View
    {
        $dealer = $this->resolveDealerFromRoute($branchOrDealer, $dealer);
        abort_unless($this->canManageDealers(), 403);
        $this->authorizeDealer($dealer, $request);
        $partyType = $this->partyType($request, $dealer);

        return view('admin.dealers.edit', [
            'dealer' => $dealer,
            'branches' => $this->visibleBranches($request),
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request, $dealer->branch_id),
            'partyType' => $partyType,
            'partyLabel' => $this->partyLabel($partyType),
            'resourceName' => $this->resourceName($partyType),
        ]);
    }

    public function update(Request $request, mixed $branchOrDealer, ?Dealer $dealer = null): RedirectResponse
    {
        $dealer = $this->resolveDealerFromRoute($branchOrDealer, $dealer);
        abort_unless($this->canManageDealers(), 403);
        $this->authorizeDealer($dealer, $request);

        $partyType = $this->partyType($request, $dealer);
        $request->merge(['party_type' => $partyType]);
        $validated = $this->validateDealer($request, $dealer->id);
        $branchId = in_array($partyType, ['dealer', 'reseller'], true)
            ? null
            : $this->resolvedBranchId($request, $validated['branch_id'] ?? $dealer->branch_id);
        if ($partyType === 'vendor' && $request->filled('branch_id') && ! $branchId) {
            return back()->withInput()->with('error', 'Selected branch is invalid.');
        }

        DB::transaction(function () use ($request, $validated, $branchId, $dealer) {
            $applicationPath = $dealer->application_path;

            if ($request->boolean('remove_application') && $applicationPath) {
                Storage::disk('public')->delete($applicationPath);
                $applicationPath = null;
            }

            if ($request->hasFile('application_file')) {
                if ($applicationPath) {
                    Storage::disk('public')->delete($applicationPath);
                }
                $applicationPath = $request->file('application_file')->store('dealer-applications', 'public');
            }

            $dealer->update([
                'branch_id' => $branchId,
                'party_type' => $validated['party_type'] ?? $partyType,
                'business_name' => Str::upper((string) $validated['business_name']),
                'type_of_business' => $validated['type_of_business'] ?? null,
                'year_established' => $validated['year_established'] ?? null,
                'contact_person' => $validated['contact_person'] ?? null,
                'designation' => $validated['designation'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'alternate_phone' => $validated['alternate_phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'gstin' => ! empty($validated['gstin']) ? Str::upper((string) $validated['gstin']) : null,
                'pan_no' => ! empty($validated['pan_no']) ? Str::upper((string) $validated['pan_no']) : null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'pin_code' => $validated['pin_code'] ?? null,
                'country' => $validated['country'] ?? null,
                'billing_address' => $validated['billing_address'] ?? null,
                'shipping_address' => $validated['shipping_address'] ?? null,
                'current_business_activity' => $validated['current_business_activity'] ?? null,
                'existing_brands' => $validated['existing_brands'] ?? null,
                'monthly_turnover' => $validated['monthly_turnover'] ?? null,
                'experience_years' => $validated['experience_years'] ?? null,
                'opening_balance' => round((float) ($validated['opening_balance'] ?? 0), 2),
                'credit_limit' => round((float) ($validated['credit_limit'] ?? 0), 2),
                'payment_terms_days' => (int) ($validated['payment_terms_days'] ?? 0),
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'bank_ifsc' => ! empty($validated['bank_ifsc']) ? Str::upper((string) $validated['bank_ifsc']) : null,
                'credit_requirement' => $validated['credit_requirement'] ?? null,
                'application_path' => $applicationPath,
                'document_checklist' => $request->input('document_checklist', []),
                'tds_enabled' => $request->boolean('tds_enabled'),
                'default_tds_percent' => round((float) ($validated['default_tds_percent'] ?? 0), 2),
                'notes' => $validated['notes'] ?? null,
                'status' => $request->boolean('status', true),
            ]);
        });

        return redirect()
            ->route(
                $this->rolePrefix().'.'.$this->resourceName($partyType).'.show',
                $this->routeParams($request, $branchId) + ['dealer' => $dealer->id]
            )
            ->with('success', $this->partyLabel($partyType).' updated successfully.');
    }

    public function destroy(Request $request, mixed $branchOrDealer, ?Dealer $dealer = null): RedirectResponse
    {
        $dealer = $this->resolveDealerFromRoute($branchOrDealer, $dealer);
        abort_unless($this->canManageDealers(), 403);
        $this->authorizeDealer($dealer, $request);

        if ($dealer->application_path) {
            Storage::disk('public')->delete($dealer->application_path);
        }

        $branchId = $dealer->branch_id;
        $partyType = $this->partyType($request, $dealer);
        $dealer->delete();

        return redirect()
            ->route($this->rolePrefix().'.'.$this->resourceName($partyType).'.index', $this->routeParams($request, $branchId))
            ->with('success', $this->partyLabel($partyType).' deleted successfully.');
    }

    public function toggleStatus(Request $request, mixed $branchOrDealer, ?Dealer $dealer = null): RedirectResponse
    {
        $dealer = $this->resolveDealerFromRoute($branchOrDealer, $dealer);
        abort_unless($this->canManageDealers(), 403);
        $this->authorizeDealer($dealer, $request);

        $dealer->update(['status' => ! $dealer->status]);

        return back()->with('success', $this->partyLabel($this->partyType($request, $dealer)).' status updated successfully.');
    }

    protected function validateDealer(Request $request, ?int $dealerId = null): array
    {
        return $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'party_type' => ['required', 'in:dealer,vendor,reseller'],
            'business_name' => ['required', 'string', 'max:255'],
            'type_of_business' => ['nullable', 'string', 'max:255'],
            'year_established' => ['nullable', 'string', 'max:20'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gstin' => ['nullable', 'string', 'size:15'],
            'pan_no' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'pin_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:120'],
            'billing_address' => ['nullable', 'string'],
            'shipping_address' => ['nullable', 'string'],
            'current_business_activity' => ['nullable', 'string'],
            'existing_brands' => ['nullable', 'string'],
            'monthly_turnover' => ['nullable', 'string', 'max:50'],
            'experience_years' => ['nullable', 'string', 'max:50'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_ifsc' => ['nullable', 'string', 'max:30'],
            'credit_requirement' => ['nullable', 'string', 'max:255'],
            'document_checklist' => ['nullable', 'array'],
            'document_checklist.*' => ['nullable', 'string', 'max:80'],
            'tds_enabled' => ['nullable', 'boolean'],
            'default_tds_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'application_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'remove_application' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ]);
    }

    protected function authorizeDealer(Dealer $dealer, Request $request): void
    {
        abort_unless((int) $dealer->business_id === $this->businessId(), 403);
        abort_unless($dealer->party_type === $this->partyType($request, $dealer), 404);

        $activeBranchId = $this->activeBranchId($request);
        if ($dealer->party_type === 'vendor' && $this->branchRestrictedRole() && $activeBranchId && $dealer->branch_id && (int) $dealer->branch_id !== (int) $activeBranchId) {
            abort(403);
        }
    }

    protected function resolvedBranchId(Request $request, ?int $requestedBranchId = null): ?int
    {
        if ($this->branchRestrictedRole()) {
            return $this->activeBranchId($request);
        }

        if (! $requestedBranchId) {
            return null;
        }

        return Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->whereKey($requestedBranchId)
            ->value('id');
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

    protected function canManageDealers(): bool
    {
        return in_array($this->rolePrefix(), ['admin', 'store-manager', 'billing', 'sales', 'auditor'], true);
    }

    protected function dealerSummary(Request $request): array
    {
        $partyType = $this->partyType($request);
        $query = Dealer::query()
            ->where('business_id', $this->businessId())
            ->where('party_type', $partyType);

        $activeBranchId = $this->activeBranchId($request);
        if ($partyType === 'vendor' && $this->branchRestrictedRole() && $activeBranchId) {
            $query->where(function ($nested) use ($activeBranchId) {
                $nested->where('branch_id', $activeBranchId)
                    ->orWhereNull('branch_id');
            });
        } elseif ($partyType === 'vendor' && $request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        return [
            'total_dealers' => (clone $query)->count(),
            'active_dealers' => (clone $query)->where('status', true)->count(),
            'credit_limit_total' => (float) (clone $query)->sum('credit_limit'),
            'opening_balance_total' => (float) (clone $query)->sum('opening_balance'),
            'purchase_total' => (float) Invoice::query()
                ->where('business_id', $this->businessId())
                ->when($this->branchRestrictedRole() && $activeBranchId, fn ($invoiceQuery) => $invoiceQuery->where('branch_id', $activeBranchId))
                ->when(! $this->branchRestrictedRole() && $request->filled('branch_id'), fn ($invoiceQuery) => $invoiceQuery->where('branch_id', (int) $request->branch_id))
                ->whereIn('dealer_id', (clone $query)->pluck('id'))
                ->sum('grand_total'),
            'paid_total' => (float) Invoice::query()
                ->where('business_id', $this->businessId())
                ->when($this->branchRestrictedRole() && $activeBranchId, fn ($invoiceQuery) => $invoiceQuery->where('branch_id', $activeBranchId))
                ->when(! $this->branchRestrictedRole() && $request->filled('branch_id'), fn ($invoiceQuery) => $invoiceQuery->where('branch_id', (int) $request->branch_id))
                ->whereIn('dealer_id', (clone $query)->pluck('id'))
                ->sum('paid_amount'),
            'pending_total' => (float) Invoice::query()
                ->where('business_id', $this->businessId())
                ->when($this->branchRestrictedRole() && $activeBranchId, fn ($invoiceQuery) => $invoiceQuery->where('branch_id', $activeBranchId))
                ->when(! $this->branchRestrictedRole() && $request->filled('branch_id'), fn ($invoiceQuery) => $invoiceQuery->where('branch_id', (int) $request->branch_id))
                ->whereIn('dealer_id', (clone $query)->pluck('id'))
                ->sum('pending_amount'),
        ];
    }

    protected function partyType(Request $request, ?Dealer $dealer = null): string
    {
        $routeName = (string) $request->route()?->getName();

        if (str_contains($routeName, '.vendors.')) {
            return 'vendor';
        }

        if (str_contains($routeName, '.resellers.')) {
            return 'reseller';
        }

        if (str_contains($routeName, '.dealers.')) {
            return 'dealer';
        }

        return in_array($dealer?->party_type, ['vendor', 'reseller'], true) ? $dealer->party_type : 'dealer';
    }

    protected function partyLabel(string $partyType): string
    {
        return match ($partyType) {
            'vendor' => 'Vendor',
            'reseller' => 'Reseller',
            default => 'Dealer',
        };
    }

    protected function resourceName(string $partyType): string
    {
        return match ($partyType) {
            'vendor' => 'vendors',
            'reseller' => 'resellers',
            default => 'dealers',
        };
    }

    protected function generateDealerCode(?int $branchId, string $dealerBusinessName): string
    {
        $business = auth()->user()->business;
        $businessPrefix = $this->initials($business?->code ?: $business?->name ?: 'BIZ', 4);

        $branch = $branchId
            ? Branch::query()->where('business_id', $this->businessId())->find($branchId)
            : null;
        $locationPrefix = $this->initials(
            $branch?->city ?: $branch?->name ?: (string) ($business?->city ?: $business?->state ?: 'GEN'),
            4
        );
        $dealerPrefix = $this->initials($dealerBusinessName, 4);
        $sequence = str_pad((string) ((Dealer::where('business_id', $this->businessId())->max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);

        return implode('-', array_filter([$businessPrefix, $locationPrefix, $dealerPrefix, $sequence]));
    }

    protected function initials(string $value, int $limit = 4): string
    {
        $parts = preg_split('/[^A-Za-z0-9]+/', Str::upper(trim($value))) ?: [];
        $initials = collect($parts)
            ->filter()
            ->map(fn ($part) => Str::substr($part, 0, 1))
            ->implode('');

        if ($initials === '') {
            $initials = Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]+/', '', $value), 0, $limit));
        }

        return Str::substr($initials, 0, $limit) ?: 'GEN';
    }

    protected function resolveDealerFromRoute(mixed $branchOrDealer, ?Dealer $dealer = null): Dealer
    {
        if ($branchOrDealer instanceof Dealer) {
            return $branchOrDealer;
        }

        abort_unless($dealer instanceof Dealer, 404);

        return $dealer;
    }
}
