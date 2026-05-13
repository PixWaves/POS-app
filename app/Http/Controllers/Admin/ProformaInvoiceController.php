<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProformaInvoice;
use App\Support\AmountInWords;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class ProformaInvoiceController extends Controller
{
    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Auditor')) return 'auditor';
        if ($user->hasRole('Billing')) return 'billing';
        if ($user->hasRole('Sales')) return 'sales';
        if ($user->hasRole('Store Manager')) return 'store-manager';
        if ($user->hasRole('Directors')) return 'directors';
        if ($user->hasRole('Accounts')) return 'accounts';
        if ($user->hasRole('CRM')) return 'crm';
        if ($user->hasRole('Delivery')) return 'delivery';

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

        if (session()->has('active_branch_id')) {
            return (int) session('active_branch_id');
        }

        if (!empty(auth()->user()->default_branch_id)) {
            return (int) auth()->user()->default_branch_id;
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

        if (!$this->isAdminTypeRole()) {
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

        if (!$this->isAdminTypeRole()) {
            abort_unless((int) $this->activeBranchId() === $branchId, 403);
        }
    }

    protected function ensureProformaAccessible(ProformaInvoice $proformaInvoice): void
    {
        abort_unless((int) $proformaInvoice->business_id === $this->businessId(), 403);

        if (!$this->isAdminTypeRole()) {
            abort_unless((int) $proformaInvoice->branch_id === (int) $this->activeBranchId(), 403);
        }
    }

    protected function routeParams(?int $branchId = null, array $extra = []): array
    {
        $params = $this->rolePrefix() === 'admin'
            ? []
            : ['branch' => $branchId ?: $this->activeBranchId()];

        return array_merge($params, $extra);
    }

    public function index(Request $request)
    {
        $query = ProformaInvoice::with(['customer', 'branch'])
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
        } elseif (!$this->isAdminTypeRole() && $branches->count() >= 1) {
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
            $products = Product::with('unit')
                ->where('business_id', $this->businessId())
                ->where('branch_id', $selectedBranchId)
                ->where('status', true)
                ->orderBy('name')
                ->get();
        }

        return view('admin.proforma.create', compact('products', 'branches', 'selectedBranchId'));
    }

    public function store(Request $request)
    {
        if (!$request->filled('branch_id')) {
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

        DB::beginTransaction();

        try {
            $branchId = (int) $validated['branch_id'];
            $this->ensureBranchAllowed($branchId);

            $customer = $this->createOrUpdateCustomerFromRequest($request, $branchId);
            $documentNo = $this->generateDocumentNo();

            $taxLabel = $this->resolveProformaTaxLabel($request);

            $proformaInvoice = ProformaInvoice::create([
                'business_id' => $this->businessId(),
                'branch_id' => $branchId,
                'customer_id' => $customer?->id,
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
                'shipping_name' => $request->shipping_name,
                'status' => $request->status ?? 'draft',
                'notes' => $request->notes,
                'terms' => $request->terms,
                'courier_charge' => round((float) ($request->courier_charge ?? 0), 2),
                'bank_name' => $request->bank_name,
                'bank_account_name' => $request->bank_account_name,
                'bank_account_no' => $request->bank_account_no,
                'bank_ifsc' => $request->bank_ifsc,
                'upi_id' => $request->upi_id,
                'tax_label' => $taxLabel,
                'overall_tax_percent' => $request->overall_tax_percent ?? 0,
                'created_by' => auth()->id(),
            ]);

            [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff] = $this->saveItems(
                $proformaInvoice,
                $validated['items'],
                $branchId
            );
            [$grandTotal, $roundOff] = $this->applyCourierCharge(
                $grandTotal,
                $roundOff,
                (float) ($proformaInvoice->courier_charge ?? 0)
            );

            $proformaInvoice->update([
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'round_off' => $roundOff,
                'grand_total' => $grandTotal,
                'amount_in_words' => AmountInWords::convert((float) $grandTotal),
            ]);

            DB::commit();

            return redirect()
                ->route(
                    $this->rolePrefix() . '.proforma.show',
                    $this->routeParams((int) $proformaInvoice->branch_id, ['proformaInvoice' => $proformaInvoice->id]),
                )
                ->with('success', 'Proforma invoice created successfully. Stock not reduced.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Proforma invoice creation failed: ' . $e->getMessage());
        }
    }

    public function show(ProformaInvoice $proformaInvoice)
    {
        $this->ensureProformaAccessible($proformaInvoice);

        $proformaInvoice->load(['items.product.unit', 'business', 'customer', 'branch']);

        return view('admin.proforma.show', compact('proformaInvoice'));
    }

    public function edit(ProformaInvoice $proformaInvoice)
{
    $this->ensureProformaAccessible($proformaInvoice);

    $proformaInvoice->load(['items.product', 'customer', 'branch']);

    $products = Product::with('unit')
        ->where('business_id', $this->businessId())
        ->where('branch_id', (int) $proformaInvoice->branch_id)
        ->where('status', true)
        ->orderBy('name')
        ->get([
            'id',
            'business_id',
            'branch_id',
            'unit_id',
            'name',
            'model_no',
            'hsn_sac_code',
            'sales_price',
            'tax_percent',
            'current_stock',
            'status',
        ]);

    $branches = $this->availableBranches();
    $selectedBranchId = old('branch_id', $proformaInvoice->branch_id);

    return view('admin.proforma.edit', compact(
        'proformaInvoice',
        'products',
        'branches',
        'selectedBranchId'
    ));
}

public function update(Request $request, ProformaInvoice $proformaInvoice)
{
    $this->ensureProformaAccessible($proformaInvoice);

    if (!$request->filled('branch_id')) {
        $request->merge(['branch_id' => (int) ($proformaInvoice->branch_id ?: $this->activeBranchId())]);
    }

    $validated = $this->validateProforma($request);

    DB::beginTransaction();

    try {
        $branchId = (int) $validated['branch_id'];
        $this->ensureBranchAllowed($branchId);

        $customer = $this->createOrUpdateCustomerFromRequest($request, $branchId);

        $taxLabel = $this->resolveProformaTaxLabel($request);

        $proformaInvoice->update([
            'branch_id' => $branchId,
            'customer_id' => $customer?->id,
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
            'shipping_name' => $request->shipping_name,
            'status' => $request->status ?? $proformaInvoice->status,
            'notes' => $request->notes,
            'terms' => $request->terms,
            'courier_charge' => round((float) ($request->courier_charge ?? 0), 2),
            'bank_name' => $request->bank_name,
            'bank_account_name' => $request->bank_account_name,
            'bank_account_no' => $request->bank_account_no,
            'bank_ifsc' => $request->bank_ifsc,
            'upi_id' => $request->upi_id,
            'tax_label' => $taxLabel,
            'overall_tax_percent' => $request->overall_tax_percent ?? 0,
        ]);

        $proformaInvoice->items()->delete();

        [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff] = $this->saveItems(
            $proformaInvoice,
            $validated['items'],
            $branchId
        );
        [$grandTotal, $roundOff] = $this->applyCourierCharge(
            $grandTotal,
            $roundOff,
            (float) ($proformaInvoice->courier_charge ?? 0)
        );

        $proformaInvoice->update([
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'tax_total' => $taxTotal,
            'round_off' => $roundOff,
            'grand_total' => $grandTotal,
            'amount_in_words' => AmountInWords::convert((float) $grandTotal),
        ]);

        DB::commit();

        return redirect()
            ->route(
                $this->rolePrefix() . '.proforma.show',
                $this->routeParams((int) $proformaInvoice->branch_id, ['proformaInvoice' => $proformaInvoice->id]),
            )
            ->with('success', 'Proforma invoice updated successfully. Stock not reduced.');
    } catch (\Throwable $e) {
        DB::rollBack();

        return back()->withInput()->with('error', 'Proforma invoice update failed: ' . $e->getMessage());
    }
}

    public function destroy(ProformaInvoice $proformaInvoice)
    {
        $this->ensureProformaAccessible($proformaInvoice);

        DB::beginTransaction();

        try {
            $proformaInvoice->items()->delete();
            $proformaInvoice->delete();

            DB::commit();

            return redirect()->route(
                $this->rolePrefix() . '.proforma.index',
                $this->routeParams((int) $proformaInvoice->branch_id),
            )
                ->with('success', 'Proforma invoice deleted successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Proforma invoice delete failed: ' . $e->getMessage());
        }
    }

    public function moveToInvoice(ProformaInvoice $proformaInvoice)
{
    $this->ensureProformaAccessible($proformaInvoice);

    $proformaInvoice->load(['items.product', 'customer', 'branch']);

    try {
        if (($proformaInvoice->status ?? '') === 'converted') {
            return back()->with('error', 'This proforma invoice is already converted.');
        }

        $prefill = [
            'source_proforma_id' => $proformaInvoice->id,
            'branch_id' => $proformaInvoice->branch_id,
            'document_date' => now()->toDateString(),
            'expiry_date' => $proformaInvoice->expiry_date
                ? \Carbon\Carbon::parse($proformaInvoice->expiry_date)->format('Y-m-d')
                : null,
            'customer_name' => $proformaInvoice->customer_name,
            'customer_email' => $proformaInvoice->customer_email,
            'customer_phone' => $proformaInvoice->customer_phone,
            'customer_gstin' => $proformaInvoice->customer_gstin,
            'customer_state' => $proformaInvoice->customer_state,
            'customer_pan' => $proformaInvoice->customer_pan,
            'billing_address' => $proformaInvoice->billing_address,
            'shipping_address' => $proformaInvoice->shipping_address,
            'shipping_name' => $proformaInvoice->shipping_name,
            'notes' => $proformaInvoice->notes,
            'terms' => $proformaInvoice->terms,
            'bank_name' => $proformaInvoice->bank_name,
            'bank_account_name' => $proformaInvoice->bank_account_name,
            'bank_account_no' => $proformaInvoice->bank_account_no,
            'bank_ifsc' => $proformaInvoice->bank_ifsc,
            'upi_id' => $proformaInvoice->upi_id,
            'courier_charge' => (float) ($proformaInvoice->courier_charge ?? 0),
            'tax_label' => $this->invoiceTaxLabelFromProforma($proformaInvoice),
            'overall_tax_percent' => (float) ($proformaInvoice->overall_tax_percent ?? 0),
            'items' => $proformaInvoice->items->map(function ($item) {
                return [
                    'product_id' => $item->product_id,
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'hsn_code' => $item->hsn_code,
                    'model_number' => $item->model_number,
                    'qty' => (int) $item->qty,
                    'unit_name' => $item->unit_name,
                    'unit_price' => (float) ($item->unit_price ?? $item->rate ?? 0),
                    'discount_percent' => (float) ($item->discount_percent ?? 0),
                    'discount_amount' => (float) ($item->discount_amount ?? 0),
                    'taxable_value' => (float) ($item->taxable_value ?? 0),
                    'tax_type' => $this->invoiceTaxLabelFromProforma($proformaInvoice),
                    'tax_percent' => (float) ($item->tax_percent ?? 0),
                ];
            })->toArray(),
        ];

        session()->flash('invoice_prefill_from_proforma', $prefill);

        return redirect()
            ->route($this->rolePrefix() . '.invoices.create', ['branch' => $proformaInvoice->branch_id])
            ->with('success', 'Proforma loaded into tax invoice create form. Please select payment details and save.');
    } catch (\Throwable $e) {
        return back()->with('error', 'Move to tax invoice failed: ' . $e->getMessage());
    }
}

    public function print(ProformaInvoice $proformaInvoice)
    {
        $this->ensureProformaAccessible($proformaInvoice);

        $proformaInvoice->load(['items.product.unit', 'business', 'customer', 'branch']);

        return view('documents.proforma.print', compact('proformaInvoice'));
    }

    public function pdf(ProformaInvoice $proformaInvoice)
    {
        $this->ensureProformaAccessible($proformaInvoice);

        $proformaInvoice->load(['items.product.unit', 'business', 'customer', 'branch']);

        $pdf = Pdf::loadView('documents.proforma.pdf', compact('proformaInvoice'))
            ->setPaper('a4', 'portrait');

        return $pdf->download(($proformaInvoice->document_no ?? 'proforma-invoice') . '.pdf');
    }

    public function email(ProformaInvoice $proformaInvoice)
{
    $this->ensureProformaAccessible($proformaInvoice);

    if (!$proformaInvoice->customer_email) {
        return back()->with('error', 'Customer email is missing.');
    }

    try {
        $this->assertMailDeliveryConfigured();

        $proformaInvoice->load(['items.product.unit', 'business', 'customer', 'branch']);

        $pdf = Pdf::loadView('documents.proforma.pdf', compact('proformaInvoice'))
            ->setPaper('a4', 'portrait');

        $html = '<p>Dear ' . e($proformaInvoice->customer_name ?? 'Customer') . ',</p>' .
            '<p>Please find your proforma invoice attached.</p>' .
            '<p>Regards,<br>' . e(config('app.name')) . '</p>';

        Mail::html($html, function ($message) use ($proformaInvoice, $pdf) {
            $message->to($proformaInvoice->customer_email, $proformaInvoice->customer_name)
                ->subject('Proforma Invoice - ' . ($proformaInvoice->document_no ?? ''))
                ->attachData(
                    $pdf->output(),
                    ($proformaInvoice->document_no ?? 'proforma-invoice') . '.pdf',
                    ['mime' => 'application/pdf']
                );
        });

        $proformaInvoice->update(['status' => 'sent']);

        return back()->with('success', 'Proforma invoice emailed successfully.');
    } catch (\Throwable $e) {
        return back()->with('error', 'Proforma invoice email failed: ' . $e->getMessage());
    }
}

    protected function validateProforma(Request $request): array
    {
        return $request->validate([
            'branch_id' => ['required', 'integer'],
            'document_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'courier_charge' => ['nullable', 'numeric', 'min:0'],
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
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.taxable_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.tax_type' => ['nullable', 'string', 'max:50'],
            'tax_label' => ['nullable', 'string', 'max:50'],


        ]);
    }

   protected function saveItems($proforma, array $items, $branchId)
{
    $subtotal = 0;
    $discountTotal = 0;
    $taxTotal = 0;
    $rawGrandTotal = 0;

    foreach ($items as $item) {
        $qty = max(0, (int) ($item['qty'] ?? 0));
        $price = max(0, (float) ($item['unit_price'] ?? 0));
        $amount = round($qty * $price, 2);

        $discount = max(0, (float) ($item['discount_amount'] ?? 0));
        if ($discount > $amount) {
            $discount = $amount;
        }

        $taxable = round(max(0, $amount - $discount), 2);
        $taxPercent = max(0, min(100, (float) ($item['tax_percent'] ?? 0)));
        $taxAmount = round(($taxable * $taxPercent) / 100, 2);
        $lineTotal = round($taxable + $taxAmount, 2);

        $proforma->items()->create([
            'product_id' => $item['product_id'] ?? null,
            'lead_time' => $item['lead_time'] ?? null,
            'item_name' => $item['item_name'] ?? '',
            'description' => $item['description'] ?? '',
            'model_number' => $item['model_number'] ?? '',
            'hsn_code' => $item['hsn_code'] ?? '',
            'qty' => $qty,
            'unit_name' => $item['unit_name'] ?? 'NOS',
            'unit_price' => $price,
            'rate' => $price,
            'amount' => $amount,
            'discount_percent' => round((float) ($item['discount_percent'] ?? 0), 2),
            'discount_amount' => $discount,
            'taxable_value' => $taxable,
            'tax_type' => $this->normalizeProformaTaxLabel($item['tax_type'] ?? ($proforma->tax_label ?? 'IGST')),
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'line_total' => $lineTotal,
        ]);

        $subtotal += $amount;
        $discountTotal += $discount;
        $taxTotal += $taxAmount;
        $rawGrandTotal += $lineTotal;
    }

    $roundOff = round($rawGrandTotal) - $rawGrandTotal;
    $grandTotal = round($rawGrandTotal + $roundOff, 2);

    return [
        round($subtotal, 2),
        round($discountTotal, 2),
        round($taxTotal, 2),
        $grandTotal,
        round($roundOff, 2),
    ];
    }

    protected function generateDocumentNo(): string
    {
        $business = auth()->user()->business;
        $prefix = $business?->invoice_prefix ?: 'PI';
        $lastId = (ProformaInvoice::where('business_id', $this->businessId())->max('id') ?? 0) + 1;

        return $prefix . '-PI-' . str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }

    protected function generateInvoiceDocumentNo(): string
    {
        $business = auth()->user()->business;
        $prefix = $business?->invoice_prefix ?: 'INV';
        $lastId = (Invoice::where('business_id', $this->businessId())->max('id') ?? 0) + 1;

        return $prefix . '-INV-' . str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }

    protected function createOrUpdateCustomerFromRequest(Request $request, int $branchId): ?Customer
    {
        if (!$request->filled('customer_name')) {
            return null;
        }

        $businessId = $this->businessId();

        $customer = null;

        if ($request->filled('customer_id')) {
            $customer = Customer::where('business_id', $businessId)->find($request->customer_id);
        }

        if (!$customer) {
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
            'status' => true,
            'created_by' => auth()->id(),
        ];

        if (Schema::hasColumn('customers', 'branch_id')) {
            $payload['branch_id'] = $branchId;
        }

        if (!$customer) {
            $payload['customer_code'] = $this->generateCustomerCode();
            return Customer::create($payload);
        }

        $customer->update($payload);

        return $customer;
    }

    public function storeMovedInvoice(ProformaInvoice $proformaInvoice)
    {
        return $this->moveToInvoice($proformaInvoice);
    }

    protected function generateCustomerCode(): string
    {
        $lastId = (Customer::where('business_id', $this->businessId())->max('id') ?? 0) + 1;
        return 'CUS-' . str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }

    protected function applyCourierCharge(float $grandTotal, float $roundOff, float $courierCharge): array
    {
        $rawGrandTotal = $grandTotal - $roundOff;
        $rawWithCourier = round($rawGrandTotal + max(0, $courierCharge), 2);
        $adjustedRoundOff = round(round($rawWithCourier) - $rawWithCourier, 2);
        $adjustedGrandTotal = round($rawWithCourier + $adjustedRoundOff, 2);

        return [$adjustedGrandTotal, $adjustedRoundOff];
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
}
