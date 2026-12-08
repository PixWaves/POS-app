<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountLedger;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\DocumentEditLog;
use App\Models\Invoice;
use App\Models\MarketingPerson;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProformaInvoice;
use App\Models\StockMovement;
use App\Models\Voucher;
use App\Services\AccountingPostingService;
use App\Services\AccountingSchemaService;
use App\Services\CreditInvoiceGuard;
use App\Services\DocumentAttachmentService;
use App\Services\DocumentCalculationService;
use App\Services\DocumentEditLogService;
use App\Services\Fast2SmsWhatsappService;
use App\Services\InvoiceDeletionService;
use App\Services\InvoiceFormatService;
use App\Services\InvoiceVoucherService;
use App\Services\ProductPriceService;
use App\Services\ProformaConversionService;
use App\Services\SerialNumberService;
use App\Services\WarrantyPdfService;
use App\Support\AmountInWords;
use App\Support\DocumentFormInput;
use App\Support\InvoicePaymentSupport;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    use InvoicePaymentSupport;

    public function __construct(
        protected AccountingPostingService $accountingPostingService,
        protected AccountingSchemaService $accountingSchemaService,
        protected InvoiceVoucherService $invoiceVoucherService,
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
        if ($user->hasRole('Directors')) {
            return 'directors';
        }
        if ($user->hasRole('Accounts')) {
            return 'accounts';
        }
        if ($user->hasRole('Store Manager')) {
            return 'store-manager';
        }
        if ($user->hasRole('Billing')) {
            return 'billing';
        }
        if ($user->hasRole('Sales')) {
            return 'sales';
        }
        if ($user->hasRole('CRM')) {
            return 'crm';
        }
        if ($user->hasRole('Delivery')) {
            return 'delivery';
        }

        return 'admin';
    }

    public function destroy(
        Request $request,
        Invoice|Branch|string|int $invoice,
        Invoice|string|int|null $nestedInvoice = null,
    ): RedirectResponse {
        abort_unless(auth()->user()->hasRole('Admin'), 403);

        $invoice = $this->resolveInvoice($invoice, $nestedInvoice);
        $this->ensureInvoiceAccessible($invoice);
        $validated = $request->validate([
            'deletion_reason' => ['required', 'string', 'max:2000'],
        ], [
            'deletion_reason.required' => 'A deletion reason is required.',
        ]);

        try {
            $this->invoiceDeletionService->deleteTaxInvoice(
                $invoice,
                trim($validated['deletion_reason']),
                auth()->user(),
            );

            return redirect()
                ->route('admin.invoices.index')
                ->with('success', 'Tax invoice deleted and its stock restored successfully.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Tax invoice deletion failed: '.$e->getMessage());
        }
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

    protected function ensureInvoiceAccessible(Invoice $invoice): void
    {
        abort_unless((int) $invoice->business_id === $this->businessId(), 403);

        if (! $this->isAdminTypeRole()) {
            abort_unless((int) $invoice->branch_id === (int) $this->activeBranchId(), 403);
        }
    }

    protected function resolveInvoice(
        Invoice|Branch|string|int $invoice,
        Invoice|string|int|null $nestedInvoice = null
    ): Invoice {
        if ($invoice instanceof Invoice) {
            return $invoice;
        }

        if ($nestedInvoice instanceof Invoice) {
            return $nestedInvoice;
        }

        $id = $nestedInvoice ?: $invoice;

        return Invoice::query()->findOrFail((int) $id);
    }

    protected function routeParams(?int $branchId = null, array $extra = []): array
    {
        $params = $this->rolePrefix() === 'admin'
            ? []
            : ['branch' => $branchId ?: $this->activeBranchId()];

        return array_merge($params, $extra);
    }

    protected function businessBankDetails(?Invoice $invoice = null): array
    {
        $business = $invoice?->business ?: auth()->user()?->business;

        return [
            'bank_name' => $business?->bank_name,
            'bank_account_name' => $business?->bank_account_name,
            'bank_account_no' => $business?->bank_account_number,
            'bank_ifsc' => $business?->bank_ifsc,
            'upi_id' => $business?->upi_id,
        ];
    }

    protected function applyBusinessBankDetails(Invoice $invoice): void
    {
        $invoice->loadMissing('business');

        foreach ($this->businessBankDetails($invoice) as $field => $value) {
            $invoice->{$field} = $value;
        }
    }

    public function index(Request $request): View
    {
        $query = Invoice::with(['branch'])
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
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $invoices = $query->latest('id')->paginate(20)->withQueryString();
        $branches = $this->availableBranches();

        return view('admin.invoices.index', compact('invoices', 'branches'));
    }

    public function create(Request $request): View
    {
        $this->accountingSchemaService->ensureInvoiceSchema();
        $this->accountingSchemaService->ensureVoucherSchema();

        $branches = $this->availableBranches();
        $invoicePrefill = session('invoice_prefill_from_proforma', []);
        $invoicePrefill = is_array($invoicePrefill) ? $invoicePrefill : [];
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
        } elseif (! empty($invoicePrefill['branch_id'])) {
            $selectedBranchId = (int) $invoicePrefill['branch_id'];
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
            $products = $this->getBranchProducts($selectedBranchId)
                ->map(fn ($product) => $this->productLookupPayload($product))
                ->values();
        }

        $dealers = $this->availableDealers($selectedBranchId);
        $marketingPeople = $this->availableMarketingPeople();

        return view('admin.invoices.create', compact('products', 'branches', 'selectedBranchId', 'dealers', 'marketingPeople', 'invoicePrefill') + [
            'accountingPreview' => $this->invoiceAccountingPreview(old('payment_mode', $invoicePrefill['payment_mode'] ?? 'CASH')),
        ]);
    }

    public function branchProductsJson(Request $request)
    {
        $branchId = (int) $request->get('branch_id');

        if ($branchId <= 0) {
            return response()->json([]);
        }

        $this->ensureBranchAllowed($branchId);

        $products = $this->getBranchProducts($branchId)
            ->map(fn ($product) => $this->productLookupPayload($product))
            ->values();

        return response()->json($products);
    }

    public function customerLookup(Request $request): JsonResponse
    {
        $phone = trim((string) $request->query('phone'));
        $excludeInvoiceId = (int) $request->query('exclude_invoice_id', 0);

        if ($phone === '') {
            return response()->json(['found' => false]);
        }

        $customer = Customer::query()
            ->where('business_id', $this->businessId())
            ->where('phone', $phone)
            ->first();

        if (! $customer) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'available_advance_amount' => $this->availableAdvanceBalance(
                $customer->name ?: $customer->company_name,
                $excludeInvoiceId ?: null,
            ),
            'customer' => [
                'id' => (int) $customer->id,
                'name' => $customer->name,
                'company_name' => $customer->company_name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'alternate_phone' => $customer->alternate_phone,
                'gstin' => $customer->gstin,
                'pan' => $customer->pan,
                'state' => $customer->state,
                'tax_type' => $customer->tax_type,
                'allotted_price_type' => Schema::hasColumn('customers', 'allotted_price_type')
                    ? $customer->allotted_price_type
                    : null,
                'billing_address' => $customer->billing_address,
                'shipping_address' => $customer->shipping_address,
                'sales_person_name' => $customer->sales_person_name,
                'marketing_person_name' => $customer->marketing_person_name,
            ],
        ]);
    }

    public function dealerLookup(Request $request): JsonResponse
    {
        $code = trim((string) $request->query('code'));
        if ($code === '') {
            return response()->json(['found' => false]);
        }

        $dealer = Dealer::query()
            ->where('business_id', $this->businessId())
            ->whereIn('party_type', ['dealer', 'reseller'])
            ->where('dealer_code', $code)
            ->first();

        if (! $dealer) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'dealer' => [
                'id' => (int) $dealer->id,
                'dealer_code' => $dealer->dealer_code,
                'party_type' => $dealer->party_type,
                'business_name' => $dealer->business_name,
                'contact_person' => $dealer->contact_person,
                'phone' => $dealer->phone,
                'email' => $dealer->email,
                'gstin' => $dealer->gstin,
                'state' => $dealer->state,
                'billing_address' => $dealer->billing_address,
                'shipping_address' => $dealer->shipping_address,
            ],
        ]);
    }

    protected function getBranchProducts(int $branchId)
    {
        $columns = [
            'id',
            'unit_id',
            'name',
            'model_no',
            'hsn_sac_code',
            'sales_price',
            'mrp',
            'tax_percent',
            'current_stock',
            'description',
            'sales_description',
            'purchase_description',
            'invoice_group',
            'is_serialized',
            'image',
        ];

        foreach (['dealer_price', 'listing_price', 'reseller_price', 'price_15', 'price_20', 'price_25', 'price_30', 'price_40', 'price_50', 'price_55'] as $optionalPriceColumn) {
            if (Schema::hasColumn('products', $optionalPriceColumn)) {
                $columns[] = $optionalPriceColumn;
            }
        }

        return Product::query()
            ->with(['unit:id,name', 'category:id,name'])
            ->where('business_id', $this->businessId())
            ->where('branch_id', $branchId)
            ->where(function ($query) {
                $query->where('status', 1)
                    ->orWhere('status', true);
            })
            ->orderBy('name')
            ->get($columns);
    }

    protected function productLookupPayload(Product $product): array
    {
        $sellingPrice = (float) ($product->listing_price ?? $product->sales_price ?? $product->mrp ?? 0);

        return [
            'id' => (int) $product->id,
            'name' => $product->name,
            'description' => $product->description ?: ($product->sales_description ?: $product->purchase_description),
            'model_no' => $product->model_no,
            'hsn_sac_code' => $product->hsn_sac_code,
            'dealer_price' => (float) ($product->dealer_price ?? 0),
            'reseller_price' => (float) ($product->reseller_price ?? 0),
            'price_15' => (float) ($product->price_15 ?? 0),
            'price_20' => (float) ($product->price_20 ?? 0),
            'price_25' => (float) ($product->price_25 ?? 0),
            'price_30' => (float) ($product->price_30 ?? 0),
            'price_40' => (float) ($product->price_40 ?? 0),
            'price_50' => (float) ($product->price_50 ?? 0),
            'price_55' => (float) ($product->price_55 ?? 0),
            'sales_price' => $sellingPrice,
            'listing_price' => $sellingPrice,
            'mrp' => (float) ($product->mrp ?? 0),
            'tax_percent' => (float) ($product->tax_percent ?? 0),
            'current_stock' => (int) ($product->current_stock ?? 0),
            'unit_name' => $product->unit?->name ?? 'PCS',
            'invoice_group' => $this->invoiceFormatService->groupForProduct($product),
            'is_serialized' => (bool) $product->is_serialized,
            'image_url' => $product->image ? asset('storage/'.$product->image) : null,
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $this->accountingSchemaService->ensureInvoiceSchema();
        $this->accountingSchemaService->ensureVoucherSchema();
        $this->mergeItemsFromPayload($request);
        $this->applySourceProformaSnapshotToRequest($request);
        $this->applyDefaultPriceTypes($request);
        $this->normalizeLeadTime($request);
        $this->creditInvoiceGuard->normalize($request);
        $this->normalizeConditionalBillingFields($request);

        $request->validate([
            'branch_id' => ['required', 'integer'],
            'dealer_id' => ['nullable', 'integer', Rule::exists('dealers', 'id')->where('business_id', $this->businessId())],
            'marketer_id' => ['nullable', 'string', 'max:100'],
            'marketing_person_id' => [
                'nullable',
                'integer',
                Rule::exists('marketing_people', 'id')
                    ->where('business_id', $this->businessId()),
            ],
            'lead_source' => ['nullable', 'string', 'max:100'],
            'document_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'payment_mode' => ['required', 'in:CASH,UPI,CARD,ONLINE,BANK_TRANSFER,CHEQUE,OTHER,CREDIT'],
            'credit_period_days' => ['nullable', 'required_if:payment_mode,CREDIT', 'integer', 'min:1', 'max:3650'],
            'attach_warranty_letter' => ['nullable', 'boolean'],
            'warranty_files' => ['nullable', 'array', 'max:10'],
            'warranty_files.*' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:20480'],
            'remove_warranty_attachment_ids' => ['nullable', 'array'],
            'remove_warranty_attachment_ids.*' => ['integer'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_gstin' => ['nullable', 'string', 'max:30'],
            'customer_state' => ['required', 'string', 'max:100'],
            'billing_address' => ['nullable', 'string', 'max:5000'],
            'shipping_address' => ['nullable', 'string', 'max:5000'],
            'dispatch_address' => ['nullable', 'string', 'max:5000'],
            'dispatch_from_address' => ['nullable', 'string', 'max:5000'],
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
            'overall_tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_details' => ['nullable', 'string', 'max:2000'],
            'tds_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tds_amount' => ['nullable', 'numeric', 'min:0'],
            'advance_applied_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.unit_name' => ['nullable', 'string', 'max:50'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.price_type' => ['required', Rule::in(array_keys(ProductPriceService::TYPES))],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.taxable_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.final_total' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.lead_time' => ['nullable', 'string', 'max:150'],
            'items.*.serial_numbers' => ['nullable', 'string', 'max:2000'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'confirm_credit_invoice' => ['nullable', 'boolean'],
            'source_proforma_id' => ['nullable', 'integer'],
            'submission_key' => ['nullable', 'string', 'max:100'],
        ]);

        $this->warrantyPdfService->validateSelection(
            $request->boolean('attach_warranty_letter'),
            auth()->user()->business,
        );

        DB::beginTransaction();

        try {
            $branchId = (int) $request->branch_id;
            $this->ensureBranchAllowed($branchId);

            $branch = Branch::where('business_id', $this->businessId())
                ->where('id', $branchId)
                ->firstOrFail();

            $customer = $this->createOrUpdateCustomerFromRequest($request, $branch->id);
            $dealer = $this->resolveDealer($request, $branch->id);
            $marketingPerson = $this->resolveMarketingPerson($request);
            $invoiceFormat = $this->invoiceFormatService->resolveForItems($request->items, $this->businessId(), $branch->id);
            $sourceProforma = $this->resolveSourceProformaForInvoice($request);

            if ($duplicateInvoice = $this->existingInvoiceForSubmission($request)) {
                DB::rollBack();

                return $this->redirectToInvoice(
                    $duplicateInvoice,
                    'warning',
                    'This invoice was already saved. Duplicate submit ignored.'
                );
            }

            if ($sourceProforma) {
                $duplicateInvoice = $this->existingInvoiceForProforma((int) $sourceProforma->id);

                if ($duplicateInvoice) {
                    DB::rollBack();

                    return $this->redirectToInvoice(
                        $duplicateInvoice,
                        'warning',
                        'This proforma invoice is already converted to a tax invoice.'
                    );
                }

                if (strtolower((string) ($sourceProforma->status ?? '')) === 'converted') {
                    DB::rollBack();

                    return back()->with(
                        'warning',
                        'This proforma invoice is already converted. Duplicate submit ignored.'
                    );
                }
            }

            $invoice = new Invoice;
            $invoice->business_id = $this->businessId();
            $invoice->branch_id = $branch->id;
            if ($sourceProforma && $this->invoiceHasColumn('source_proforma_id')) {
                $invoice->source_proforma_id = $sourceProforma->id;
            }
            if ($request->filled('submission_key') && $this->invoiceHasColumn('submission_key')) {
                $invoice->submission_key = (string) $request->submission_key;
            }
            $invoice->document_no = $this->generateDocumentNo($branch->id);
            $invoice->customer_id = $customer?->id;
            $invoice->dealer_id = $dealer?->id;
            $invoice->marketing_person_id = $marketingPerson?->id;
            $invoice->marketer_id = $marketingPerson?->employee_id ?: $request->marketer_id;
            $invoice->lead_source = $request->lead_source;
            $invoice->invoice_format = $invoiceFormat;
            $invoice->payment_type = $request->payment_type;
            $invoice->credit_period_days = $request->payment_mode === 'CREDIT' ? (int) $request->credit_period_days : null;
            $invoice->attach_warranty_letter = $request->boolean('attach_warranty_letter');
            $invoice->lead_time = $request->lead_time;
            $invoice->cash_discount = $dealer && $invoiceFormat === InvoiceFormatService::DOMESTIC
                ? round((float) ($request->cash_discount ?? 0), 2)
                : 0;
            $invoice->sales_person_name = $marketingPerson?->name ?: ($request->marketing_person_name ?: $customer?->marketing_person_name);
            $invoice->marketing_person_name = $marketingPerson?->name ?: ($request->marketing_person_name ?: $customer?->marketing_person_name);
            $invoice->document_date = $request->document_date;
            $invoice->expiry_date = $request->expiry_date;
            $invoice->customer_name = $request->customer_name;
            $invoice->customer_email = $request->customer_email;
            $invoice->customer_phone = $request->customer_phone;
            $invoice->customer_gstin = $request->customer_gstin;
            $invoice->customer_state = $request->customer_state;
            $invoice->customer_pan = $request->customer_pan;
            $invoice->billing_address = $request->billing_address;
            $invoice->shipping_address = $request->shipping_address;
            $invoice->dispatch_address = $request->dispatch_address;
            $invoice->dispatch_from_address = $request->dispatch_from_address;
            $invoice->shipping_name = $request->shipping_name;
            $invoice->payment_mode = $request->payment_mode;
            $invoice->status = $request->status ?: 'draft';
            $invoice->payment_status = 'unpaid';
            $invoice->paid_amount = 0;
            $invoice->pending_amount = 0;
            $invoice->subtotal = 0;
            $invoice->discount_total = 0;
            $invoice->tax_total = 0;
            $invoice->courier_charge = round((float) ($request->courier_charge ?? 0), 2);
            $invoice->installation_charge = round((float) ($request->installation_charge ?? 0), 2);
            $invoice->transport_charge = round((float) ($request->transport_charge ?? 0), 2);
            $invoice->freight_charge = round((float) ($request->freight_charge ?? 0), 2);
            $invoice->packing_charge = round((float) ($request->packing_charge ?? 0), 2);
            $invoice->wooden_packing_charge = round((float) ($request->wooden_packing_charge ?? 0), 2);
            $invoice->round_off = 0;
            $invoice->grand_total = 0;
            $invoice->notes = $request->notes;
            $invoice->terms = $request->terms;
            $invoice->payment_details = $request->payment_details;
            $this->applyBusinessBankDetails($invoice);
            $invoice->tax_label = $this->resolveInvoiceTaxLabel($request);
            $invoice->overall_tax_percent = 18;
            $invoice->created_by = auth()->id();
            $invoice->save();

            [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff, $taxableTotal] = $this->saveItems(
                $invoice,
                $request->items,
                $dealer?->party_type,
                (int) ($invoice->source_proforma_id ?? 0) > 0,
            );
            $invoice->cash_discount = $this->documentCalculationService->validateCashDiscount(
                $dealer?->party_type,
                $invoiceFormat === InvoiceFormatService::DOMESTIC ? (float) ($request->cash_discount ?? 0) : 0,
                (float) ($grandTotal - $roundOff),
            );
            [$discountTotal, $taxTotal, $taxableTotal, $rawItemsTotal] = $this->documentCalculationService->applyCashDiscountToTotals(
                $discountTotal,
                $taxTotal,
                $taxableTotal,
                $grandTotal,
                $roundOff,
                (float) $invoice->cash_discount,
            );
            [$grandTotal, $roundOff, $additionalChargesTax] = $this->applyAdditionalCharges(
                $rawItemsTotal,
                0,
                $invoice,
            );

            $invoice->subtotal = $subtotal;
            $invoice->discount_total = $discountTotal;
            $invoice->additional_charges_tax = $additionalChargesTax;
            $invoice->tax_total = round($taxTotal + $additionalChargesTax, 2);
            $invoice->round_off = $roundOff;
            $invoice->grand_total = $grandTotal;
            [$tdsPercent, $tdsAmount] = $this->normalizedTdsAmounts($request, (float) $taxableTotal);
            if ($this->invoiceHasColumn('tds_percent')) {
                $invoice->tds_percent = $tdsPercent;
            }
            if ($this->invoiceHasColumn('tds_amount')) {
                $invoice->tds_amount = $tdsAmount;
            }
            $advanceAppliedAmount = $this->requestedAdvanceAppliedAmount(
                $request,
                $dealer?->business_name ?: (string) $request->customer_name,
                null,
                (float) $grandTotal
            );
            if ($this->invoiceHasColumn('advance_applied_amount')) {
                $invoice->advance_applied_amount = $advanceAppliedAmount;
            }
            $requestedInitialPaidAmount = $this->requestedInitialPaidAmount(
                $request,
                (float) $grandTotal,
                $advanceAppliedAmount,
                $tdsAmount,
            );
            $invoice->amount_in_words = AmountInWords::convert((float) $grandTotal);
            $invoice->save();
            $this->syncInitialInvoicePayment($invoice, $requestedInitialPaidAmount);
            $this->accountingPostingService->postInvoice($invoice->fresh(['items.product', 'branch']));
            $this->invoiceVoucherService->syncInvoiceVoucher($invoice->fresh(['items', 'dealer']));

            $this->reduceInventoryForInvoice($invoice);

            if ($sourceProforma) {
                $sourceProforma->update(['status' => 'converted']);
                $this->documentAttachmentService->copy($sourceProforma, $invoice);
            }

            $this->documentAttachmentService->sync(
                $invoice,
                $request->file('warranty_files', []),
                $request->input('remove_warranty_attachment_ids', []),
            );

            DB::commit();

            $mailWarning = false;

            if (! empty($invoice->customer_email)) {
                try {
                    $this->sendInvoiceMailInternal($invoice);
                } catch (\Throwable $mailException) {
                    $mailWarning = true;
                }
            }

            return redirect()
                ->route(
                    $this->rolePrefix().'.invoices.show',
                    $this->routeParams((int) $invoice->branch_id, ['invoice' => $invoice->id]),
                )
                ->with(
                    'success',
                    $mailWarning
                        ? 'Invoice created successfully. Mail could not be sent.'
                        : 'Invoice created successfully.'
                );
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($duplicateRedirect = $this->redirectToExistingSubmissionInvoice($request)) {
                return $duplicateRedirect;
            }

            return back()->withInput()->with('error', 'Invoice creation failed: '.$e->getMessage());
        }
    }

    public function show(Invoice|Branch|string|int $invoice, Invoice|string|int|null $nestedInvoice = null): View
    {
        $invoice = $this->resolveInvoice($invoice, $nestedInvoice);
        $this->accountingSchemaService->ensureVoucherSchema();
        $this->ensureInvoiceAccessible($invoice);
        $invoice->load(['items.product', 'business', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);
        $this->applyBusinessBankDetails($invoice);
        $editLogs = DocumentEditLog::query()
            ->with('editor')
            ->where('document_type', Invoice::class)
            ->where('document_id', $invoice->id)
            ->latest()
            ->get();

        return view('admin.invoices.show', [
            'invoice' => $invoice,
            'linkedVoucher' => $this->invoiceVoucherService->voucherForInvoice($invoice),
            'editLogs' => $editLogs,
        ]);
    }

    public function edit(Invoice|Branch|string|int $invoice, Invoice|string|int|null $nestedInvoice = null): View
    {
        $invoice = $this->resolveInvoice($invoice, $nestedInvoice);
        $this->accountingSchemaService->ensureInvoiceSchema();
        $this->accountingSchemaService->ensureVoucherSchema();
        $this->ensureInvoiceAccessible($invoice);

        $invoice->load(['items.product', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);

        $selectedBranchId = old('branch_id', $invoice->branch_id);
        $reservedQtyByProduct = $invoice->items
            ->filter(fn ($item) => (int) $item->product_id > 0)
            ->groupBy(fn ($item) => (int) $item->product_id)
            ->map(fn ($rows) => (int) $rows->sum('qty'));
        $products = $this->getBranchProducts((int) $selectedBranchId)
            ->map(function ($product) use ($reservedQtyByProduct) {
                $payload = $this->productLookupPayload($product);
                $payload['current_stock'] += (int) $reservedQtyByProduct->get((int) $product->id, 0);

                return $payload;
            })
            ->values();

        foreach ($invoice->items as $item) {
            if (! $item->product) {
                continue;
            }

            $productId = (int) $item->product->id;
            if ($products->contains(fn ($row) => (int) $row['id'] === $productId)) {
                continue;
            }

            $payload = $this->productLookupPayload($item->product);
            $payload['current_stock'] += (int) $reservedQtyByProduct->get($productId, 0);
            $products->push($payload);
        }
        $branches = $this->availableBranches();
        $dealers = $this->availableDealers((int) $selectedBranchId, (int) $invoice->id);
        $marketingPeople = $this->availableMarketingPeople((int) $invoice->marketing_person_id);

        $editLogs = DocumentEditLog::query()
            ->with('editor')
            ->where('document_type', Invoice::class)
            ->where('document_id', $invoice->id)
            ->latest()
            ->get();

        return view('admin.invoices.create', compact('products', 'branches', 'selectedBranchId', 'dealers', 'marketingPeople') + [
            'isEdit' => true,
            'editingInvoice' => $invoice,
            'editLogs' => $editLogs,
            'invoicePrefill' => $this->prefillFromInvoice($invoice),
            'accountingPreview' => $this->invoiceAccountingPreview(old('payment_mode', (string) $invoice->payment_mode)),
            'currentAdvanceAvailable' => $this->availableAdvanceBalance(
                $invoice->dealer?->business_name ?: $invoice->customer_name,
                (int) $invoice->id,
            ),
        ]);
    }

    public function update(Request $request, Invoice|Branch|string|int $invoice, Invoice|string|int|null $nestedInvoice = null): RedirectResponse
    {
        $invoice = $this->resolveInvoice($invoice, $nestedInvoice);
        $this->accountingSchemaService->ensureInvoiceSchema();
        $this->accountingSchemaService->ensureVoucherSchema();
        $this->mergeItemsFromPayload($request);
        $this->applyDefaultPriceTypes($request);
        $this->normalizeLeadTime($request);
        $this->creditInvoiceGuard->normalize($request);
        $this->normalizeConditionalBillingFields($request);

        $this->ensureInvoiceAccessible($invoice);

        $request->validate([
            'branch_id' => ['required', 'integer'],
            'dealer_id' => ['nullable', 'integer', Rule::exists('dealers', 'id')->where('business_id', $this->businessId())],
            'marketer_id' => ['nullable', 'string', 'max:100'],
            'marketing_person_id' => [
                'nullable',
                'integer',
                Rule::exists('marketing_people', 'id')
                    ->where('business_id', $this->businessId()),
            ],
            'lead_source' => ['nullable', 'string', 'max:100'],
            'document_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'payment_mode' => ['required', 'in:CASH,UPI,CARD,ONLINE,BANK_TRANSFER,CHEQUE,OTHER,CREDIT'],
            'credit_period_days' => ['nullable', 'required_if:payment_mode,CREDIT', 'integer', 'min:1', 'max:3650'],
            'attach_warranty_letter' => ['nullable', 'boolean'],
            'warranty_files' => ['nullable', 'array', 'max:10'],
            'warranty_files.*' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:20480'],
            'remove_warranty_attachment_ids' => ['nullable', 'array'],
            'remove_warranty_attachment_ids.*' => ['integer'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_gstin' => ['nullable', 'string', 'max:30'],
            'customer_state' => ['required', 'string', 'max:100'],
            'billing_address' => ['nullable', 'string', 'max:5000'],
            'shipping_address' => ['nullable', 'string', 'max:5000'],
            'dispatch_address' => ['nullable', 'string', 'max:5000'],
            'dispatch_from_address' => ['nullable', 'string', 'max:5000'],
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
            'overall_tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_details' => ['nullable', 'string', 'max:2000'],
            'tds_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tds_amount' => ['nullable', 'numeric', 'min:0'],
            'advance_applied_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.unit_name' => ['nullable', 'string', 'max:50'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.price_type' => ['required', Rule::in(array_keys(ProductPriceService::TYPES))],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.taxable_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.final_total' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.lead_time' => ['nullable', 'string', 'max:150'],
            'items.*.serial_numbers' => ['nullable', 'string', 'max:2000'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'confirm_credit_invoice' => ['nullable', 'boolean'],
        ]);

        $this->warrantyPdfService->validateSelection(
            $request->boolean('attach_warranty_letter'),
            auth()->user()->business,
        );

        $invoice->load('items');
        $beforeSnapshot = DocumentEditLog::snapshot($invoice);

        DB::beginTransaction();

        try {
            $branchId = (int) $request->branch_id;
            $this->ensureBranchAllowed($branchId);

            $branch = Branch::where('business_id', $this->businessId())
                ->where('id', $branchId)
                ->firstOrFail();

            $customer = $this->createOrUpdateCustomerFromRequest($request, $branch->id);
            $dealer = $this->resolveDealer($request, $branch->id);
            $marketingPerson = $this->resolveMarketingPerson($request);
            $invoiceFormat = $this->invoiceFormatService->resolveForItems($request->items, $this->businessId(), $branch->id);

            $this->restoreInventoryForInvoice($invoice);
            StockMovement::where('reference_type', 'invoice')
                ->where('reference_id', $invoice->id)
                ->delete();
            $invoice->items()->delete();

            $invoice->branch_id = $branch->id;
            $invoice->customer_id = $customer?->id;
            $invoice->dealer_id = $dealer?->id;
            $invoice->marketing_person_id = $marketingPerson?->id;
            $invoice->marketer_id = $marketingPerson?->employee_id ?: $request->marketer_id;
            $invoice->lead_source = $request->lead_source;
            $invoice->invoice_format = $invoiceFormat;
            $invoice->payment_type = $request->payment_type;
            $invoice->credit_period_days = $request->payment_mode === 'CREDIT' ? (int) $request->credit_period_days : null;
            $invoice->attach_warranty_letter = $request->boolean('attach_warranty_letter');
            $invoice->lead_time = $request->lead_time;
            $invoice->cash_discount = $dealer && $invoiceFormat === InvoiceFormatService::DOMESTIC
                ? round((float) ($request->cash_discount ?? 0), 2)
                : 0;
            $invoice->sales_person_name = $marketingPerson?->name ?: ($request->marketing_person_name ?: $customer?->marketing_person_name);
            $invoice->marketing_person_name = $marketingPerson?->name ?: ($request->marketing_person_name ?: $customer?->marketing_person_name);
            $invoice->document_date = $request->document_date;
            $invoice->expiry_date = $request->expiry_date;
            $invoice->payment_mode = $request->payment_mode;
            $invoice->customer_name = $request->customer_name;
            $invoice->customer_email = $request->customer_email;
            $invoice->customer_phone = $request->customer_phone;
            $invoice->customer_gstin = $request->customer_gstin;
            $invoice->customer_state = $request->customer_state;
            $invoice->customer_pan = $request->customer_pan;
            $invoice->billing_address = $request->billing_address;
            $invoice->shipping_address = $request->shipping_address;
            $invoice->dispatch_address = $request->dispatch_address;
            $invoice->dispatch_from_address = $request->dispatch_from_address;
            $invoice->shipping_name = $request->shipping_name;
            $invoice->status = $request->status ?: $invoice->status;
            $invoice->notes = $request->notes;
            $invoice->terms = $request->terms;
            $invoice->payment_details = $request->payment_details;
            $this->applyBusinessBankDetails($invoice);
            $invoice->tax_label = $this->resolveInvoiceTaxLabel($request);
            $invoice->overall_tax_percent = 18;
            $invoice->save();

            $invoice->courier_charge = round((float) ($request->courier_charge ?? 0), 2);
            $invoice->installation_charge = round((float) ($request->installation_charge ?? 0), 2);
            $invoice->transport_charge = round((float) ($request->transport_charge ?? 0), 2);
            $invoice->freight_charge = round((float) ($request->freight_charge ?? 0), 2);
            $invoice->packing_charge = round((float) ($request->packing_charge ?? 0), 2);
            $invoice->wooden_packing_charge = round((float) ($request->wooden_packing_charge ?? 0), 2);
            [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff, $taxableTotal] = $this->saveItems(
                $invoice,
                $request->items,
                $dealer?->party_type,
            );
            $invoice->cash_discount = $this->documentCalculationService->validateCashDiscount(
                $dealer?->party_type,
                $invoiceFormat === InvoiceFormatService::DOMESTIC ? (float) ($request->cash_discount ?? 0) : 0,
                (float) ($grandTotal - $roundOff),
            );
            [$discountTotal, $taxTotal, $taxableTotal, $rawItemsTotal] = $this->documentCalculationService->applyCashDiscountToTotals(
                $discountTotal,
                $taxTotal,
                $taxableTotal,
                $grandTotal,
                $roundOff,
                (float) $invoice->cash_discount,
            );
            [$grandTotal, $roundOff, $additionalChargesTax] = $this->applyAdditionalCharges(
                $rawItemsTotal,
                0,
                $invoice,
            );

            $invoice->subtotal = $subtotal;
            $invoice->discount_total = $discountTotal;
            $invoice->additional_charges_tax = $additionalChargesTax;
            $invoice->tax_total = round($taxTotal + $additionalChargesTax, 2);
            $invoice->round_off = $roundOff;
            $invoice->grand_total = $grandTotal;
            [$tdsPercent, $tdsAmount] = $this->normalizedTdsAmounts($request, (float) $taxableTotal);
            if ($this->invoiceHasColumn('tds_percent')) {
                $invoice->tds_percent = $tdsPercent;
            }
            if ($this->invoiceHasColumn('tds_amount')) {
                $invoice->tds_amount = $tdsAmount;
            }
            $advanceAppliedAmount = $this->requestedAdvanceAppliedAmount(
                $request,
                $dealer?->business_name ?: (string) $request->customer_name,
                (int) $invoice->id,
                (float) $grandTotal
            );
            if ($this->invoiceHasColumn('advance_applied_amount')) {
                $invoice->advance_applied_amount = $advanceAppliedAmount;
            }
            $requestedInitialPaidAmount = $this->requestedInitialPaidAmount(
                $request,
                (float) $grandTotal,
                $advanceAppliedAmount,
                $tdsAmount,
            );
            $invoice->amount_in_words = AmountInWords::convert((float) $grandTotal);
            $invoice->save();
            $this->syncInitialInvoicePayment($invoice, $requestedInitialPaidAmount);
            $this->accountingPostingService->postInvoice($invoice->fresh(['items.product', 'branch']));
            $this->invoiceVoucherService->syncInvoiceVoucher($invoice->fresh(['items', 'dealer']));

            $this->reduceInventoryForInvoice($invoice);

            $this->documentAttachmentService->sync(
                $invoice,
                $request->file('warranty_files', []),
                $request->input('remove_warranty_attachment_ids', []),
            );

            DB::commit();

            try {
                $this->documentEditLogService->record($invoice, $beforeSnapshot, auth()->id());
            } catch (\Throwable $logError) {
                report($logError);
            }

            return redirect()
                ->route(
                    $this->rolePrefix().'.invoices.show',
                    $this->routeParams((int) $invoice->branch_id, ['invoice' => $invoice->id]),
                )
                ->withFragment('edit-history')
                ->with('success', 'Invoice updated successfully and stock refreshed.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Invoice update failed: '.$e->getMessage());
        }
    }

    public function print(Invoice|Branch|string|int $invoice, Invoice|string|int|null $nestedInvoice = null)
    {
        $invoice = $this->resolveInvoice($invoice, $nestedInvoice);
        $this->ensureInvoiceAccessible($invoice);
        $invoice->load(['items.product', 'business', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);
        $this->applyBusinessBankDetails($invoice);

        $printType = (string) request()->query('print_type', $invoice->business?->invoice_print_type ?: 'a4');
        if (in_array($printType, ['thermal_58', 'thermal_80'], true)) {
            if ($this->warrantyPdfService->hasOutputAttachments($invoice)) {
                $paper = $printType === 'thermal_58' ? [0, 0, 164.4, 2000] : [0, 0, 226.8, 2000];
                $bytes = $this->warrantyPdfService->renderWithPaper(
                    $invoice,
                    'documents.invoice.thermal',
                    compact('invoice', 'printType'),
                    $paper,
                );

                return response($bytes, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.($invoice->document_no ?? 'invoice').'.pdf"',
                ]);
            }

            return view('documents.invoice.thermal', compact('invoice', 'printType'));
        }

        if ($this->warrantyPdfService->hasOutputAttachments($invoice)) {
            $bytes = $this->warrantyPdfService->render($invoice, 'documents.invoice.pdf', compact('invoice'));

            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.($invoice->document_no ?? 'invoice').'.pdf"',
            ]);
        }

        return view('documents.invoice.print', compact('invoice'));
    }

    public function pdf(Invoice|Branch|string|int $invoice, Invoice|string|int|null $nestedInvoice = null)
    {
        $invoice = $this->resolveInvoice($invoice, $nestedInvoice);
        $this->ensureInvoiceAccessible($invoice);
        $invoice->load(['items.product', 'business', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);
        $this->applyBusinessBankDetails($invoice);

        $bytes = $this->warrantyPdfService->render($invoice, 'documents.invoice.pdf', ['invoice' => $invoice]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.($invoice->document_no ?? 'invoice').'.pdf"',
        ]);
    }

    public function email(Invoice|Branch|string|int $invoice, Invoice|string|int|null $nestedInvoice = null): RedirectResponse
    {
        $invoice = $this->resolveInvoice($invoice, $nestedInvoice);
        $this->ensureInvoiceAccessible($invoice);

        try {
            $this->sendInvoiceMailInternal($invoice);

            return back()->with('success', 'Invoice email sent successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Invoice email failed: '.$e->getMessage());
        }
    }

    public function sendWhatsapp(
        Invoice|Branch|string|int $invoice,
        Fast2SmsWhatsappService $whatsappService,
        Invoice|string|int|null $nestedInvoice = null
    ): RedirectResponse {
        $invoice = $this->resolveInvoice($invoice, $nestedInvoice);
        $this->ensureInvoiceAccessible($invoice);

        try {
            $invoice->loadMissing(['items.product', 'business', 'customer', 'branch', 'dealer']);

            $downloadUrl = $this->publicTemporarySignedRoute('shared.invoices.pdf', ['invoice' => $invoice->id]);

            $whatsappService->sendInvoiceReadyMessage(
                $invoice->business,
                $invoice,
                (string) ($invoice->customer_phone ?? ''),
                $downloadUrl
            );

            return back()->with('success', 'Invoice shared via WhatsApp successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'WhatsApp send failed: '.$e->getMessage());
        }
    }

    public function sharedPdf(Request $request, Invoice $invoice)
    {
        abort_unless($request->hasValidSignature(), 403);

        $invoice->loadMissing(['items.product', 'business', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);
        $this->applyBusinessBankDetails($invoice);

        $bytes = $this->warrantyPdfService->render($invoice, 'documents.invoice.pdf', ['invoice' => $invoice]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.($invoice->document_no ?? 'invoice').'.pdf"',
        ]);
    }

    protected function sendInvoiceMailInternal(Invoice $invoice): void
    {
        $invoice->loadMissing(['items.product', 'business', 'customer', 'branch', 'dealer', 'marketingPerson', 'warrantyAttachments']);
        $this->applyBusinessBankDetails($invoice);

        if (empty($invoice->customer_email)) {
            throw new \RuntimeException('Customer email is empty.');
        }

        $pdfBytes = $this->warrantyPdfService->render($invoice, 'documents.invoice.pdf', ['invoice' => $invoice]);

        Mail::send([], [], function ($message) use ($invoice, $pdfBytes) {
            $html = view('emails.document-mail', [
                'business' => $invoice->business,
                'customerName' => $invoice->customer_name ?? 'Customer',
                'documentTitle' => 'Tax Invoice',
                'documentNo' => $invoice->document_no ?? '',
                'amount' => $invoice->grand_total ?? 0,
                'logoUrl' => $this->embeddedDocumentLogoUrl($message, $invoice),
            ])->render();

            $message->to($invoice->customer_email)
                ->subject('Invoice '.($invoice->document_no ?? ''))
                ->html($html)
                ->attachData(
                    $pdfBytes,
                    ($invoice->document_no ?? 'invoice').'.pdf',
                    ['mime' => 'application/pdf']
                );
        });
    }

    protected function embeddedDocumentLogoUrl($message, Invoice $invoice): ?string
    {
        $logoPath = $invoice->business?->logo
            ? storage_path('app/public/'.ltrim($invoice->business->logo, '/'))
            : public_path('assets/img/nextgen_pro.png');

        if (! is_file($logoPath)) {
            return null;
        }

        try {
            return $message->embed($logoPath);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function publicTemporarySignedRoute(string $routeName, array $parameters = [], int $days = 30): string
    {
        $publicBaseUrl = $this->publicAppUrl();
        $configuredBaseUrl = rtrim((string) config('app.url'), '/');

        URL::forceRootUrl($publicBaseUrl);
        URL::forceScheme(parse_url($publicBaseUrl, PHP_URL_SCHEME) ?: 'https');

        try {
            return URL::temporarySignedRoute($routeName, now()->addDays($days), $parameters);
        } finally {
            URL::forceRootUrl($configuredBaseUrl ?: null);
            URL::forceScheme(null);
        }
    }

    protected function publicAppUrl(): string
    {
        $publicBaseUrl = rtrim((string) (env('APP_PUBLIC_URL') ?: config('app.url') ?: url('/')), '/');

        if (preg_match('/^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?$/i', $publicBaseUrl)) {
            throw new \RuntimeException('Set APP_PUBLIC_URL to your public HTTPS app URL before sending invoices via WhatsApp.');
        }

        return $publicBaseUrl;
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
                    'final_total' => $item['final_total'] ?? 0,
                    'tax_type' => $item['tax_type'] ?? 'IGST',
                    'tax_percent' => $item['tax_percent'] ?? 0,
                ];
            })
            ->values()
            ->all();

        if (! empty($items)) {
            $request->merge(['items' => $items]);
        }
    }

    protected function availableDealers(?int $branchId = null, ?int $excludeInvoiceId = null)
    {
        return Dealer::query()
            ->where('business_id', $this->businessId())
            ->whereIn('party_type', ['dealer', 'reseller'])
            ->where('status', true)
            ->orderBy('business_name')
            ->get()
            ->map(function (Dealer $dealer) use ($excludeInvoiceId) {
                $dealer->available_advance_amount = $this->availableAdvanceBalance($dealer->business_name, $excludeInvoiceId);

                return $dealer;
            });
    }

    protected function availableMarketingPeople(?int $includeId = null)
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

        $query = MarketingPerson::query()
            ->where('business_id', $this->businessId())
            ->whereKey((int) $request->marketing_person_id);

        $sourcePersonId = $request->filled('source_proforma_id')
            ? ProformaInvoice::query()
                ->where('business_id', $this->businessId())
                ->whereKey((int) $request->source_proforma_id)
                ->value('marketing_person_id')
            : null;

        if ((int) $sourcePersonId !== (int) $request->marketing_person_id) {
            $query->where('status', true);
        }

        return $query->firstOrFail();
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

    protected function applyCourierCharge(float $grandTotal, float $roundOff, float $courierCharge): array
    {
        return $this->documentCalculationService->applyCourierCharge($grandTotal, $roundOff, $courierCharge);
    }

    protected function applyAdditionalCharges(float $grandTotal, float $roundOff, Invoice $invoice): array
    {
        return $this->documentCalculationService->applyAdditionalCharges(
            $grandTotal,
            $roundOff,
            [
                $invoice->installation_charge,
                $invoice->transport_charge,
                $invoice->courier_charge,
                $invoice->freight_charge,
                $invoice->packing_charge,
                $invoice->wooden_packing_charge,
            ],
            18,
        );
    }

    protected function saveItems(Invoice $invoice, array $items, ?string $partyType = null, bool $preserveSubmittedPricing = false)
    {
        $subtotal = 0;
        $discountTotal = 0;
        $taxTotal = 0;
        $taxableTotal = 0;
        $rawGrandTotal = 0;
        $partyType = $partyType ?: $invoice->dealer?->party_type;
        $products = Product::query()
            ->with(['unit:id,name', 'category:id,name'])
            ->where('business_id', $this->businessId())
            ->where('branch_id', (int) $invoice->branch_id)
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
                (int) $invoice->branch_id,
                true,
                false,
                $product,
            );
            $mustNormalizeDomesticPercentage = $product
                && $this->productPriceService->productGroup($product) === InvoiceFormatService::DOMESTIC
                && $this->productPriceService->domesticDiscountPercent((string) ($item['price_type'] ?? '')) !== null;
            if ($product && (! $preserveSubmittedPricing || $mustNormalizeDomesticPercentage)) {
                $item = $this->productPriceService->applyMrpBasedPricing(
                    $item,
                    $product,
                    $partyType,
                    DocumentCalculationService::DISCOUNT_PER_LINE,
                );
            }
            $item['product_type'] = $this->productPriceService->productGroup($product);
            if ($item['product_type'] === InvoiceFormatService::PROFESSIONAL) {
                $item['discount_percent'] = 0;
                $item['discount_amount'] = 0;
            }
            $calculated = $this->documentCalculationService->calculateLine(
                $item,
                DocumentCalculationService::DISCOUNT_PER_LINE,
            );

            $savedItem = $invoice->items()->create([
                'product_id' => $item['product_id'] ?? null,
                'item_name' => $item['item_name'] ?? '',
                'description' => $item['description'] ?? '',
                'hsn_code' => $item['hsn_code'] ?? '',
                'model_number' => $item['model_number'] ?? '',
                'lead_time' => DocumentFormInput::itemLeadTime($item['lead_time'] ?? null),
                'serial_numbers' => $item['serial_numbers'] ?? null,
                'qty' => $calculated['qty'],
                'unit_name' => $item['unit_name'] ?? 'PCS',
                'price_type' => $item['price_type'],
                'product_type' => $item['product_type'],
                'mrp_snapshot' => $this->productPriceService->priceForProduct($product, 'mrp'),
                'purchase_price_snapshot' => round((float) ($product->purchase_price ?? 0), 2),
                'unit_price' => $calculated['unit_price'],
                'rate' => $calculated['unit_price'],
                'amount' => $calculated['amount'],
                'discount_percent' => $calculated['discount_percent'],
                'discount_amount' => $calculated['per_unit_discount'],
                'taxable_value' => $calculated['taxable_value'],
                'tax_type' => $this->normalizeInvoiceTaxLabel($invoice->tax_label ?: ($item['tax_type'] ?? 'IGST')),
                'tax_percent' => $calculated['tax_percent'],
                'tax_amount' => $calculated['tax_amount'],
                'line_total' => $calculated['line_total'],
                'branch_id' => $invoice->branch_id,
                'created_by' => auth()->id(),
            ]);

            $this->serialNumberService->allocate($invoice, $savedItem, $product, $serials);

            $subtotal += $calculated['amount'];
            $discountTotal += $calculated['line_discount'];
            $taxableTotal += $calculated['taxable_value'];
            $taxTotal += $calculated['tax_amount'];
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

    protected function reduceInventoryForInvoice(Invoice $invoice): void
    {
        $invoice->loadMissing(['items', 'branch']);

        foreach ($invoice->items as $invoiceItem) {
            if (! $invoiceItem->product_id) {
                continue;
            }

            $product = Product::where('business_id', $this->businessId())
                ->where('branch_id', (int) $invoice->branch_id)
                ->where('id', $invoiceItem->product_id)
                ->lockForUpdate()
                ->first();

            if (! $product) {
                throw new \RuntimeException('Product not found for stock update.');
            }

            if (! (int) $product->track_inventory) {
                continue;
            }

            $saleQty = (float) $invoiceItem->qty;
            $beforeQty = (float) ($product->current_stock ?? 0);

            if ($beforeQty < $saleQty) {
                throw new \RuntimeException("Insufficient stock for {$product->name}. Available: {$beforeQty}, Required: {$saleQty}");
            }

            $afterQty = $beforeQty - $saleQty;

            $product->current_stock = $afterQty;
            $product->save();
            $this->syncBranchStockForInvoice($product, $invoice, $saleQty, $afterQty, false);

            $movement = new StockMovement;
            $movement->business_id = $this->businessId();
            $movement->branch_id = (int) $invoice->branch_id;
            $movement->product_id = $product->id;
            $movement->from_branch_id = null;
            $movement->to_branch_id = null;
            $movementAt = $this->stockMovementDateTime($invoice->document_date);
            $movement->movement_date = $movementAt->toDateString();
            $movement->movement_at = $movementAt;
            $movement->movement_type = 'sold';
            $movement->qty = $saleQty;
            $movement->balance_qty = $afterQty;
            $movement->unit_cost = (float) ($product->purchase_price ?? 0);
            $movement->amount = round($saleQty * (float) ($product->purchase_price ?? 0), 2);
            $movement->reference_type = 'invoice';
            $movement->reference_id = $invoice->id;
            $movement->notes = 'Stock reduced from invoice '.$invoice->document_no;
            $movement->created_by = auth()->id();
            $movement->performed_by = auth()->id();
            $movement->save();
        }
    }

    protected function restoreInventoryForInvoice(Invoice $invoice): void
    {
        $invoice->loadMissing(['items', 'branch']);

        foreach ($invoice->items as $invoiceItem) {
            if (! $invoiceItem->product_id) {
                continue;
            }

            $product = Product::where('business_id', $this->businessId())
                ->where('branch_id', (int) $invoice->branch_id)
                ->where('id', $invoiceItem->product_id)
                ->lockForUpdate()
                ->first();

            if (! $product) {
                continue;
            }

            if (! (int) $product->track_inventory) {
                continue;
            }

            $restoreQty = (float) $invoiceItem->qty;
            $afterQty = (float) ($product->current_stock ?? 0) + $restoreQty;

            $product->current_stock = $afterQty;
            $product->save();
            $this->syncBranchStockForInvoice($product, $invoice, $restoreQty, $afterQty, true);

            $movement = new StockMovement;
            $movement->business_id = $this->businessId();
            $movement->branch_id = (int) $invoice->branch_id;
            $movement->product_id = $product->id;
            $movement->from_branch_id = null;
            $movement->to_branch_id = null;
            $movement->movement_date = now()->toDateString();
            $movement->movement_at = now();
            $movement->movement_type = 'adjustment_in';
            $movement->qty = $restoreQty;
            $movement->balance_qty = $afterQty;
            $movement->unit_cost = (float) ($product->purchase_price ?? 0);
            $movement->amount = round($restoreQty * (float) ($product->purchase_price ?? 0), 2);
            $movement->reference_type = 'invoice_update_restore';
            $movement->reference_id = $invoice->id;
            $movement->notes = 'Stock restored before invoice update '.$invoice->document_no;
            $movement->created_by = auth()->id();
            $movement->performed_by = auth()->id();
            $movement->save();
        }
    }

    protected function stockMovementDateTime(mixed $documentDate): Carbon
    {
        try {
            if ($documentDate instanceof \DateTimeInterface) {
                return Carbon::instance($documentDate)->setTimeFrom(now());
            }

            $date = trim((string) $documentDate);
            if ($date !== '') {
                return Carbon::parse($date)->setTimeFrom(now());
            }
        } catch (\Throwable) {
            //
        }

        return now();
    }

    protected function syncBranchStockForInvoice(
        Product $product,
        Invoice $invoice,
        float $quantity,
        float $closingQty,
        bool $isRestoration,
    ): void {
        $stock = ProductBranchStock::query()->firstOrNew([
            'business_id' => $product->business_id,
            'product_id' => $product->id,
            'branch_id' => $invoice->branch_id,
        ]);

        if (! $stock->exists) {
            $stock->branch_code_snapshot = $invoice->branch?->code;
        }

        if ($isRestoration) {
            $stock->inward_qty = (float) ($stock->inward_qty ?? 0) + $quantity;
        } else {
            $stock->outward_qty = (float) ($stock->outward_qty ?? 0) + $quantity;
        }

        $stock->closing_qty = $closingQty;
        $stock->closing_value = round($closingQty * (float) ($product->purchase_price ?? 0), 2);
        $stock->updated_by = auth()->id();
        $stock->last_movement_at = now();
        $stock->save();
    }

    protected function generateDocumentNo(?int $branchId = null): string
    {
        $business = auth()->user()->business;
        $branch = $branchId
            ? Branch::query()->where('business_id', $this->businessId())->find($branchId)
            : null;
        $prefix = $branch?->invoice_prefix ?: $branch?->code ?: $business?->invoice_prefix ?: 'NGP';
        $prefix = preg_replace('/(?:[-_\s]*INV)$/i', '', (string) $prefix);
        $prefix = trim((string) preg_replace('/[^A-Z0-9]+/i', '-', strtoupper((string) $prefix)), '-');
        $startNumber = max(1, (int) ($branch?->invoice_start_number ?? 1));
        $latestInvoice = Invoice::withTrashed()->where('business_id', $this->businessId())
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->latest('id')
            ->first();
        $nextSequence = $startNumber;

        if ($latestInvoice && preg_match('/(\d+)$/', (string) $latestInvoice->document_no, $matches)) {
            $nextSequence = max($startNumber, ((int) $matches[1]) + 1);
        }

        do {
            $documentNo = $prefix.'-INV-'.str_pad((string) $nextSequence, 5, '0', STR_PAD_LEFT);
            $nextSequence++;
        } while (Invoice::withTrashed()->where('document_no', $documentNo)->exists());

        return $documentNo;
    }

    protected function createOrUpdateCustomerFromRequest(Request $request, int $branchId): ?Customer
    {
        if (! $request->filled('customer_name')) {
            return null;
        }

        $customer = null;

        if ($request->filled('customer_phone')) {
            $customer = Customer::where('business_id', $this->businessId())
                ->where('phone', trim((string) $request->customer_phone))
                ->first();
        }

        if (! $customer) {
            $customer = Customer::where('business_id', $this->businessId())
                ->where(function ($q) use ($request) {
                    if ($request->filled('customer_gstin')) {
                        $q->orWhere('gstin', $request->customer_gstin);
                    }
                    if ($request->filled('customer_email')) {
                        $q->orWhere('email', $request->customer_email);
                    }
                    $q->orWhere('name', $request->customer_name);
                })
                ->first();
        }

        if (! $customer) {
            $customer = new Customer;
            $customer->business_id = $this->businessId();
            $customer->customer_code = $this->generateCustomerCode();
            $customer->created_by = auth()->id();
        }

        if ($this->customerHasBranchColumn()) {
            $customer->branch_id = $branchId;
        }

        $customer->name = $request->customer_name;
        $customer->email = $request->customer_email;
        $customer->phone = $request->customer_phone;
        $customer->gstin = $request->customer_gstin;
        $customer->pan = $request->customer_pan;
        $customer->state = $request->customer_state;
        $customer->billing_address = $request->billing_address;
        $customer->shipping_address = $request->shipping_address;
        $customer->sales_person_name = $request->sales_person_name ?: $customer->sales_person_name;
        $customer->marketing_person_name = $request->marketing_person_name ?: $customer->marketing_person_name;
        $customer->status = 1;
        $customer->save();

        return $customer;
    }

    protected function customerHasBranchColumn(): bool
    {
        static $hasColumn = null;

        if ($hasColumn === null) {
            $hasColumn = Schema::hasColumn('customers', 'branch_id');
        }

        return $hasColumn;
    }

    protected function generateCustomerCode(): string
    {
        $lastId = (Customer::where('business_id', $this->businessId())->max('id') ?? 0) + 1;

        return 'CUS-'.str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }

    protected function invoiceHasColumn(string $column): bool
    {
        static $columns = [];

        if (! array_key_exists($column, $columns)) {
            $columns[$column] = Schema::hasColumn('invoices', $column);
        }

        return $columns[$column];
    }

    protected function resolveSourceProformaForInvoice(Request $request): ?ProformaInvoice
    {
        if (! $request->filled('source_proforma_id')) {
            return null;
        }

        $sourceProforma = ProformaInvoice::query()
            ->where('business_id', $this->businessId())
            ->whereKey((int) $request->source_proforma_id)
            ->lockForUpdate()
            ->first();

        if (! $sourceProforma) {
            throw new \RuntimeException('Selected proforma invoice was not found.');
        }

        return $sourceProforma;
    }

    protected function existingInvoiceForSubmission(Request $request): ?Invoice
    {
        if (! $request->filled('submission_key') || ! $this->invoiceHasColumn('submission_key')) {
            return null;
        }

        return Invoice::query()
            ->where('business_id', $this->businessId())
            ->where('submission_key', (string) $request->submission_key)
            ->first();
    }

    protected function existingInvoiceForProforma(int $proformaId): ?Invoice
    {
        if (! $this->invoiceHasColumn('source_proforma_id')) {
            return null;
        }

        return Invoice::query()
            ->where('business_id', $this->businessId())
            ->where('source_proforma_id', $proformaId)
            ->first();
    }

    protected function redirectToExistingSubmissionInvoice(Request $request): ?RedirectResponse
    {
        $invoice = $this->existingInvoiceForSubmission($request);

        if (! $invoice && $request->filled('source_proforma_id')) {
            $invoice = $this->existingInvoiceForProforma((int) $request->source_proforma_id);
        }

        if (! $invoice) {
            return null;
        }

        return $this->redirectToInvoice(
            $invoice,
            'warning',
            'This invoice was already saved. Duplicate submit ignored.'
        );
    }

    protected function redirectToInvoice(Invoice $invoice, string $flashKey, string $message): RedirectResponse
    {
        return redirect()
            ->route(
                $this->rolePrefix().'.invoices.show',
                $this->routeParams((int) $invoice->branch_id, ['invoice' => $invoice->id]),
            )
            ->with($flashKey, $message);
    }

    protected function resolveInvoiceTaxLabel(Request $request): string
    {
        if ($request->filled('customer_state')) {
            return $this->stateIsTamilNadu((string) $request->customer_state) ? 'CGST/SGST' : 'IGST';
        }

        return $this->normalizeInvoiceTaxLabel($request->input('tax_label'));
    }

    protected function normalizeInvoiceTaxLabel(?string $label): string
    {
        $label = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $label)));

        if ($label === 'GST' || $label === 'CGST/SGST' || str_contains($label, 'CGST')) {
            return 'CGST/SGST';
        }

        return 'IGST';
    }

    protected function stateIsTamilNadu(string $state): bool
    {
        $state = strtoupper(trim(preg_replace('/\s+/', ' ', $state)));

        return $state === 'TN'
            || $state === 'TAMILNADU'
            || str_contains($state, 'TAMIL NADU');
    }

    protected function requestedInitialPaidAmount(Request $request, float $grandTotal, float $advanceAppliedAmount = 0.0, float $tdsAmount = 0.0): float
    {
        if (strtoupper((string) $request->input('payment_mode')) === 'CREDIT') {
            return 0;
        }

        $collectibleAmount = round(max(0, $grandTotal - $advanceAppliedAmount - $tdsAmount), 2);

        $requestedPaidAmount = $request->filled('paid_amount')
            ? round((float) $request->input('paid_amount', 0), 2)
            : 0.0;

        if ($requestedPaidAmount <= 0 && strtolower((string) $request->input('status')) === 'paid') {
            return $collectibleAmount;
        }

        return min(max(0, $requestedPaidAmount), $collectibleAmount);
    }

    protected function prefillFromInvoice(Invoice $invoice): array
    {
        return [
            'branch_id' => $invoice->branch_id,
            'dealer_id' => $invoice->dealer_id,
            'document_date' => optional($invoice->document_date)->format('Y-m-d'),
            'expiry_date' => optional($invoice->expiry_date)->format('Y-m-d'),
            'status' => $invoice->status,
            'customer_name' => $invoice->customer_name,
            'customer_email' => $invoice->customer_email,
            'customer_phone' => $invoice->customer_phone,
            'customer_gstin' => $invoice->customer_gstin,
            'customer_state' => $invoice->customer_state,
            'customer_pan' => $invoice->customer_pan,
            'marketer_id' => $invoice->marketer_id,
            'marketing_person_id' => $invoice->marketing_person_id,
            'lead_source' => $invoice->lead_source,
            'sales_person_name' => $invoice->sales_person_name,
            'marketing_person_name' => $invoice->marketing_person_name,
            'billing_address' => $invoice->billing_address,
            'shipping_address' => $invoice->shipping_address,
            'dispatch_address' => $invoice->dispatch_address,
            'dispatch_from_address' => $invoice->dispatch_from_address,
            'shipping_name' => $invoice->shipping_name,
            'notes' => $invoice->notes,
            'terms' => $invoice->terms,
            'payment_mode' => $invoice->payment_mode,
            'payment_type' => $invoice->payment_type,
            'credit_period_days' => $invoice->credit_period_days,
            'attach_warranty_letter' => (bool) $invoice->attach_warranty_letter,
            'lead_time' => $invoice->lead_time,
            'paid_amount' => (float) ($invoice->paid_amount ?? 0),
            'payment_details' => $invoice->payment_details,
            'advance_applied_amount' => (float) ($invoice->advance_applied_amount ?? 0),
            'tds_percent' => (float) ($invoice->tds_percent ?? 0),
            'tds_amount' => (float) ($invoice->tds_amount ?? 0),
            'installation_charge' => (float) ($invoice->installation_charge ?? 0),
            'transport_charge' => (float) ($invoice->transport_charge ?? 0),
            'courier_charge' => (float) ($invoice->courier_charge ?? 0),
            'freight_charge' => (float) ($invoice->freight_charge ?? 0),
            'packing_charge' => (float) ($invoice->packing_charge ?? 0),
            'wooden_packing_charge' => (float) ($invoice->wooden_packing_charge ?? 0),
            'cash_discount' => (float) ($invoice->cash_discount ?? 0),
            'tax_label' => $invoice->tax_label,
            'source_proforma_id' => $invoice->source_proforma_id,
            'subtotal' => (float) ($invoice->subtotal ?? 0),
            'discount_total' => (float) ($invoice->discount_total ?? 0),
            'tax_total' => (float) ($invoice->tax_total ?? 0),
            'round_off' => (float) ($invoice->round_off ?? 0),
            'grand_total' => (float) ($invoice->grand_total ?? 0),
            'items' => DocumentFormInput::snapshotDocumentItems($invoice->items, true),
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

    protected function applySourceProformaSnapshotToRequest(Request $request): void
    {
        if (! $request->filled('source_proforma_id')) {
            return;
        }

        // Product/rate details must come from the approved proforma snapshot, but
        // collection and charge details are editable on the Tax Invoice form.
        // Preserve submitted values instead of restoring stale proforma values.
        $submittedOverrides = $request->only([
            'payment_mode',
            'paid_amount',
            'payment_type',
            'lead_time',
            'payment_details',
            'confirm_credit_invoice',
            'installation_charge',
            'transport_charge',
            'courier_charge',
            'freight_charge',
            'packing_charge',
            'wooden_packing_charge',
            'cash_discount',
            'overall_tax_percent',
            'items',
        ]);

        $proforma = ProformaInvoice::query()
            ->with('items')
            ->where('business_id', $this->businessId())
            ->find((int) $request->source_proforma_id);

        if (! $proforma) {
            return;
        }

        $taxLabel = $this->stateIsTamilNadu((string) $proforma->customer_state) ? 'CGST/SGST' : 'IGST';
        $snapshot = $this->proformaConversionService->buildInvoicePrefill($proforma, $taxLabel);
        $snapshot['submission_key'] = $request->input('submission_key');
        $snapshot['source_proforma_id'] = $proforma->id;
        $request->merge(DocumentFormInput::overlaySubmittedDocumentFields($snapshot, $submittedOverrides));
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

    protected function requestedAdvanceAppliedAmount(
        Request $request,
        ?string $partyName,
        ?int $excludeInvoiceId,
        float $grandTotal
    ): float {
        if (! $this->invoiceHasColumn('advance_applied_amount') || ! $request->filled('advance_applied_amount')) {
            return 0.0;
        }

        $requestedAmount = round((float) $request->input('advance_applied_amount', 0), 2);
        if ($requestedAmount <= 0) {
            return 0.0;
        }

        $availableAmount = $this->availableAdvanceBalance($partyName, $excludeInvoiceId);

        if ($availableAmount <= 0) {
            throw new \RuntimeException('No customer advance balance is available for this customer / dealer.');
        }

        if ($requestedAmount > $availableAmount) {
            throw new \RuntimeException('Advance applied amount cannot be greater than the available customer advance balance.');
        }

        return min($requestedAmount, round($grandTotal, 2));
    }

    protected function availableAdvanceBalance(?string $partyName, ?int $excludeInvoiceId = null): float
    {
        $normalizedPartyName = $this->normalizeAdvancePartyName($partyName);
        if (! $normalizedPartyName) {
            return 0.0;
        }

        $receivedAmount = Voucher::query()
            ->where('business_id', $this->businessId())
            ->where('voucher_category', 'customer_advance_received')
            ->whereRaw('LOWER(TRIM(COALESCE(party_name, ""))) = ?', [$normalizedPartyName])
            ->sum('amount');

        $appliedAmount = Invoice::query()
            ->where('business_id', $this->businessId())
            ->when($excludeInvoiceId, fn ($query) => $query->where('id', '!=', $excludeInvoiceId))
            ->whereRaw('LOWER(TRIM(COALESCE(customer_name, ""))) = ?', [$normalizedPartyName])
            ->sum(DB::raw('COALESCE(advance_applied_amount, 0)'));

        return round(max(0, (float) $receivedAmount - (float) $appliedAmount), 2);
    }

    protected function normalizeAdvancePartyName(?string $partyName): ?string
    {
        $normalized = strtolower(trim(preg_replace('/\s+/', ' ', (string) $partyName)));

        return $normalized !== '' ? $normalized : null;
    }

    protected function invoiceAccountingPreview(?string $paymentMode = null): array
    {
        AccountLedger::ensureDefaultFinanceLedgers($this->businessId());

        return [
            'sales_income' => $this->ledgerDisplayName(['Sales Income', 'Sales', 'Direct Income']),
            'trade_receivables' => $this->ledgerDisplayName(['Trade Receivables']),
            'customer_advance' => $this->ledgerDisplayName(['Customer Advance / Deposit']),
            'inventory' => $this->ledgerDisplayName(['Inventory / Stock', 'Inventory Asset']),
            'cogs' => $this->ledgerDisplayName(['Cost of Goods Sold']),
            'collection_account' => $this->ledgerDisplayName(match (strtoupper(trim((string) $paymentMode))) {
                'CASH' => ['Cash In Hand'],
                'UPI' => ['UPI Account'],
                'BANK', 'ONLINE', 'CARD', 'CHEQUE' => ['Bank Account'],
                default => ['Trade Receivables'],
            }),
        ];
    }

    protected function ledgerDisplayName(array $names): string
    {
        foreach ($names as $name) {
            $ledgerName = AccountLedger::query()
                ->where('business_id', $this->businessId())
                ->where('name', $name)
                ->value('name');

            if ($ledgerName) {
                return (string) $ledgerName;
            }
        }

        return $names[0] ?? '-';
    }

    protected function normalizedTdsAmounts(Request $request, float $taxableTotal): array
    {
        $tdsPercent = round((float) $request->input('tds_percent', 0), 2);
        $tdsAmountInput = round((float) $request->input('tds_amount', 0), 2);

        if ($taxableTotal <= 0) {
            return [0.0, 0.0];
        }

        if ($tdsPercent > 0) {
            $tdsAmount = round(min($taxableTotal, ($taxableTotal * $tdsPercent) / 100), 2);

            return [$tdsPercent, $tdsAmount];
        }

        if ($tdsAmountInput > 0) {
            $tdsAmount = min($tdsAmountInput, round($taxableTotal, 2));

            return [round(($tdsAmount / $taxableTotal) * 100, 2), $tdsAmount];
        }

        return [0.0, 0.0];
    }

    protected function resolvePaymentStatus(float $paidAmount, float $pendingAmount): string
    {
        if ($paidAmount <= 0) {
            return 'unpaid';
        }

        if ($pendingAmount <= 0) {
            return 'paid';
        }

        return 'partial';
    }

    public function storeMovedInvoice(ProformaInvoice $proformaInvoice)
    {
        return $this->moveToInvoice($proformaInvoice);
    }
}
