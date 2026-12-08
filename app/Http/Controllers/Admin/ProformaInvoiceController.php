<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\DocumentEditLog;
use App\Models\MarketingPerson;
use App\Models\Product;
use App\Models\ProformaInvoice;
use App\Services\CreditInvoiceGuard;
use App\Services\DocumentAttachmentService;
use App\Services\DocumentCalculationService;
use App\Services\DocumentEditLogService;
use App\Services\InvoiceDeletionService;
use App\Services\InvoiceFormatService;
use App\Services\ProductPriceService;
use App\Services\ProformaConversionService;
use App\Services\SerialNumberService;
use App\Services\WarrantyPdfService;
use App\Support\AmountInWords;
use App\Support\DocumentFormInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ProformaInvoiceController extends Controller
{
    public function __construct(
        protected DocumentCalculationService $documentCalculationService,
        protected ProductPriceService $productPriceService,
        protected InvoiceDeletionService $invoiceDeletionService,
        protected CreditInvoiceGuard $creditInvoiceGuard,
        protected ProformaConversionService $proformaConversionService,
        protected InvoiceFormatService $invoiceFormatService,
        protected DocumentEditLogService $documentEditLogService,
        protected SerialNumberService $serialNumberService,
        protected WarrantyPdfService $warrantyPdfService,
        protected DocumentAttachmentService $documentAttachmentService,
    ) {}

    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Auditor')) {
            return 'auditor';
        }
        if ($user->hasRole('Billing')) {
            return 'billing';
        }
        if ($user->hasRole('Sales')) {
            return 'sales';
        }
        if ($user->hasRole('Store Manager')) {
            return 'store-manager';
        }
        if ($user->hasRole('Directors')) {
            return 'directors';
        }
        if ($user->hasRole('Accounts')) {
            return 'accounts';
        }
        if ($user->hasRole('CRM')) {
            return 'crm';
        }
        if ($user->hasRole('Delivery')) {
            return 'delivery';
        }

        return 'admin';
    }

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function isAdminTypeRole(): bool
    {
        return in_array($this->rolePrefix(), ['admin', 'directors', 'accounts', 'auditor'], true);
    }

    protected function activeBranchId(): ?int
    {
        if (request()->route('branch')) {
            $branch = request()->route('branch');

            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        $user = auth()->user();
        if ($user) {
            return $user->preferredBranchId(session()->has('active_branch_id') ? (int) session('active_branch_id') : null);
        }

        return Branch::where('business_id', $this->businessId())
            ->where('status', 1)
            ->orderBy('id')
            ->value('id');
    }

    protected function availableBranches()
    {
        $branches = Branch::where('business_id', $this->businessId())
            ->where('status', 1)
            ->orderBy('name')
            ->get();

        if (! $this->isAdminTypeRole()) {
            $branches = $branches->where('id', $this->activeBranchId())->values();
        }

        return $branches;
    }

    protected function ensureBranchAllowed(int $branchId): void
    {
        $exists = Branch::where('business_id', $this->businessId())
            ->where('id', $branchId)
            ->where('status', 1)
            ->exists();

        abort_unless($exists, 403);

        if (! $this->isAdminTypeRole()) {
            abort_unless((int) $this->activeBranchId() === $branchId, 403);
        }
    }

    protected function ensureProformaAccessible(ProformaInvoice $proformaInvoice): void
    {
        abort_unless((int) $proformaInvoice->business_id === $this->businessId(), 403);

        if (! $this->isAdminTypeRole()) {
            abort_unless((int) $proformaInvoice->branch_id === (int) $this->activeBranchId(), 403);
        }
    }

    protected function resolveProformaInvoice(
        ProformaInvoice|Branch|string|int $proformaInvoice,
        ProformaInvoice|string|int|null $nestedProformaInvoice = null
    ): ProformaInvoice {
        if ($proformaInvoice instanceof ProformaInvoice) {
            return $proformaInvoice;
        }

        if ($nestedProformaInvoice instanceof ProformaInvoice) {
            return $nestedProformaInvoice;
        }

        $id = $nestedProformaInvoice ?: $proformaInvoice;

        return ProformaInvoice::query()->findOrFail((int) $id);
    }

    protected function routeParams(?int $branchId = null, array $extra = []): array
    {
        $params = $this->rolePrefix() === 'admin'
            ? []
            : ['branch' => $branchId ?: $this->activeBranchId()];

        return array_merge($params, $extra);
    }

    protected function businessBankDetails(): array
    {
        $business = auth()->user()->business;

        return [
            'bank_name' => $business?->bank_name,
            'bank_account_name' => $business?->bank_account_name,
            'bank_account_no' => $business?->bank_account_number,
            'bank_ifsc' => $business?->bank_ifsc,
            'upi_id' => $business?->upi_id,
        ];
    }

    protected function applyBusinessBankDetails(ProformaInvoice $proformaInvoice): void
    {
        foreach ($this->businessBankDetails() as $field => $value) {
            $proformaInvoice->{$field} = $value;
        }
    }

    protected function availableDealers(?int $branchId = null)
    {
        return Dealer::query()
            ->where('business_id', $this->businessId())
            ->whereIn('party_type', ['dealer', 'reseller'])
            ->where('status', true)
            ->orderBy('business_name')
            ->get();
    }

    protected function availableMarketingPeople()
    {
        return MarketingPerson::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->orderBy('name')
            ->get(['id', 'name', 'employee_id', 'team', 'status']);
    }

    protected function resolveMarketingPerson(Request $request): ?MarketingPerson
    {
        if (! $request->filled('marketing_person_id')) {
            return null;
        }

        return MarketingPerson::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->findOrFail((int) $request->marketing_person_id);
    }

    protected function resolveDealer(Request $request, int $branchId): ?Dealer
    {
        if (! $request->filled('dealer_id')) {
            return null;
        }

        $dealer = Dealer::query()
            ->where('business_id', $this->businessId())
            ->whereIn('party_type', ['dealer', 'reseller'])
            ->whereKey((int) $request->dealer_id)
            ->first();

        if (! $dealer) {
            throw new \RuntimeException('Selected dealer is invalid.');
        }

        return $dealer;
    }

    public function index(Request $request)
    {
        $query = ProformaInvoice::with(['customer', 'branch', 'creator', 'convertedInvoice'])
            ->where('business_id', $this->businessId());

        if ($this->isAdminTypeRole()) {
            if ($request->filled('branch')) {
                $query->where('branch_id', (int) $request->branch);
            }
        } else {
            $query->where('branch_id', (int) $this->activeBranchId());
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($q) use ($search) {
                $q->where('document_no', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('marketer_id', 'like', "%{$search}%")
                    ->orWhere('lead_source', 'like', "%{$search}%");
            });
        }

        $proformaInvoices = $query->latest('id')->paginate(15)->withQueryString();
        $branches = $this->availableBranches();

        return view('admin.proforma.index', compact('proformaInvoices', 'branches'));
    }

    public function create(Request $request)
    {
        $branches = $this->availableBranches();
        $selectedBranchId = null;

        if ($request->filled('branch')) {
            $selectedBranchId = (int) $request->branch;
            $this->ensureBranchAllowed($selectedBranchId);
        } elseif ($request->filled('branch_id')) {
            $selectedBranchId = (int) $request->branch_id;
            $this->ensureBranchAllowed($selectedBranchId);
        } elseif (old('branch_id')) {
            $selectedBranchId = (int) old('branch_id');
            $this->ensureBranchAllowed($selectedBranchId);
        } elseif (! $this->isAdminTypeRole() && $branches->count() >= 1) {
            $selectedBranchId = (int) ($branches->first()->id ?? null);
        } else {
            $routeBranch = request()->route('branch');
            if ($routeBranch) {
                $selectedBranchId = is_object($routeBranch) ? (int) $routeBranch->id : (int) $routeBranch;
                if ($selectedBranchId > 0) {
                    $this->ensureBranchAllowed($selectedBranchId);
                }
            }
        }

        $products = collect();

        if ($selectedBranchId) {
            $products = Product::with(['unit', 'category'])
                ->where('business_id', $this->businessId())
                ->where('branch_id', $selectedBranchId)
                ->where('status', true)
                ->orderBy('name')
                ->get();
        }

        $dealers = $this->availableDealers($selectedBranchId);
        $marketingPeople = $this->availableMarketingPeople();

        return view('admin.proforma.create', compact('products', 'branches', 'selectedBranchId', 'dealers', 'marketingPeople'));
    }

    public function store(Request $request)
    {
        $this->mergeItemsFromPayload($request);
        $this->applyDefaultPriceTypes($request);
        $this->normalizeLeadTime($request);
        $this->creditInvoiceGuard->normalize($request);
        $this->normalizeConditionalBillingFields($request);

        if (! $request->filled('branch_id')) {
            $routeBranch = $request->route('branch');
            $fallbackBranchId = (int) (
                $request->query('branch')
                ?: (is_object($routeBranch) ? ($routeBranch->id ?? 0) : $routeBranch)
                ?: $this->activeBranchId()
            );

            if ($fallbackBranchId > 0) {
                $request->merge(['branch_id' => $fallbackBranchId]);
            }
        }

        $validated = $this->validateProforma($request);

        $this->warrantyPdfService->validateSelection(
            $request->boolean('attach_warranty_letter'),
            auth()->user()->business,
        );

        DB::beginTransaction();

        try {
            $branchId = (int) $validated['branch_id'];
            $this->ensureBranchAllowed($branchId);

            $customer = $this->createOrUpdateCustomerFromRequest($request, $branchId);
            $dealer = $this->resolveDealer($request, $branchId);
            $marketingPerson = $this->resolveMarketingPerson($request);
            $invoiceFormat = $this->invoiceFormatService->resolveForItems($validated['items'], $this->businessId(), $branchId);
            $documentNo = $this->generateDocumentNo($branchId);

            $taxLabel = $this->resolveProformaTaxLabel($request);

            $proformaInvoice = ProformaInvoice::create([
                'business_id' => $this->businessId(),
                'branch_id' => $branchId,
                'customer_id' => $customer?->id,
                ...(Schema::hasColumn('proforma_invoices', 'dealer_id') ? ['dealer_id' => $dealer?->id] : []),
                'marketing_person_id' => $marketingPerson?->id,
                'marketer_id' => $marketingPerson?->employee_id ?: ($validated['marketer_id'] ?? null),
                'lead_source' => $validated['lead_source'] ?? null,
                'invoice_format' => $invoiceFormat,
                'payment_type' => $validated['payment_type'],
                'credit_period_days' => ($validated['payment_mode'] ?? null) === 'CREDIT' ? (int) $validated['credit_period_days'] : null,
                'attach_warranty_letter' => $request->boolean('attach_warranty_letter'),
                'lead_time' => $validated['lead_time'] ?? null,
                'cash_discount' => $dealer ? round((float) ($validated['cash_discount'] ?? 0), 2) : 0,
                'sales_person_name' => $marketingPerson?->name ?: ($validated['marketing_person_name'] ?? $customer?->marketing_person_name ?? null),
                'marketing_person_name' => $marketingPerson?->name ?: ($validated['marketing_person_name'] ?? $customer?->marketing_person_name ?? null),
                'document_no' => $documentNo,
                'document_date' => $validated['document_date'],
                'expiry_date' => $validated['expiry_date'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'customer_gstin' => $request->customer_gstin,
                'customer_state' => $request->customer_state,
                'customer_pan' => $request->customer_pan,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'dispatch_address' => $request->dispatch_address,
                'dispatch_from_address' => $request->dispatch_from_address,
                'shipping_name' => $request->shipping_name,
                'status' => $request->status ?? 'draft',
                'payment_mode' => $request->payment_mode,
                'paid_amount' => round((float) ($request->paid_amount ?? 0), 2),
                'payment_details' => $request->payment_details,
                'notes' => $request->notes,
                'terms' => $request->terms,
                'courier_charge' => round((float) ($request->courier_charge ?? 0), 2),
                'installation_charge' => round((float) ($request->installation_charge ?? 0), 2),
                'transport_charge' => round((float) ($request->transport_charge ?? 0), 2),
                'freight_charge' => round((float) ($request->freight_charge ?? 0), 2),
                'packing_charge' => round((float) ($request->packing_charge ?? 0), 2),
                'wooden_packing_charge' => round((float) ($request->wooden_packing_charge ?? 0), 2),
                ...$this->businessBankDetails(),
                'tax_label' => $taxLabel,
                'overall_tax_percent' => 18,
                'created_by' => auth()->id(),
            ]);

            [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff, $taxableTotal] = $this->saveItems(
                $proformaInvoice,
                $validated['items'],
                $branchId
            );
            $proformaInvoice->cash_discount = $this->documentCalculationService->validateCashDiscount(
                $dealer?->party_type,
                (float) ($validated['cash_discount'] ?? 0),
                (float) ($grandTotal - $roundOff),
            );
            [$discountTotal, $taxTotal, $taxableTotal, $rawItemsTotal] = $this->documentCalculationService->applyCashDiscountToTotals(
                $discountTotal,
                $taxTotal,
                $taxableTotal,
                $grandTotal,
                $roundOff,
                (float) $proformaInvoice->cash_discount,
            );
            [$grandTotal, $roundOff, $additionalChargesTax] = $this->applyAdditionalCharges(
                $rawItemsTotal,
                0,
                $proformaInvoice,
            );

            $proformaInvoice->update([
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'additional_charges_tax' => $additionalChargesTax,
                'tax_total' => round($taxTotal + $additionalChargesTax, 2),
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'amount_in_words' => AmountInWords::convert((float) $grandTotal),
            ]);

            $this->documentAttachmentService->sync(
                $proformaInvoice,
                $request->file('warranty_files', []),
                $request->input('remove_warranty_attachment_ids', []),
            );

            DB::commit();

            return redirect()
                ->route(
                    $this->rolePrefix().'.proforma.show',
                    $this->routeParams((int) $proformaInvoice->branch_id, ['proformaInvoice' => $proformaInvoice->id]),
                )
                ->with('success', 'Proforma invoice created successfully. Stock not reduced.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Proforma invoice creation failed: '.$e->getMessage());
        }
    }

    public function show(ProformaInvoice|Branch|string|int $proformaInvoice, ProformaInvoice|string|int|null $nestedProformaInvoice = null)
    {
        $proformaInvoice = $this->resolveProformaInvoice($proformaInvoice, $nestedProformaInvoice);
        $this->ensureProformaAccessible($proformaInvoice);

        $proformaInvoice->load(['items.product.unit', 'business', 'customer', 'branch', 'dealer', 'creator', 'convertedInvoice', 'marketingPerson', 'warrantyAttachments']);
        $this->applyBusinessBankDetails($proformaInvoice);
        $editLogs = DocumentEditLog::query()
            ->with('editor')
            ->where('document_type', ProformaInvoice::class)
            ->where('document_id', $proformaInvoice->id)
            ->latest()
            ->get();

        return view('admin.proforma.show', compact('proformaInvoice', 'editLogs'));
    }

    public function edit(ProformaInvoice|Branch|string|int $proformaInvoice, ProformaInvoice|string|int|null $nestedProformaInvoice = null)
    {
        $proformaInvoice = $this->resolveProformaInvoice($proformaInvoice, $nestedProformaInvoice);
        $this->ensureProformaAccessible($proformaInvoice);

        $proformaInvoice->load(['items.product', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);

        $columns = [
            'id',
            'business_id',
            'branch_id',
            'unit_id',
            'name',
            'model_no',
            'hsn_sac_code',
            'sales_price',
            'mrp',
            'dealer_price',
            'tax_percent',
            'current_stock',
            'status',
        ];

        foreach (['listing_price', 'reseller_price', 'price_15', 'price_20', 'price_25', 'price_30', 'price_40', 'price_50', 'price_55'] as $optionalPriceColumn) {
            if (Schema::hasColumn('products', $optionalPriceColumn)) {
                $columns[] = $optionalPriceColumn;
            }
        }

        $columns[] = 'invoice_group';
        $columns[] = 'is_serialized';
        $columns[] = 'image';

        $products = Product::with(['unit', 'category'])
            ->where('business_id', $this->businessId())
            ->where('branch_id', (int) $proformaInvoice->branch_id)
            ->where('status', true)
            ->orderBy('name')
            ->get($columns);

        $savedProducts = $proformaInvoice->items
            ->map(fn ($item) => $item->product)
            ->filter()
            ->unique('id');
        $products = $products
            ->concat($savedProducts->reject(fn ($product) => $products->contains('id', $product->id)))
            ->values();

        $branches = $this->availableBranches();
        $selectedBranchId = old('branch_id', $proformaInvoice->branch_id);
        $dealers = $this->availableDealers((int) $proformaInvoice->branch_id);
        $marketingPeople = $this->availableMarketingPeople();

        $editLogs = DocumentEditLog::query()
            ->with('editor')
            ->where('document_type', ProformaInvoice::class)
            ->where('document_id', $proformaInvoice->id)
            ->latest()
            ->get();

        return view('admin.proforma.create', compact(
            'products',
            'branches',
            'selectedBranchId',
            'dealers',
            'marketingPeople'
        ) + [
            'isEdit' => true,
            'editingProforma' => $proformaInvoice,
            'editLogs' => $editLogs,
            'proformaPrefill' => $this->prefillFromProforma($proformaInvoice),
        ]);
    }

    public function update(Request $request, ProformaInvoice|Branch|string|int $proformaInvoice, ProformaInvoice|string|int|null $nestedProformaInvoice = null)
    {
        $proformaInvoice = $this->resolveProformaInvoice($proformaInvoice, $nestedProformaInvoice);
        $this->ensureProformaAccessible($proformaInvoice);
        $this->mergeItemsFromPayload($request);
        $this->applyDefaultPriceTypes($request);
        $this->normalizeLeadTime($request);
        $this->creditInvoiceGuard->normalize($request);
        $this->normalizeConditionalBillingFields($request);

        if (! $request->filled('branch_id')) {
            $request->merge(['branch_id' => (int) ($proformaInvoice->branch_id ?: $this->activeBranchId())]);
        }

        $validated = $this->validateProforma($request);

        $this->warrantyPdfService->validateSelection(
            $request->boolean('attach_warranty_letter'),
            auth()->user()->business,
        );

        $proformaInvoice->load('items');
        $beforeSnapshot = DocumentEditLog::snapshot($proformaInvoice);

        DB::beginTransaction();

        try {
            $branchId = (int) $validated['branch_id'];
            $this->ensureBranchAllowed($branchId);

            $customer = $this->createOrUpdateCustomerFromRequest($request, $branchId);
            $dealer = $this->resolveDealer($request, $branchId);
            $marketingPerson = $this->resolveMarketingPerson($request);
            $invoiceFormat = $this->invoiceFormatService->resolveForItems($validated['items'], $this->businessId(), $branchId);

            $taxLabel = $this->resolveProformaTaxLabel($request);

            $proformaInvoice->update([
                'branch_id' => $branchId,
                'customer_id' => $customer?->id,
                ...(Schema::hasColumn('proforma_invoices', 'dealer_id') ? ['dealer_id' => $dealer?->id] : []),
                'marketing_person_id' => $marketingPerson?->id,
                'marketer_id' => $marketingPerson?->employee_id ?: ($validated['marketer_id'] ?? null),
                'lead_source' => $validated['lead_source'] ?? null,
                'invoice_format' => $invoiceFormat,
                'payment_type' => $validated['payment_type'],
                'credit_period_days' => ($validated['payment_mode'] ?? null) === 'CREDIT' ? (int) $validated['credit_period_days'] : null,
                'attach_warranty_letter' => $request->boolean('attach_warranty_letter'),
                'lead_time' => $validated['lead_time'] ?? null,
                'cash_discount' => $dealer ? round((float) ($validated['cash_discount'] ?? 0), 2) : 0,
                'sales_person_name' => $marketingPerson?->name ?: ($validated['marketing_person_name'] ?? $customer?->marketing_person_name ?? null),
                'marketing_person_name' => $marketingPerson?->name ?: ($validated['marketing_person_name'] ?? $customer?->marketing_person_name ?? null),
                'document_date' => $validated['document_date'],
                'expiry_date' => $validated['expiry_date'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'customer_gstin' => $request->customer_gstin,
                'customer_state' => $request->customer_state,
                'customer_pan' => $request->customer_pan,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'dispatch_address' => $request->dispatch_address,
                'dispatch_from_address' => $request->dispatch_from_address,
                'shipping_name' => $request->shipping_name,
                'status' => $request->status ?? $proformaInvoice->status,
                'payment_mode' => $request->payment_mode,
                'paid_amount' => round((float) ($request->paid_amount ?? 0), 2),
                'payment_details' => $request->payment_details,
                'notes' => $request->notes,
                'terms' => $request->terms,
                'courier_charge' => round((float) ($request->courier_charge ?? 0), 2),
                'installation_charge' => round((float) ($request->installation_charge ?? 0), 2),
                'transport_charge' => round((float) ($request->transport_charge ?? 0), 2),
                'freight_charge' => round((float) ($request->freight_charge ?? 0), 2),
                'packing_charge' => round((float) ($request->packing_charge ?? 0), 2),
                'wooden_packing_charge' => round((float) ($request->wooden_packing_charge ?? 0), 2),
                ...$this->businessBankDetails(),
                'tax_label' => $taxLabel,
                'overall_tax_percent' => 18,
            ]);

            $proformaInvoice->items()->delete();

            [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff, $taxableTotal] = $this->saveItems(
                $proformaInvoice,
                $validated['items'],
                $branchId
            );
            $proformaInvoice->cash_discount = $this->documentCalculationService->validateCashDiscount(
                $dealer?->party_type,
                (float) ($validated['cash_discount'] ?? 0),
                (float) ($grandTotal - $roundOff),
            );
            [$discountTotal, $taxTotal, $taxableTotal, $rawItemsTotal] = $this->documentCalculationService->applyCashDiscountToTotals(
                $discountTotal,
                $taxTotal,
                $taxableTotal,
                $grandTotal,
                $roundOff,
                (float) $proformaInvoice->cash_discount,
            );
            [$grandTotal, $roundOff, $additionalChargesTax] = $this->applyAdditionalCharges(
                $rawItemsTotal,
                0,
                $proformaInvoice,
            );

            $proformaInvoice->update([
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'additional_charges_tax' => $additionalChargesTax,
                'tax_total' => round($taxTotal + $additionalChargesTax, 2),
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'amount_in_words' => AmountInWords::convert((float) $grandTotal),
            ]);

            $this->documentAttachmentService->sync(
                $proformaInvoice,
                $request->file('warranty_files', []),
                $request->input('remove_warranty_attachment_ids', []),
            );

            DB::commit();

            try {
                $this->documentEditLogService->record($proformaInvoice, $beforeSnapshot, auth()->id());
            } catch (\Throwable $logError) {
                report($logError);
            }

            return redirect()
                ->route(
                    $this->rolePrefix().'.proforma.show',
                    $this->routeParams((int) $proformaInvoice->branch_id, ['proformaInvoice' => $proformaInvoice->id]),
                )
                ->withFragment('edit-history')
                ->with('success', 'Proforma invoice updated successfully. Stock not reduced.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Proforma invoice update failed: '.$e->getMessage());
        }
    }

    public function destroy(
        Request $request,
        ProformaInvoice|Branch|string|int $proformaInvoice,
        ProformaInvoice|string|int|null $nestedProformaInvoice = null,
    ) {
        abort_unless(auth()->user()->hasRole('Admin'), 403);

        $proformaInvoice = $this->resolveProformaInvoice($proformaInvoice, $nestedProformaInvoice);
        $this->ensureProformaAccessible($proformaInvoice);

        $validated = $request->validate([
            'deletion_reason' => ['required', 'string', 'max:2000'],
        ], [
            'deletion_reason.required' => 'A deletion reason is required.',
        ]);

        try {
            $this->invoiceDeletionService->deleteProforma(
                $proformaInvoice,
                trim($validated['deletion_reason']),
                auth()->user(),
            );

            return redirect()->route(
                'admin.proforma.index',
            )
                ->with('success', 'Proforma invoice deleted successfully.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Proforma invoice delete failed: '.$e->getMessage());
        }
    }

    public function moveToInvoice(ProformaInvoice|Branch|string|int $proformaInvoice, ProformaInvoice|string|int|null $nestedProformaInvoice = null)
    {
        $proformaInvoice = $this->resolveProformaInvoice($proformaInvoice, $nestedProformaInvoice);
        $this->ensureProformaAccessible($proformaInvoice);

        $proformaInvoice->load(['items.product', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);

        try {
            if (($proformaInvoice->status ?? '') === 'converted') {
                return back()->with('error', 'This proforma invoice is already converted.');
            }

            $invoiceTaxLabel = $this->invoiceTaxLabelFromProforma($proformaInvoice);

            $prefill = $this->proformaConversionService->buildInvoicePrefill($proformaInvoice, $invoiceTaxLabel);

            session()->flash('invoice_prefill_from_proforma', $prefill);

            return redirect()
                ->route($this->rolePrefix().'.invoices.create', ['branch' => $proformaInvoice->branch_id])
                ->with('success', 'All proforma details were loaded into the tax invoice form. Review and save the invoice.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Move to tax invoice failed: '.$e->getMessage());
        }
    }

    public function print(ProformaInvoice|Branch|string|int $proformaInvoice, ProformaInvoice|string|int|null $nestedProformaInvoice = null)
    {
        $proformaInvoice = $this->resolveProformaInvoice($proformaInvoice, $nestedProformaInvoice);
        $this->ensureProformaAccessible($proformaInvoice);

        $proformaInvoice->load(['items.product.unit', 'business', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);
        $this->applyBusinessBankDetails($proformaInvoice);

        if ($this->warrantyPdfService->hasOutputAttachments($proformaInvoice)) {
            $bytes = $this->warrantyPdfService->render($proformaInvoice, 'documents.proforma.pdf', compact('proformaInvoice'));

            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.($proformaInvoice->document_no ?? 'proforma-invoice').'.pdf"',
            ]);
        }

        return view('documents.proforma.print', compact('proformaInvoice'));
    }

    public function pdf(ProformaInvoice|Branch|string|int $proformaInvoice, ProformaInvoice|string|int|null $nestedProformaInvoice = null)
    {
        $proformaInvoice = $this->resolveProformaInvoice($proformaInvoice, $nestedProformaInvoice);
        $this->ensureProformaAccessible($proformaInvoice);

        $proformaInvoice->load(['items.product.unit', 'business', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);
        $this->applyBusinessBankDetails($proformaInvoice);

        $bytes = $this->warrantyPdfService->render($proformaInvoice, 'documents.proforma.pdf', compact('proformaInvoice'));

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.($proformaInvoice->document_no ?? 'proforma-invoice').'.pdf"',
        ]);
    }

    public function email(ProformaInvoice|Branch|string|int $proformaInvoice, ProformaInvoice|string|int|null $nestedProformaInvoice = null)
    {
        $proformaInvoice = $this->resolveProformaInvoice($proformaInvoice, $nestedProformaInvoice);
        $this->ensureProformaAccessible($proformaInvoice);

        if (! $proformaInvoice->customer_email) {
            return back()->with('error', 'Customer email is missing.');
        }

        try {
            $this->assertMailDeliveryConfigured();

            $proformaInvoice->load(['items.product.unit', 'business', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);
            $this->applyBusinessBankDetails($proformaInvoice);

            $pdfBytes = $this->warrantyPdfService->render($proformaInvoice, 'documents.proforma.pdf', compact('proformaInvoice'));

            $html = view('emails.document-mail', [
                'business' => $proformaInvoice->business,
                'customerName' => $proformaInvoice->customer_name ?? 'Customer',
                'documentTitle' => 'Proforma Invoice',
                'documentNo' => $proformaInvoice->document_no ?? '',
                'amount' => $proformaInvoice->grand_total ?? 0,
            ])->render();

            Mail::html($html, function ($message) use ($proformaInvoice, $pdfBytes) {
                $message->to($proformaInvoice->customer_email, $proformaInvoice->customer_name)
                    ->subject('Proforma Invoice - '.($proformaInvoice->document_no ?? ''))
                    ->attachData(
                        $pdfBytes,
                        ($proformaInvoice->document_no ?? 'proforma-invoice').'.pdf',
                        ['mime' => 'application/pdf']
                    );
            });

            $proformaInvoice->update(['status' => 'sent']);

            return back()->with('success', 'Proforma invoice emailed successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Proforma invoice email failed: '.$e->getMessage());
        }
    }

    protected function validateProforma(Request $request): array
    {
        return $request->validate([
            'branch_id' => ['required', 'integer'],
            'dealer_id' => ['nullable', 'integer', 'exists:dealers,id'],
            'document_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'marketer_id' => ['nullable', 'string', 'max:100'],
            'marketing_person_id' => [
                'nullable',
                'integer',
                Rule::exists('marketing_people', 'id')
                    ->where('business_id', $this->businessId())
                    ->where('status', true),
            ],
            'lead_source' => ['nullable', 'string', 'max:100'],
            'courier_charge' => ['nullable', 'numeric', 'min:0'],
            'installation_charge' => ['nullable', 'numeric', 'min:0'],
            'transport_charge' => ['nullable', 'numeric', 'min:0'],
            'freight_charge' => ['nullable', 'numeric', 'min:0'],
            'packing_charge' => ['nullable', 'numeric', 'min:0'],
            'wooden_packing_charge' => ['nullable', 'numeric', 'min:0'],
            'cash_discount' => ['nullable', 'numeric', 'min:0'],
            'payment_type' => ['required', Rule::in(['full', 'partial', 'advance', 'credit'])],
            'lead_time' => ['nullable', 'string', 'max:150'],
            'sales_person_name' => ['nullable', 'string', 'max:150'],
            'marketing_person_name' => ['nullable', 'string', 'max:150'],
            'billing_address' => ['nullable', 'string', 'max:5000'],
            'shipping_address' => ['nullable', 'string', 'max:5000'],
            'dispatch_address' => ['nullable', 'string', 'max:5000'],
            'dispatch_from_address' => ['nullable', 'string', 'max:5000'],
            'overall_tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_mode' => ['nullable', Rule::in(['CASH', 'UPI', 'CARD', 'ONLINE', 'BANK_TRANSFER', 'CHEQUE', 'OTHER', 'CREDIT'])],
            'credit_period_days' => ['nullable', 'required_if:payment_mode,CREDIT', 'integer', 'min:1', 'max:3650'],
            'attach_warranty_letter' => ['nullable', 'boolean'],
            'warranty_files' => ['nullable', 'array', 'max:10'],
            'warranty_files.*' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:20480'],
            'remove_warranty_attachment_ids' => ['nullable', 'array'],
            'remove_warranty_attachment_ids.*' => ['integer'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'confirm_credit_invoice' => ['nullable', 'boolean'],
            'payment_details' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.hsn_code' => ['nullable', 'string', 'max:100'],
            'items.*.model_number' => ['nullable', 'string', 'max:150'],
            'items.*.unit_name' => ['nullable', 'string', 'max:50'],
            'items.*.lead_time' => ['nullable', 'string', 'max:150'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.price_type' => ['required', Rule::in(array_keys(ProductPriceService::TYPES))],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.taxable_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.final_total' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_type' => ['nullable', 'string', 'max:50'],
            'items.*.serial_numbers' => ['nullable', 'string', 'max:2000'],
            'tax_label' => ['nullable', 'string', 'max:50'],

        ]);
    }

    protected function mergeItemsFromPayload(Request $request): void
    {
        if (! $request->filled('items_payload')) {
            return;
        }

        $decoded = json_decode((string) $request->input('items_payload'), true);

        if (! is_array($decoded)) {
            return;
        }

        $items = collect($decoded)
            ->filter(fn ($item) => is_array($item))
            ->map(function (array $item) {
                return [
                    'product_id' => $item['product_id'] ?? null,
                    'item_name' => $item['item_name'] ?? '',
                    'description' => $item['description'] ?? '',
                    'hsn_code' => $item['hsn_code'] ?? '',
                    'model_number' => $item['model_number'] ?? '',
                    'lead_time' => DocumentFormInput::itemLeadTime($item['lead_time'] ?? null),
                    'serial_numbers' => $item['serial_numbers'] ?? '',
                    'unit_name' => $item['unit_name'] ?? 'PCS',
                    'qty' => $item['qty'] ?? 1,
                    'unit_price' => $item['unit_price'] ?? 0,
                    'price_type' => $item['price_type'] ?? 'mrp',
                    'discount_percent' => $item['discount_percent'] ?? 0,
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'taxable_value' => $item['taxable_value'] ?? 0,
                    'final_total' => $item['final_total'] ?? null,
                    'tax_type' => $item['tax_type'] ?? $request->input('tax_label', 'IGST'),
                    'tax_percent' => $item['tax_percent'] ?? 0,
                ];
            })
            ->filter(function (array $item) {
                return trim((string) ($item['item_name'] ?? '')) !== ''
                    || (int) ($item['product_id'] ?? 0) > 0
                    || trim((string) ($item['model_number'] ?? '')) !== '';
            })
            ->values()
            ->all();

        if (! empty($items)) {
            $request->merge(['items' => $items]);
        }
    }

    protected function normalizeLeadTime(Request $request): void
    {
        $items = $request->input('items');
        if (is_array($items)) {
            $request->merge(['items' => DocumentFormInput::keepItemLeadTimes($items)]);
        }

        $leadTime = DocumentFormInput::resolveLeadTime($request->input('lead_time'), $request->input('items'));

        if ($leadTime !== null) {
            $request->merge(['lead_time' => $leadTime]);
        }
    }

    protected function normalizeConditionalBillingFields(Request $request): void
    {
        if (strtoupper((string) $request->input('payment_mode')) !== 'CREDIT') {
            $request->merge(['credit_period_days' => null]);
        }
    }

    protected function saveItems($proforma, array $items, $branchId)
    {
        $subtotal = 0;
        $discountTotal = 0;
        $taxTotal = 0;
        $taxableTotal = 0;
        $rawGrandTotal = 0;
        $partyType = ! empty($proforma->dealer_id)
            ? Dealer::query()->whereKey($proforma->dealer_id)->value('party_type')
            : null;
        $products = Product::query()
            ->with(['unit:id,name', 'category:id,name'])
            ->where('business_id', $this->businessId())
            ->where('branch_id', (int) $branchId)
            ->whereIn('id', collect($items)->pluck('product_id')->filter()->map(fn ($id) => (int) $id)->unique())
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $product = $products->get((int) ($item['product_id'] ?? 0));
            if (! $product) {
                throw new \RuntimeException('The selected product is unavailable for this business and branch.');
            }
            $serials = $this->serialNumberService->validateForProduct(
                $product,
                max(0, (int) ($item['qty'] ?? 0)),
                $item['serial_numbers'] ?? null,
            );
            $item['serial_numbers'] = $serials === [] ? null : implode(', ', $serials);
            $item = $this->productPriceService->applyAuthoritativePrice(
                $item,
                $this->businessId(),
                (int) $branchId,
                false,
                false,
                $product,
            );
            if ($product) {
                $item = $this->productPriceService->applyMrpBasedPricing(
                    $item,
                    $product,
                    $partyType,
                    'line',
                );
            }
            $item['product_type'] = $this->productPriceService->productGroup($product);
            $calculated = $this->documentCalculationService->calculateLine(
                $item,
                DocumentCalculationService::DISCOUNT_PER_LINE,
            );

            $proforma->items()->create([
                'product_id' => $item['product_id'] ?? null,
                'lead_time' => DocumentFormInput::itemLeadTime($item['lead_time'] ?? null),
                'serial_numbers' => $item['serial_numbers'] ?? null,
                'item_name' => $item['item_name'] ?? '',
                'description' => $item['description'] ?? '',
                'model_number' => $item['model_number'] ?? '',
                'hsn_code' => $item['hsn_code'] ?? '',
                'qty' => $calculated['qty'],
                'unit_name' => $item['unit_name'] ?? 'NOS',
                'price_type' => $item['price_type'],
                'product_type' => $item['product_type'],
                'mrp_snapshot' => $this->productPriceService->priceForProduct($product, 'mrp'),
                'unit_price' => $calculated['unit_price'],
                'rate' => $calculated['unit_price'],
                'amount' => $calculated['amount'],
                'discount_percent' => $calculated['discount_percent'],
                'discount_amount' => $calculated['line_discount'],
                'taxable_value' => $calculated['taxable_value'],
                'tax_type' => $this->normalizeProformaTaxLabel($item['tax_type'] ?? ($proforma->tax_label ?? 'IGST')),
                'tax_percent' => $calculated['tax_percent'],
                'tax_amount' => $calculated['tax_amount'],
                'line_total' => $calculated['line_total'],
            ]);

            $subtotal += $calculated['amount'];
            $discountTotal += $calculated['line_discount'];
            $taxTotal += $calculated['tax_amount'];
            $taxableTotal += $calculated['taxable_value'];
            $rawGrandTotal += $calculated['line_total'];
        }

        $roundOff = round($rawGrandTotal) - $rawGrandTotal;
        $grandTotal = round($rawGrandTotal + $roundOff, 2);

        return [
            round($subtotal, 2),
            round($discountTotal, 2),
            round($taxTotal, 2),
            $grandTotal,
            round($roundOff, 2),
            round($taxableTotal, 2),
        ];
    }

    protected function generateDocumentNo(int $branchId): string
    {
        $branch = Branch::where('business_id', $this->businessId())->findOrFail($branchId);
        $prefix = $branch->proforma_prefix ?: $branch->invoice_prefix ?: $branch->code ?: 'NGP';
        $prefix = preg_replace('/(?:[-_\s]*(?:PI|INV))$/i', '', (string) $prefix);
        $prefix = trim((string) preg_replace('/[^A-Z0-9]+/i', '-', strtoupper((string) $prefix)), '-');
        $startNumber = max(1, (int) ($branch->proforma_start_number ?? 1));
        $latest = ProformaInvoice::withTrashed()->where('business_id', $this->businessId())
            ->where('branch_id', $branchId)->latest('id')->first();
        $sequence = $startNumber;
        if ($latest && preg_match('/(\d+)$/', (string) $latest->document_no, $matches)) {
            $sequence = max($startNumber, ((int) $matches[1]) + 1);
        }

        do {
            $documentNo = $prefix.'-PI-'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
            $sequence++;
        } while (ProformaInvoice::withTrashed()->where('document_no', $documentNo)->exists());

        return $documentNo;
    }

    protected function createOrUpdateCustomerFromRequest(Request $request, int $branchId): ?Customer
    {
        if (! $request->filled('customer_name')) {
            return null;
        }

        $businessId = $this->businessId();

        $customer = null;

        if ($request->filled('customer_id')) {
            $customer = Customer::where('business_id', $businessId)->find($request->customer_id);
        }

        if (! $customer) {
            $customer = Customer::where('business_id', $businessId)
                ->where(function ($q) use ($request) {
                    if ($request->filled('customer_gstin')) {
                        $q->orWhere('gstin', $request->customer_gstin);
                    }
                    if ($request->filled('customer_phone')) {
                        $q->orWhere('phone', $request->customer_phone);
                    }
                    if ($request->filled('customer_email')) {
                        $q->orWhere('email', $request->customer_email);
                    }
                    $q->orWhere('name', $request->customer_name);
                })
                ->first();
        }

        $payload = [
            'business_id' => $businessId,
            'name' => $request->customer_name,
            'company_name' => $request->customer_name,
            'email' => $request->customer_email,
            'phone' => $request->customer_phone,
            'gstin' => $request->customer_gstin,
            'state' => $request->customer_state,
            'pan' => $request->customer_pan,
            'billing_address' => $request->billing_address,
            'shipping_address' => $request->shipping_address,
            'sales_person_name' => $request->sales_person_name,
            'marketing_person_name' => $request->marketing_person_name,
            'status' => true,
            'created_by' => auth()->id(),
        ];

        if (Schema::hasColumn('customers', 'branch_id')) {
            $payload['branch_id'] = $branchId;
        }

        if (! $customer) {
            $payload['customer_code'] = $this->generateCustomerCode();

            return Customer::create($payload);
        }

        $customer->update($payload);

        return $customer;
    }

    public function storeMovedInvoice(ProformaInvoice|Branch|string|int $proformaInvoice, ProformaInvoice|string|int|null $nestedProformaInvoice = null)
    {
        return $this->moveToInvoice($proformaInvoice, $nestedProformaInvoice);
    }

    protected function generateCustomerCode(): string
    {
        $lastId = (Customer::where('business_id', $this->businessId())->max('id') ?? 0) + 1;

        return 'CUS-'.str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }

    protected function applyCourierCharge(float $grandTotal, float $roundOff, float $courierCharge): array
    {
        return $this->documentCalculationService->applyCourierCharge($grandTotal, $roundOff, $courierCharge);
    }

    protected function applyAdditionalCharges(float $grandTotal, float $roundOff, ProformaInvoice $proforma): array
    {
        return $this->documentCalculationService->applyAdditionalCharges(
            $grandTotal,
            $roundOff,
            [
                $proforma->installation_charge,
                $proforma->transport_charge,
                $proforma->courier_charge,
                $proforma->freight_charge,
                $proforma->packing_charge,
                $proforma->wooden_packing_charge,
            ],
            18,
        );
    }

    protected function resolveProformaTaxLabel(Request $request): string
    {
        if ($request->filled('customer_state')) {
            return $this->stateIsTamilNadu((string) $request->customer_state) ? 'GST' : 'IGST';
        }

        return $this->normalizeProformaTaxLabel($request->input('tax_label'));
    }

    protected function normalizeProformaTaxLabel(?string $label): string
    {
        $label = strtoupper(trim((string) $label));

        return $label === 'GST' ? 'GST' : 'IGST';
    }

    protected function invoiceTaxLabelFromProforma(ProformaInvoice $proformaInvoice): string
    {
        if ($proformaInvoice->customer_state) {
            return $this->stateIsTamilNadu((string) $proformaInvoice->customer_state) ? 'CGST/SGST' : 'IGST';
        }

        return $this->normalizeProformaTaxLabel($proformaInvoice->tax_label) === 'GST' ? 'CGST/SGST' : 'IGST';
    }

    protected function stateIsTamilNadu(string $state): bool
    {
        $state = strtoupper(trim(preg_replace('/\s+/', ' ', $state)));

        return $state === 'TN'
            || $state === 'TAMILNADU'
            || str_contains($state, 'TAMIL NADU');
    }

    protected function assertMailDeliveryConfigured(): void
    {
        $mailer = strtolower((string) config('mail.default', 'log'));

        if (in_array($mailer, ['array', 'log'], true)) {
            throw new \RuntimeException('Mail delivery is not configured. Set MAIL_MAILER to smtp or another delivery mailer.');
        }
    }

    protected function prefillFromProforma(ProformaInvoice $proforma): array
    {
        return [
            'branch_id' => $proforma->branch_id,
            'dealer_id' => $proforma->dealer_id,
            'document_date' => optional($proforma->document_date)->format('Y-m-d'),
            'expiry_date' => optional($proforma->expiry_date)->format('Y-m-d'),
            'status' => $proforma->status,
            'tax_label' => $proforma->tax_label,
            'customer_name' => $proforma->customer_name,
            'customer_email' => $proforma->customer_email,
            'customer_phone' => $proforma->customer_phone,
            'customer_gstin' => $proforma->customer_gstin,
            'customer_state' => $proforma->customer_state,
            'customer_pan' => $proforma->customer_pan,
            'marketer_id' => $proforma->marketer_id,
            'marketing_person_id' => $proforma->marketing_person_id,
            'lead_source' => $proforma->lead_source,
            'sales_person_name' => $proforma->sales_person_name,
            'marketing_person_name' => $proforma->marketing_person_name,
            'billing_address' => $proforma->billing_address,
            'shipping_address' => $proforma->shipping_address,
            'dispatch_address' => $proforma->dispatch_address,
            'dispatch_from_address' => $proforma->dispatch_from_address,
            'shipping_name' => $proforma->shipping_name,
            'notes' => $proforma->notes,
            'terms' => $proforma->terms,
            'payment_mode' => $proforma->payment_mode,
            'credit_period_days' => $proforma->credit_period_days,
            'attach_warranty_letter' => (bool) $proforma->attach_warranty_letter,
            'payment_type' => $proforma->payment_type,
            'lead_time' => $proforma->lead_time,
            'paid_amount' => (float) ($proforma->paid_amount ?? 0),
            'payment_details' => $proforma->payment_details,
            'installation_charge' => (float) ($proforma->installation_charge ?? 0),
            'transport_charge' => (float) ($proforma->transport_charge ?? 0),
            'courier_charge' => (float) ($proforma->courier_charge ?? 0),
            'freight_charge' => (float) ($proforma->freight_charge ?? 0),
            'packing_charge' => (float) ($proforma->packing_charge ?? 0),
            'wooden_packing_charge' => (float) ($proforma->wooden_packing_charge ?? 0),
            'cash_discount' => (float) ($proforma->cash_discount ?? 0),
            'subtotal' => (float) ($proforma->subtotal ?? 0),
            'discount_total' => (float) ($proforma->discount_total ?? 0),
            'tax_total' => (float) ($proforma->tax_total ?? 0),
            'round_off' => (float) ($proforma->round_off ?? 0),
            'grand_total' => (float) ($proforma->grand_total ?? 0),
            'items' => DocumentFormInput::snapshotDocumentItems($proforma->items, false),
        ];
    }

    protected function applyDefaultPriceTypes(Request $request): void
    {
        $items = $request->input('items');
        if (! is_array($items)) {
            return;
        }

        $partyType = null;
        if ($request->filled('dealer_id')) {
            $partyType = Dealer::query()
                ->where('business_id', $this->businessId())
                ->whereKey((int) $request->dealer_id)
                ->value('party_type');
        }

        $customerAllottedPriceType = null;
        if (! $partyType && $request->filled('customer_phone') && Schema::hasColumn('customers', 'allotted_price_type')) {
            $customerAllottedPriceType = Customer::query()
                ->where('business_id', $this->businessId())
                ->where('phone', trim((string) $request->customer_phone))
                ->value('allotted_price_type');
        }

        $default = $this->productPriceService->defaultPriceType($partyType, $customerAllottedPriceType);
        $products = Product::query()
            ->where('business_id', $this->businessId())
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', (int) $request->branch_id))
            ->whereIn('id', collect($items)->pluck('product_id')->filter()->map(fn ($id) => (int) $id))
            ->get()
            ->keyBy('id');
        foreach ($items as &$item) {
            if (is_array($item) && blank($item['price_type'] ?? null)) {
                $product = $products->get((int) ($item['product_id'] ?? 0));
                $allowed = $product ? $this->productPriceService->typesForProduct($product) : [];
                $item['price_type'] = in_array($default, $allowed, true) ? $default : ($allowed[0] ?? $default);
            }
        }
        unset($item);

        $request->merge(['items' => $items]);
    }
}
