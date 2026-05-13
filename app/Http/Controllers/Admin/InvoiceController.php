<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Dealer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\ProformaInvoice;
use App\Services\Fast2SmsWhatsappService;
use App\Support\AmountInWords;
use App\Support\InvoicePaymentSupport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\View\View;


class InvoiceController extends Controller
{
    use InvoicePaymentSupport;

    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Auditor')) return 'auditor';
        if ($user->hasRole('Directors')) return 'directors';
        if ($user->hasRole('Accounts')) return 'accounts';
        if ($user->hasRole('Store Manager')) return 'store-manager';
        if ($user->hasRole('Billing')) return 'billing';
        if ($user->hasRole('Sales')) return 'sales';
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

    protected function ensureInvoiceAccessible(Invoice $invoice): void
    {
        abort_unless((int) $invoice->business_id === $this->businessId(), 403);

        if (!$this->isAdminTypeRole()) {
            abort_unless((int) $invoice->branch_id === (int) $this->activeBranchId(), 403);
        }
    }

    protected function routeParams(?int $branchId = null, array $extra = []): array
    {
        $params = $this->rolePrefix() === 'admin'
            ? []
            : ['branch' => $branchId ?: $this->activeBranchId()];

        return array_merge($params, $extra);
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
        } elseif (!empty($invoicePrefill['branch_id'])) {
            $selectedBranchId = (int) $invoicePrefill['branch_id'];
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
            $products = $this->getBranchProducts($selectedBranchId);
        }

        $dealers = $this->availableDealers($selectedBranchId);

        return view('admin.invoices.create', compact('products', 'branches', 'selectedBranchId', 'dealers', 'invoicePrefill'));
    }

    public function branchProductsJson(Request $request)
    {
        $branchId = (int) $request->get('branch_id');

        if ($branchId <= 0) {
            return response()->json([]);
        }

        $this->ensureBranchAllowed($branchId);

        $products = Product::query()
            ->with('unit:id,name')
            ->where('business_id', $this->businessId())
            ->where('branch_id', $branchId)
            ->where('status', 1)
            ->orderBy('name')
            ->get([
                'id',
                'unit_id',
                'name',
                'model_no',
                'hsn_sac_code',
                'dealer_price',
                'sales_price',
                'mrp',
                'tax_percent',
                'current_stock',
            ])
            ->map(function ($product) {
                $sellingPrice = (float) ($product->mrp ?? $product->sales_price ?? 0);

                return [
                    'id' => (int) $product->id,
                    'name' => $product->name,
                    'model_no' => $product->model_no,
                    'hsn_sac_code' => $product->hsn_sac_code,
                    'dealer_price' => (float) ($product->dealer_price ?? 0),
                    'sales_price' => $sellingPrice,
                    'mrp' => $sellingPrice,
                    'tax_percent' => (float) ($product->tax_percent ?? 0),
                    'current_stock' => (int) ($product->current_stock ?? 0),
                    'unit_name' => $product->unit?->name ?? 'PCS',
                ];
            })
            ->values();

        return response()->json($products);
    }

    protected function getBranchProducts(int $branchId)
{
    return Product::query()
        ->with('unit:id,name')
        ->where('business_id', $this->businessId())
        ->where('branch_id', $branchId)
        ->where('status', 1)
        ->orderBy('name')
        ->get([
            'id',
            'unit_id',
            'name',
            'model_no',
            'hsn_sac_code',
            'dealer_price',
            'sales_price',
            'mrp',
            'tax_percent',
            'current_stock',
        ]);
}

    public function store(Request $request): RedirectResponse
    {
        $this->mergeItemsFromPayload($request);

        $request->validate([
            'branch_id' => ['required', 'integer'],
            'dealer_id' => ['nullable', 'integer', Rule::exists('dealers', 'id')->where('business_id', $this->businessId())],
            'document_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'payment_mode' => ['required', 'in:CASH,UPI,CARD,ONLINE,CHEQUE,CREDIT'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_gstin' => ['nullable', 'string', 'max:30'],
            'customer_state' => ['required', 'string', 'max:100'],
            'courier_charge' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.unit_name' => ['nullable', 'string', 'max:50'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.taxable_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'source_proforma_id' => ['nullable', 'integer'],
            'submission_key' => ['nullable', 'string', 'max:100'],
        ]);

        DB::beginTransaction();

        try {
            $branchId = (int) $request->branch_id;
            $this->ensureBranchAllowed($branchId);

            $branch = Branch::where('business_id', $this->businessId())
                ->where('id', $branchId)
                ->firstOrFail();

            $customer = $this->createOrUpdateCustomerFromRequest($request, $branch->id);
            $dealer = $this->resolveDealer($request, $branch->id);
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

            $invoice = new Invoice();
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
            $invoice->round_off = 0;
            $invoice->grand_total = 0;
            $invoice->notes = $request->notes;
            $invoice->terms = $request->terms;
            $invoice->bank_name = $request->bank_name;
            $invoice->bank_account_name = $request->bank_account_name;
            $invoice->bank_account_no = $request->bank_account_no;
            $invoice->bank_ifsc = $request->bank_ifsc;
            $invoice->upi_id = $request->upi_id;
            $invoice->tax_label = $this->resolveInvoiceTaxLabel($request);
            $invoice->overall_tax_percent = (float) ($request->overall_tax_percent ?? 0);
            $invoice->created_by = auth()->id();
            $invoice->save();

            [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff] = $this->saveItems($invoice, $request->items);
            [$grandTotal, $roundOff] = $this->applyCourierCharge(
                $grandTotal,
                $roundOff,
                (float) ($invoice->courier_charge ?? 0)
            );

            $requestedInitialPaidAmount = $this->requestedInitialPaidAmount($request, (float) $grandTotal);

            $invoice->subtotal = $subtotal;
            $invoice->discount_total = $discountTotal;
            $invoice->tax_total = $taxTotal;
            $invoice->round_off = $roundOff;
            $invoice->grand_total = $grandTotal;
            $invoice->amount_in_words = AmountInWords::convert((float) $grandTotal);
            $invoice->save();
            $this->syncInitialInvoicePayment($invoice, $requestedInitialPaidAmount);

            $this->reduceInventoryForInvoice($invoice);

            if ($sourceProforma) {
                $sourceProforma->update(['status' => 'converted']);
            }

            DB::commit();

            $mailWarning = false;

            if (!empty($invoice->customer_email)) {
                try {
                    $this->sendInvoiceMailInternal($invoice);
                } catch (\Throwable $mailException) {
                    $mailWarning = true;
                }
            }

            return redirect()
                ->route(
                    $this->rolePrefix() . '.invoices.show',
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

            return back()->withInput()->with('error', 'Invoice creation failed: ' . $e->getMessage());
        }
    }

    public function show(Invoice $invoice): View
    {
        $this->ensureInvoiceAccessible($invoice);
        $invoice->load(['items.product', 'business', 'customer', 'branch', 'dealer']);

        return view('admin.invoices.show', compact('invoice'));
    }

    public function edit(Invoice $invoice): View
    {
        $this->ensureInvoiceAccessible($invoice);

        $invoice->load(['items.product', 'customer', 'branch', 'dealer']);

        $products = $this->getBranchProducts((int) $invoice->branch_id);
        $branches = $this->availableBranches();
        $selectedBranchId = old('branch_id', $invoice->branch_id);
        $dealers = $this->availableDealers((int) $invoice->branch_id);

        return view('admin.invoices.edit', compact('invoice', 'products', 'branches', 'selectedBranchId', 'dealers'));
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->mergeItemsFromPayload($request);

        $this->ensureInvoiceAccessible($invoice);

        $request->validate([
            'branch_id' => ['required', 'integer'],
            'dealer_id' => ['nullable', 'integer', Rule::exists('dealers', 'id')->where('business_id', $this->businessId())],
            'document_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'payment_mode' => ['required', 'in:CASH,UPI,CARD,ONLINE,CHEQUE,CREDIT'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_gstin' => ['nullable', 'string', 'max:30'],
            'customer_state' => ['required', 'string', 'max:100'],
            'courier_charge' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.item_name' => ['nullable', 'string', 'max:255'],
            'items.*.unit_name' => ['nullable', 'string', 'max:50'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.taxable_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::beginTransaction();

        try {
            $branchId = (int) $request->branch_id;
            $this->ensureBranchAllowed($branchId);

            $branch = Branch::where('business_id', $this->businessId())
                ->where('id', $branchId)
                ->firstOrFail();

            $customer = $this->createOrUpdateCustomerFromRequest($request, $branch->id);
            $dealer = $this->resolveDealer($request, $branch->id);

            $this->restoreInventoryForInvoice($invoice);
            StockMovement::where('reference_type', 'invoice')
                ->where('reference_id', $invoice->id)
                ->delete();
            $invoice->items()->delete();

            $invoice->branch_id = $branch->id;
            $invoice->customer_id = $customer?->id;
            $invoice->dealer_id = $dealer?->id;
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
            $invoice->shipping_name = $request->shipping_name;
            $invoice->status = $request->status ?: $invoice->status;
            $invoice->notes = $request->notes;
            $invoice->terms = $request->terms;
            $invoice->bank_name = $request->bank_name;
            $invoice->bank_account_name = $request->bank_account_name;
            $invoice->bank_account_no = $request->bank_account_no;
            $invoice->bank_ifsc = $request->bank_ifsc;
            $invoice->upi_id = $request->upi_id;
            $invoice->tax_label = $this->resolveInvoiceTaxLabel($request);
            $invoice->overall_tax_percent = (float) ($request->overall_tax_percent ?? 0);
            $invoice->save();

            [$subtotal, $discountTotal, $taxTotal, $grandTotal, $roundOff] = $this->saveItems($invoice, $request->items);

            $invoice->courier_charge = round((float) ($request->courier_charge ?? 0), 2);
            [$grandTotal, $roundOff] = $this->applyCourierCharge(
                $grandTotal,
                $roundOff,
                (float) ($invoice->courier_charge ?? 0)
            );
            $requestedInitialPaidAmount = $this->requestedInitialPaidAmount($request, (float) $grandTotal);

            $invoice->subtotal = $subtotal;
            $invoice->discount_total = $discountTotal;
            $invoice->tax_total = $taxTotal;
            $invoice->round_off = $roundOff;
            $invoice->grand_total = $grandTotal;
            $invoice->amount_in_words = AmountInWords::convert((float) $grandTotal);
            $invoice->save();
            $this->syncInitialInvoicePayment($invoice, $requestedInitialPaidAmount);

            $this->reduceInventoryForInvoice($invoice);

            DB::commit();

            return redirect()
                ->route(
                    $this->rolePrefix() . '.invoices.show',
                    $this->routeParams((int) $invoice->branch_id, ['invoice' => $invoice->id]),
                )
                ->with('success', 'Invoice updated successfully and stock refreshed.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Invoice update failed: ' . $e->getMessage());
        }
    }

    public function print(Invoice $invoice): View
    {
        $this->ensureInvoiceAccessible($invoice);
        $invoice->load(['items.product', 'business', 'customer', 'branch', 'dealer']);

        return view('documents.invoice.print', compact('invoice'));
    }

    public function pdf(Invoice $invoice)
    {
        $this->ensureInvoiceAccessible($invoice);
        $invoice->load(['items.product', 'business', 'customer', 'branch', 'dealer']);

        $pdf = Pdf::loadView('documents.invoice.pdf', ['invoice' => $invoice]);

        return $pdf->download(($invoice->document_no ?? 'invoice') . '.pdf');
    }

    public function email(Invoice $invoice): RedirectResponse
    {
        $this->ensureInvoiceAccessible($invoice);

        try {
            $this->sendInvoiceMailInternal($invoice);
            return back()->with('success', 'Invoice email sent successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Invoice email failed: ' . $e->getMessage());
        }
    }

    public function sendWhatsapp(Invoice $invoice, Fast2SmsWhatsappService $whatsappService): RedirectResponse
    {
        $this->ensureInvoiceAccessible($invoice);

        try {
            $invoice->loadMissing(['items.product', 'business', 'customer', 'branch', 'dealer']);

            $downloadUrl = URL::temporarySignedRoute(
                'shared.invoices.pdf',
                now()->addDays(30),
                ['invoice' => $invoice->id]
            );

            $whatsappService->sendInvoiceReadyMessage(
                $invoice->business,
                $invoice,
                (string) ($invoice->customer_phone ?? ''),
                $downloadUrl
            );

            return back()->with('success', 'Invoice shared via WhatsApp successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', 'WhatsApp send failed: ' . $e->getMessage());
        }
    }

    public function sharedPdf(Request $request, Invoice $invoice)
    {
        abort_unless($request->hasValidSignature(), 403);

        $invoice->loadMissing(['items.product', 'business', 'customer', 'branch', 'dealer']);

        return Pdf::loadView('documents.invoice.pdf', ['invoice' => $invoice])
            ->stream(($invoice->document_no ?? 'invoice') . '.pdf');
    }

    protected function sendInvoiceMailInternal(Invoice $invoice): void
    {
        $invoice->loadMissing(['items.product', 'business', 'customer', 'branch', 'dealer']);

        if (empty($invoice->customer_email)) {
            throw new \RuntimeException('Customer email is empty.');
        }

        $pdf = Pdf::loadView('documents.invoice.pdf', ['invoice' => $invoice]);

        Mail::send([], [], function ($message) use ($invoice, $pdf) {
            $message->to($invoice->customer_email)
                ->subject('Invoice ' . ($invoice->document_no ?? ''))
                ->html(
                    '<p>Dear ' . e($invoice->customer_name ?? 'Customer') . ',</p>' .
                    '<p>Please find your invoice attached.</p>' .
                    '<p>Regards,<br>' . e(config('app.name')) . '</p>'
                )
                ->attachData(
                    $pdf->output(),
                    ($invoice->document_no ?? 'invoice') . '.pdf',
                    ['mime' => 'application/pdf']
                );
        });
    }

    protected function mergeItemsFromPayload(Request $request): void
    {
        if (!$request->filled('items_payload')) {
            return;
        }

        $decoded = json_decode((string) $request->input('items_payload'), true);

        if (!is_array($decoded)) {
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
                    'unit_name' => $item['unit_name'] ?? 'PCS',
                    'qty' => $item['qty'] ?? 1,
                    'unit_price' => $item['unit_price'] ?? 0,
                    'discount_percent' => $item['discount_percent'] ?? 0,
                    'discount_amount' => $item['discount_amount'] ?? 0,
                    'taxable_value' => $item['taxable_value'] ?? 0,
                    'tax_type' => $item['tax_type'] ?? 'IGST',
                    'tax_percent' => $item['tax_percent'] ?? 0,
                ];
            })
            ->values()
            ->all();

        if (!empty($items)) {
            $request->merge(['items' => $items]);
        }
    }

    protected function availableDealers(?int $branchId = null)
    {
        return Dealer::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->when($branchId, function ($query) use ($branchId) {
                $query->where(function ($nested) use ($branchId) {
                    $nested->where('branch_id', $branchId)
                        ->orWhereNull('branch_id');
                });
            })
            ->orderBy('business_name')
            ->get();
    }

    protected function resolveDealer(Request $request, int $branchId): ?Dealer
    {
        if (!$request->filled('dealer_id')) {
            return null;
        }

        $dealer = Dealer::query()
            ->where('business_id', $this->businessId())
            ->whereKey((int) $request->dealer_id)
            ->first();

        if (!$dealer) {
            throw new \RuntimeException('Selected dealer is invalid.');
        }

        if ($dealer->branch_id && (int) $dealer->branch_id !== $branchId && !$this->isAdminTypeRole()) {
            throw new \RuntimeException('Selected dealer is not available for this branch.');
        }

        return $dealer;
    }

    protected function applyCourierCharge(float $grandTotal, float $roundOff, float $courierCharge): array
    {
        $rawGrandTotal = $grandTotal - $roundOff;
        $rawWithCourier = round($rawGrandTotal + max(0, $courierCharge), 2);
        $adjustedRoundOff = round(round($rawWithCourier) - $rawWithCourier, 2);
        $adjustedGrandTotal = round($rawWithCourier + $adjustedRoundOff, 2);

        return [$adjustedGrandTotal, $adjustedRoundOff];
    }

    protected function saveItems(Invoice $invoice, array $items)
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

        $invoice->items()->create([
            'product_id' => $item['product_id'] ?? null,
            'item_name' => $item['item_name'] ?? '',
            'description' => $item['description'] ?? '',
            'hsn_code' => $item['hsn_code'] ?? '',
            'model_number' => $item['model_number'] ?? '',
            'qty' => $qty,
            'unit_name' => $item['unit_name'] ?? 'PCS',
            'unit_price' => $price,
            'rate' => $price,
            'amount' => $amount,
            'discount_percent' => round((float) ($item['discount_percent'] ?? 0), 2),
            'discount_amount' => $discount,
            'taxable_value' => $taxable,
            'tax_type' => $this->normalizeInvoiceTaxLabel($invoice->tax_label ?: ($item['tax_type'] ?? 'IGST')),
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'line_total' => $lineTotal,
            'branch_id' => $invoice->branch_id,
            'created_by' => auth()->id(),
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

    protected function reduceInventoryForInvoice(Invoice $invoice): void
    {
        $invoice->loadMissing(['items', 'branch']);

        foreach ($invoice->items as $invoiceItem) {
            if (!$invoiceItem->product_id) {
                continue;
            }

            $product = Product::where('business_id', $this->businessId())
                ->where('branch_id', (int) $invoice->branch_id)
                ->where('id', $invoiceItem->product_id)
                ->lockForUpdate()
                ->first();

            if (!$product) {
                throw new \RuntimeException('Product not found for stock update.');
            }

            if (!(int) $product->track_inventory) {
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

            $movement = new StockMovement();
            $movement->business_id = $this->businessId();
            $movement->branch_id = (int) $invoice->branch_id;
            $movement->product_id = $product->id;
            $movement->from_branch_id = null;
            $movement->to_branch_id = null;
            $movement->movement_date = $invoice->document_date ?: now()->toDateString();
            $movement->movement_at = $invoice->document_date ? date('Y-m-d H:i:s', strtotime($invoice->document_date . ' ' . now()->format('H:i:s'))) : now();
            $movement->movement_type = 'sold';
            $movement->qty = $saleQty;
            $movement->balance_qty = $afterQty;
            $movement->unit_cost = (float) ($product->purchase_price ?? 0);
            $movement->amount = round($saleQty * (float) ($product->purchase_price ?? 0), 2);
            $movement->reference_type = 'invoice';
            $movement->reference_id = $invoice->id;
            $movement->notes = 'Stock reduced from invoice ' . $invoice->document_no;
            $movement->created_by = auth()->id();
            $movement->performed_by = auth()->id();
            $movement->save();
        }
    }

    protected function restoreInventoryForInvoice(Invoice $invoice): void
    {
        $invoice->loadMissing(['items', 'branch']);

        foreach ($invoice->items as $invoiceItem) {
            if (!$invoiceItem->product_id) {
                continue;
            }

            $product = Product::where('business_id', $this->businessId())
                ->where('branch_id', (int) $invoice->branch_id)
                ->where('id', $invoiceItem->product_id)
                ->lockForUpdate()
                ->first();

            if (!$product) {
                continue;
            }

            if (!(int) $product->track_inventory) {
                continue;
            }

            $restoreQty = (float) $invoiceItem->qty;
            $afterQty = (float) ($product->current_stock ?? 0) + $restoreQty;

            $product->current_stock = $afterQty;
            $product->save();

            $movement = new StockMovement();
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
            $movement->notes = 'Stock restored before invoice update ' . $invoice->document_no;
            $movement->created_by = auth()->id();
            $movement->performed_by = auth()->id();
            $movement->save();
        }
    }

    protected function generateDocumentNo(?int $branchId = null): string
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

            $customer = Customer::where('business_id', $this->businessId())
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

            if (!$customer) {
                $customer = new Customer();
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
            $customer->status = 1;
            $customer->save();

            return $customer;
        }

    protected function customerHasBranchColumn(): bool
    {
        static $hasColumn = null;

        if ($hasColumn === null) {
            $hasColumn = \Illuminate\Support\Facades\Schema::hasColumn('customers', 'branch_id');
        }

        return $hasColumn;
    }

    protected function generateCustomerCode(): string
    {
        $lastId = (Customer::where('business_id', $this->businessId())->max('id') ?? 0) + 1;
        return 'CUS-' . str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }

    protected function invoiceHasColumn(string $column): bool
    {
        static $columns = [];

        if (!array_key_exists($column, $columns)) {
            $columns[$column] = Schema::hasColumn('invoices', $column);
        }

        return $columns[$column];
    }

    protected function resolveSourceProformaForInvoice(Request $request): ?ProformaInvoice
    {
        if (!$request->filled('source_proforma_id')) {
            return null;
        }

        $sourceProforma = ProformaInvoice::query()
            ->where('business_id', $this->businessId())
            ->whereKey((int) $request->source_proforma_id)
            ->lockForUpdate()
            ->first();

        if (!$sourceProforma) {
            throw new \RuntimeException('Selected proforma invoice was not found.');
        }

        return $sourceProforma;
    }

    protected function existingInvoiceForSubmission(Request $request): ?Invoice
    {
        if (!$request->filled('submission_key') || !$this->invoiceHasColumn('submission_key')) {
            return null;
        }

        return Invoice::query()
            ->where('business_id', $this->businessId())
            ->where('submission_key', (string) $request->submission_key)
            ->first();
    }

    protected function existingInvoiceForProforma(int $proformaId): ?Invoice
    {
        if (!$this->invoiceHasColumn('source_proforma_id')) {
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

        if (!$invoice && $request->filled('source_proforma_id')) {
            $invoice = $this->existingInvoiceForProforma((int) $request->source_proforma_id);
        }

        if (!$invoice) {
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
                $this->rolePrefix() . '.invoices.show',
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

    protected function requestedInitialPaidAmount(Request $request, float $grandTotal): float
    {
        if (strtoupper((string) $request->input('payment_mode')) === 'CREDIT') {
            return 0;
        }

        if (!$request->filled('paid_amount')) {
            return round($grandTotal, 2);
        }

        return min(round((float) $request->input('paid_amount', 0), 2), round($grandTotal, 2));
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
