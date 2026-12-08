<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuotationRequest;
use App\Http\Requests\UpdateQuotationRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Services\DocumentCalculationService;
use App\Services\InvoiceFormatService;
use App\Services\ProductPriceService;
use App\Services\WarrantyPdfService;
use App\Support\AmountInWords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class QuotationController extends Controller
{
    public function __construct(
        protected DocumentCalculationService $documentCalculationService,
        protected InvoiceFormatService $invoiceFormatService,
        protected ProductPriceService $productPriceService,
        protected WarrantyPdfService $warrantyPdfService,
    ) {
    }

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

        if ($user->hasRole('Billing')) {
            return 'billing';
        }

        if ($user->hasRole('Sales')) {
            return 'sales';
        }

        if ($user->hasRole('Store Manager')) {
            return 'store-manager';
        }

        if ($user->hasRole('CRM')) {
            return 'crm';
        }

        return 'admin';
    }

    protected function resolveQuotation(
        Quotation|Branch|string|int $quotation,
        Quotation|string|int|null $nestedQuotation = null
    ): Quotation {
        if ($quotation instanceof Quotation) {
            return $quotation;
        }

        if ($nestedQuotation instanceof Quotation) {
            return $nestedQuotation;
        }

        $id = $nestedQuotation ?: $quotation;

        return Quotation::query()->findOrFail((int) $id);
    }

    protected function activeBranchId(): ?int
    {
        if (request()->route('branch')) {
            $branch = request()->route('branch');

            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        $user = auth()->user();
        if ($user) {
            $preferred = $user->preferredBranchId(session()->has('active_branch_id') ? (int) session('active_branch_id') : null);
            if ($preferred) {
                return (int) $preferred;
            }
        }

        return Branch::query()
            ->where('business_id', auth()->user()->business_id)
            ->where('status', true)
            ->orderBy('id')
            ->value('id');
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

    protected function applyBusinessBankDetails(Quotation $quotation): void
    {
        foreach ($this->businessBankDetails() as $field => $value) {
            $quotation->{$field} = $value;
        }
    }

    public function index()
    {
        $quotations = Quotation::with('customer')
            ->where('business_id', auth()->user()->business_id)
            ->latest('id')
            ->paginate(15);

        return view('admin.quotations.index', compact('quotations'));
    }

    public function create()
    {
        $branchId = $this->activeBranchId();
        $products = Product::where('business_id', auth()->user()->business_id)
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->with(['unit:id,name'])
            ->where('status', true)
            ->orderBy('name')
            ->get();

        return view('admin.quotations.create', compact('products', 'branchId'));
    }

    public function store(StoreQuotationRequest $request)
    {
        DB::beginTransaction();

        try {
            $this->warrantyPdfService->validateSelection(
                $request->boolean('attach_warranty_letter'),
                auth()->user()->business,
            );
            $quotationNo = $this->generateQuotationNo();
            $customer = $this->createOrUpdateCustomerFromRequest($request);
            $branchId = (int) $this->activeBranchId();
            $invoiceFormat = $this->invoiceFormatService->resolveForItems(
                $request->items,
                (int) auth()->user()->business_id,
                $branchId,
            );

            $quotation = Quotation::create([
                'business_id' => auth()->user()->business_id,
                'branch_id' => $branchId,
                'customer_id' => $customer?->id,
                'quotation_no' => $quotationNo,
                'quotation_date' => $request->quotation_date,
                'expiry_date' => $request->expiry_date,
                'customer_name' => $request->customer_name,
                'customer_email' => $request->customer_email,
                'customer_phone' => $request->customer_phone,
                'customer_gstin' => $request->customer_gstin,
                'customer_state' => $request->customer_state,
                'customer_pan' => $request->customer_pan,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'shipping_name' => $request->shipping_name,
                'invoice_format' => $invoiceFormat,
                'payment_mode' => $request->payment_mode,
                'credit_period_days' => strtoupper((string) $request->payment_mode) === 'CREDIT'
                    ? (int) $request->credit_period_days
                    : null,
                'cash_discount' => 0,
                'attach_warranty_letter' => (bool) $request->boolean('attach_warranty_letter'),
                'status' => $request->status ?? 'draft',
                'notes' => $request->notes,
                'terms' => $request->terms,
                ...$this->businessBankDetails(),
                'tax_label' => $request->tax_label ?? 'IGST',
                'overall_tax_percent' => $request->overall_tax_percent ?? 0,
                'created_by' => auth()->id(),
            ]);

            [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff] = $this->saveItems($quotation, $request->items);

            $quotation->update([
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'amount_in_words' => AmountInWords::convert((float) $grandTotal),
            ]);

            DB::commit();

            return redirect()->route(
                $this->rolePrefix() . '.quotations.show',
                $this->routeParams((int) ($quotation->branch_id ?? 0), ['quotation' => $quotation->id]),
            )
                ->with('success', 'Quotation created successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Quotation creation failed: ' . $e->getMessage());
        }
    }

    public function show(Quotation|Branch|string|int $quotation, Quotation|string|int|null $nestedQuotation = null)
    {
        $quotation = $this->resolveQuotation($quotation, $nestedQuotation);
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        $quotation->load('items.product', 'business', 'customer');
        $this->applyBusinessBankDetails($quotation);

        return view('admin.quotations.show', compact('quotation'));
    }

    public function edit(Quotation|Branch|string|int $quotation, Quotation|string|int|null $nestedQuotation = null)
    {
        $quotation = $this->resolveQuotation($quotation, $nestedQuotation);
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        $quotation->load('items.product', 'customer');

        $branchId = (int) ($quotation->branch_id ?: $this->activeBranchId());
        $products = Product::where('business_id', auth()->user()->business_id)
            ->where('branch_id', $branchId)
            ->with(['unit:id,name'])
            ->where('status', true)
            ->orderBy('name')
            ->get();

        return view('admin.quotations.edit', compact('quotation', 'products'));
    }

    public function update(UpdateQuotationRequest $request, Quotation|Branch|string|int $quotation, Quotation|string|int|null $nestedQuotation = null)
    {
        $quotation = $this->resolveQuotation($quotation, $nestedQuotation);
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        DB::beginTransaction();

        try {
            $this->warrantyPdfService->validateSelection(
                $request->boolean('attach_warranty_letter'),
                auth()->user()->business,
            );
            $customer = $this->createOrUpdateCustomerFromRequest($request);
            $branchId = (int) ($quotation->branch_id ?: $this->activeBranchId());
            $invoiceFormat = $this->invoiceFormatService->resolveForItems(
                $request->items,
                (int) auth()->user()->business_id,
                $branchId,
            );

            $quotation->update([
                'branch_id' => $branchId,
                'customer_id' => $customer?->id,
                'quotation_date' => $request->quotation_date,
                'expiry_date' => $request->expiry_date,
                'customer_name' => $request->customer_name,
                'customer_email' => $request->customer_email,
                'customer_phone' => $request->customer_phone,
                'customer_gstin' => $request->customer_gstin,
                'customer_state' => $request->customer_state,
                'customer_pan' => $request->customer_pan,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'shipping_name' => $request->shipping_name,
                'invoice_format' => $invoiceFormat,
                'payment_mode' => $request->payment_mode,
                'credit_period_days' => strtoupper((string) $request->payment_mode) === 'CREDIT'
                    ? (int) $request->credit_period_days
                    : null,
                'cash_discount' => 0,
                'attach_warranty_letter' => (bool) $request->boolean('attach_warranty_letter'),
                'status' => $request->status ?? $quotation->status,
                'notes' => $request->notes,
                'terms' => $request->terms,
                ...$this->businessBankDetails(),
                'tax_label' => $request->tax_label ?? 'IGST',
                'overall_tax_percent' => $request->overall_tax_percent ?? 0,
            ]);

            $quotation->items()->delete();

            [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff] = $this->saveItems($quotation, $request->items);

            $quotation->update([
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'amount_in_words' => AmountInWords::convert((float) $grandTotal),
            ]);

            DB::commit();

            return redirect()->route(
                $this->rolePrefix() . '.quotations.show',
                $this->routeParams((int) ($quotation->branch_id ?? 0), ['quotation' => $quotation->id]),
            )
                ->with('success', 'Quotation updated successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Quotation update failed: ' . $e->getMessage());
        }
    }

    public function print(Quotation|Branch|string|int $quotation, Quotation|string|int|null $nestedQuotation = null)
    {
        $quotation = $this->resolveQuotation($quotation, $nestedQuotation);
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        $quotation->load('items.product', 'business', 'customer');
        $this->applyBusinessBankDetails($quotation);

        if ($quotation->attach_warranty_letter) {
            $bytes = $this->warrantyPdfService->render($quotation, 'documents.quotation.pdf', compact('quotation'));

            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$quotation->quotation_no.'.pdf"',
            ]);
        }

        return view('documents.quotation.print', compact('quotation'));
    }

    public function pdf(Quotation|Branch|string|int $quotation, Quotation|string|int|null $nestedQuotation = null)
    {
        $quotation = $this->resolveQuotation($quotation, $nestedQuotation);
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        $quotation->load('items.product', 'business', 'customer');
        $this->applyBusinessBankDetails($quotation);

        $bytes = $this->warrantyPdfService->render($quotation, 'documents.quotation.pdf', compact('quotation'));

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$quotation->quotation_no.'.pdf"',
        ]);
    }

    public function email(Quotation|Branch|string|int $quotation, Quotation|string|int|null $nestedQuotation = null)
    {
        $quotation = $this->resolveQuotation($quotation, $nestedQuotation);
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        if (!$quotation->customer_email) {
            return back()->with('warning', 'Customer email is missing.');
        }

        try {
            $quotation->load('items.product', 'business', 'customer');
            $this->applyBusinessBankDetails($quotation);

            $pdfBytes = $this->warrantyPdfService->render($quotation, 'documents.quotation.pdf', compact('quotation'));

            $html = view('emails.document-mail', [
                'business' => $quotation->business,
                'customerName' => $quotation->customer_name ?? 'Customer',
                'documentTitle' => 'Quotation',
                'documentNo' => $quotation->quotation_no ?? '',
                'amount' => $quotation->grand_total ?? 0,
            ])->render();

            Mail::html($html, function ($message) use ($quotation, $pdfBytes) {
                $message->to($quotation->customer_email)
                    ->subject('Quotation - ' . $quotation->quotation_no)
                    ->attachData($pdfBytes, $quotation->quotation_no . '.pdf', ['mime' => 'application/pdf']);
            });

            $quotation->update(['status' => 'sent']);

            return back()->with('success', 'Quotation emailed successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Quotation email failed: ' . $e->getMessage());
        }
    }

    protected function saveItems(Quotation $quotation, array $items): array
    {
        $subtotal = 0;
        $discountTotal = 0;
        $taxTotal = 0;
        $rawGrandTotal = 0;

        $products = Product::query()
            ->with('unit:id,name')
            ->where('business_id', $quotation->business_id)
            ->where('branch_id', $quotation->branch_id)
            ->whereIn('id', collect($items)->pluck('product_id')->filter()->map(fn ($id) => (int) $id))
            ->get()
            ->keyBy('id');

        foreach ($items as $row) {
            $product = $products->get((int) ($row['product_id'] ?? 0));
            if (! $product) {
                throw new \RuntimeException('The selected quotation product is unavailable for this branch.');
            }

            if (empty($row['price_type'])) {
                $row['price_type'] = $this->productPriceService->typesForProduct($product)[0];
            }

            $row = $this->productPriceService->applyAuthoritativePrice(
                $row,
                (int) $quotation->business_id,
                (int) $quotation->branch_id,
                true,
                false,
                $product,
            );
            $row = $this->productPriceService->applyMrpBasedPricing(
                $row,
                $product,
                null,
                DocumentCalculationService::DISCOUNT_PER_LINE,
            );
            $row['product_type'] = $this->productPriceService->productGroup($product);
            $calculated = $this->documentCalculationService->calculateLine(
                $row,
                DocumentCalculationService::DISCOUNT_PER_LINE,
            );

            $quotation->items()->create([
                'product_id' => $product->id,
                'item_name' => $row['item_name'],
                'description' => $row['description'] ?? null,
                'hsn_code' => $row['hsn_code'] ?? null,
                'model_number' => $row['model_number'] ?? null,
                'qty' => $calculated['qty'],
                'unit_name' => $row['unit_name'] ?? null,
                'rate' => $calculated['unit_price'],
                'amount' => $calculated['amount'],
                'unit_price' => $calculated['unit_price'],
                'price_type' => $row['price_type'],
                'product_type' => $row['product_type'],
                'mrp_snapshot' => $this->productPriceService->priceForProduct($product, 'mrp'),
                'discount_percent' => $calculated['discount_percent'],
                'discount_amount' => $calculated['line_discount'],
                'taxable_value' => $calculated['taxable_value'],
                'tax_type' => $row['tax_type'] ?? ($quotation->tax_label ?? 'IGST'),
                'tax_percent' => $calculated['tax_percent'],
                'tax_amount' => $calculated['tax_amount'],
                'line_total' => $calculated['line_total'],
            ]);

            $subtotal += $calculated['amount'];
            $discountTotal += $calculated['line_discount'];
            $taxTotal += $calculated['tax_amount'];
            $rawGrandTotal += $calculated['line_total'];
        }

        $grandTotal = round($rawGrandTotal);
        $roundOff = $grandTotal - $rawGrandTotal;

        return [
            round($subtotal, 2),
            round($discountTotal, 2),
            round($taxTotal, 2),
            round($grandTotal, 2),
            round($roundOff, 2),
        ];
    }

    protected function generateQuotationNo(): string
    {
        $business = auth()->user()->business;
        $prefix = $business?->invoice_prefix ?: 'QTN';

        $lastId = (Quotation::max('id') ?? 0) + 1;

        return $prefix . '-PI-' . str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }

    protected function createOrUpdateCustomerFromRequest(Request $request): ?Customer
    {
        if (!$request->filled('customer_name')) {
            return null;
        }

        $businessId = auth()->user()->business_id;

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

        $payload = [
            'business_id' => $businessId,
            'name' => $request->customer_name,
            'company_name' => $request->customer_name,
            'email' => $request->customer_email,
            'phone' => $request->customer_phone,
            'gstin' => $request->customer_gstin,
            'pan' => $request->customer_pan,
            'state' => $request->customer_state,
            'billing_address' => $request->billing_address,
            'shipping_address' => $request->shipping_address,
            'status' => true,
            'created_by' => auth()->id(),
        ];

        if (!$customer) {
            $payload['customer_code'] = $this->generateCustomerCode();
            return Customer::create($payload);
        }

        $customer->update($payload);

        return $customer;
    }

    protected function generateCustomerCode(): string
    {
        $lastId = (Customer::max('id') ?? 0) + 1;
        return 'CUS-' . str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }
}
