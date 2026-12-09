<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\EwayBill;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\EwayBillService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class EwayBillController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $this->businessId())],
            'status' => ['nullable', Rule::in(array_keys(EwayBill::STATUSES))],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $query = EwayBill::query()
            ->with(['invoice', 'branch'])
            ->withCount('items')
            ->where('business_id', $this->businessId());

        if ($this->branchRestricted()) {
            $query->where('branch_id', $this->activeBranchId());
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        $query->when($request->filled('from_date'), fn ($q) => $q->whereDate('document_date', '>=', $request->from_date))
            ->when($request->filled('to_date'), fn ($q) => $q->whereDate('document_date', '<=', $request->to_date))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim((string) $request->search);
                $q->where(function ($nested) use ($search) {
                    $nested->where('document_no', 'like', "%{$search}%")
                        ->orWhere('eway_bill_no', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhereHas('invoice', fn ($invoiceQuery) => $invoiceQuery->where('document_no', 'like', "%{$search}%"));
                });
            });

        return view('admin.eway-bills.index', [
            'ewayBills' => $query->latest('document_date')->latest('id')->paginate(20)->withQueryString(),
            'branches' => $this->visibleBranches(),
            'canManage' => $this->canManage(),
            'isBranchRestricted' => $this->branchRestricted(),
            'activeBranchId' => $this->activeBranchId(),
        ]);
    }

    public function create(): View
    {
        abort_unless($this->canManage(), 403);
        $branchId = $this->activeBranchId();

        return view('admin.eway-bills.create', [
            'ewayBill' => new EwayBill([
                'document_date' => now(),
                'status' => 'draft',
                'transport_mode' => 'road',
                'vehicle_type' => 'regular',
                'submission_key' => (string) Str::uuid(),
            ]),
            'branches' => $this->visibleBranches(),
            'invoices' => $this->invoices($this->branchRestricted() ? $branchId : null),
            'products' => $this->products($this->branchRestricted() ? $branchId : null),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->canManage(), 403);
        $validated = $this->validateBill($request);
        $invoice = $this->invoiceForPayload($validated);
        $validated['items'] = $this->normaliseItems($validated['items'], $invoice);
        $this->validateProducts($validated['items'], (int) $invoice->branch_id);

        $ewayBill = DB::transaction(function () use ($validated, $invoice): EwayBill {
            $existing = EwayBill::query()
                ->where('business_id', $this->businessId())
                ->where('submission_key', $validated['submission_key'])
                ->first();
            if ($existing) {
                return $existing;
            }

            $totals = $this->totals($validated['items'], $invoice);
            $bill = EwayBill::create([
                ...$this->billValues($validated, $invoice),
                ...$totals,
                'business_id' => $this->businessId(),
                'document_no' => $this->nextDocumentNumber((int) $invoice->branch_id),
                'created_by' => auth()->id(),
            ]);
            $this->syncItems($bill, $validated['items'], $invoice);

            return $bill;
        }, 3);

        return redirect()->route('eway-bills.show', $ewayBill)
            ->with('success', 'E-Way Bill draft created successfully.');
    }

    public function show(EwayBill $ewayBill): View
    {
        $this->authorizeBill($ewayBill);
        $ewayBill->load(['items.product', 'invoice', 'business', 'branch', 'customer']);

        return view('admin.eway-bills.show', [
            'ewayBill' => $ewayBill,
            'canManage' => $this->canManage(),
            'apiConfigured' => app(EwayBillService::class)->configured($ewayBill->business),
        ]);
    }

    public function edit(EwayBill $ewayBill): View
    {
        $this->authorizeBill($ewayBill);
        abort_unless($this->canManage(), 403);
        abort_if(in_array($ewayBill->status, ['generated', 'cancelled'], true), 422, 'Generated or cancelled E-Way Bills cannot be edited.');
        $ewayBill->load('items');

        return view('admin.eway-bills.edit', [
            'ewayBill' => $ewayBill,
            'branches' => $this->visibleBranches(),
            'invoices' => $this->invoices($this->branchRestricted() ? (int) $ewayBill->branch_id : null),
            'products' => $this->products($this->branchRestricted() ? (int) $ewayBill->branch_id : null),
        ]);
    }

    public function update(Request $request, EwayBill $ewayBill): RedirectResponse
    {
        $this->authorizeBill($ewayBill);
        abort_unless($this->canManage(), 403);
        abort_if(in_array($ewayBill->status, ['generated', 'cancelled'], true), 422, 'Generated or cancelled E-Way Bills cannot be edited.');
        $validated = $this->validateBill($request, $ewayBill);
        $invoice = $this->invoiceForPayload($validated);
        $validated['items'] = $this->normaliseItems($validated['items'], $invoice);
        $this->validateProducts($validated['items'], (int) $invoice->branch_id);

        DB::transaction(function () use ($ewayBill, $validated, $invoice): void {
            $ewayBill->update([
                ...$this->billValues($validated, $invoice),
                ...$this->totals($validated['items'], $invoice),
            ]);
            $this->syncItems($ewayBill, $validated['items'], $invoice);
        }, 3);

        return redirect()->route('eway-bills.show', $ewayBill)
            ->with('success', 'E-Way Bill updated successfully.');
    }

    public function destroy(EwayBill $ewayBill): RedirectResponse
    {
        $this->authorizeBill($ewayBill);
        abort_unless($this->canManage(), 403);
        abort_if($ewayBill->status === 'generated', 422, 'A generated E-Way Bill must be cancelled through the gateway first.');
        $ewayBill->update(['status' => 'cancelled']);

        return redirect()->route('eway-bills.index')->with('success', 'E-Way Bill cancelled.');
    }

    public function print(EwayBill $ewayBill): View
    {
        $this->authorizeBill($ewayBill);
        $ewayBill->load(['items', 'invoice', 'business', 'branch']);

        return view('documents.eway-bill.print', compact('ewayBill'));
    }

    public function pdf(EwayBill $ewayBill)
    {
        $this->authorizeBill($ewayBill);
        $ewayBill->load(['items', 'invoice', 'business', 'branch']);

        return Pdf::loadView('documents.eway-bill.print', compact('ewayBill'))
            ->setPaper('a4')
            ->download($ewayBill->document_no.'.pdf');
    }

    public function invoiceData(Invoice $invoice)
    {
        abort_unless((int) $invoice->business_id === $this->businessId(), 403);
        if ($this->branchRestricted()) {
            abort_unless((int) $invoice->branch_id === $this->activeBranchId(), 403);
        }
        $invoice->load('items');

        return response()->json([
            'id' => $invoice->id,
            'branch_id' => $invoice->branch_id,
            'customer_id' => $invoice->customer_id,
            'customer_name' => $invoice->customer_name,
            'customer_phone' => $invoice->customer_phone,
            'customer_gstin' => $invoice->customer_gstin,
            'customer_state' => $invoice->customer_state,
            'billing_address' => $invoice->billing_address,
            'shipping_address' => $invoice->shipping_address,
            'dispatch_address' => $invoice->dispatch_address,
            'invoice_value' => (float) $invoice->grand_total,
            'items' => $invoice->items->map(fn ($item): array => [
                'invoice_item_id' => $item->id,
                'product_id' => $item->product_id,
                'item_name' => $item->item_name,
                'description' => $item->description,
                'hsn_code' => $item->hsn_code,
                'qty' => (float) $item->qty,
                'unit_name' => $item->unit_name,
                'unit_price' => (float) ($item->unit_price ?? $item->rate ?? 0),
                'taxable_value' => (float) $item->taxable_value,
                'tax_percent' => (float) $item->tax_percent,
            ])->values(),
        ]);
    }

    public function generate(EwayBill $ewayBill, EwayBillService $service): RedirectResponse
    {
        $this->authorizeBill($ewayBill);
        abort_unless($this->canManage(), 403);
        abort_if(in_array($ewayBill->status, ['generated', 'cancelled'], true), 422);

        $maySubmit = DB::transaction(function () use ($ewayBill): bool {
            $locked = EwayBill::query()->lockForUpdate()->findOrFail($ewayBill->id);
            if ($locked->status === 'generated' || ($locked->status === 'pending' && $locked->updated_at?->gt(now()->subMinutes(2)))) {
                return false;
            }
            $locked->update(['status' => 'pending', 'gateway_error' => null]);

            return true;
        });

        if (! $maySubmit) {
            return back()->with('warning', 'This E-Way Bill is already generated or being submitted.');
        }

        try {
            $result = $service->generate($ewayBill->fresh(['items', 'business', 'branch', 'invoice']));
            $ewayBill->update([
                'status' => 'generated',
                'eway_bill_no' => $result['eway_bill_no'],
                'generated_at' => $this->parseDate($result['generated_at']) ?? now(),
                'valid_until' => $this->parseDate($result['valid_until']),
                'gateway_response' => $result['response'],
                'gateway_error' => null,
            ]);

            return back()->with('success', 'E-Way Bill generated successfully.');
        } catch (Throwable $exception) {
            Log::warning('E-Way Bill generation failed.', [
                'eway_bill_id' => $ewayBill->id,
                'business_id' => $ewayBill->business_id,
                'exception' => $exception::class,
                'code' => $exception->getCode(),
            ]);
            $safeMessage = $this->safeGatewayError($exception);
            $ewayBill->update(['status' => 'failed', 'gateway_error' => $safeMessage]);

            return back()->with('error', 'E-Way Bill generation failed: '.$safeMessage);
        }
    }

    public function record(Request $request, EwayBill $ewayBill): RedirectResponse
    {
        $this->authorizeBill($ewayBill);
        abort_unless($this->canManage(), 403);
        abort_if(in_array($ewayBill->status, ['generated', 'cancelled'], true), 422, 'This E-Way Bill number cannot be changed.');
        $validated = $request->validate([
            'eway_bill_no' => [
                'required',
                'regex:/^(?:\d{12}|\d{14})$/',
                Rule::unique('eway_bills', 'eway_bill_no')
                    ->where('business_id', $this->businessId())
                    ->ignore($ewayBill->id),
            ],
            'generated_at' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after:generated_at'],
        ]);
        $ewayBill->update([
            'status' => 'generated',
            'eway_bill_no' => $validated['eway_bill_no'],
            'generated_at' => $validated['generated_at'] ?? now(),
            'valid_until' => $validated['valid_until'] ?? null,
            'gateway_error' => null,
        ]);

        return back()->with('success', 'E-Way Bill number recorded successfully.');
    }

    protected function validateBill(Request $request, ?EwayBill $bill = null): array
    {
        $request->merge([
            'customer_gstin' => strtoupper(trim((string) $request->customer_gstin)) ?: null,
            'transporter_id' => strtoupper(trim((string) $request->transporter_id)) ?: null,
            'vehicle_no' => strtoupper(trim((string) $request->vehicle_no)) ?: null,
        ]);

        $validator = Validator::make($request->all(), [
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('business_id', $this->businessId())],
            'invoice_id' => ['required', 'integer', Rule::exists('invoices', 'id')->where('business_id', $this->businessId())],
            'document_date' => ['required', 'date'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_gstin' => ['nullable', 'regex:/^\d{2}[0-9A-Z]{13}$/'],
            'billing_address' => ['nullable', 'string', 'max:5000'],
            'shipping_address' => ['nullable', 'string', 'max:5000'],
            'dispatch_address' => ['nullable', 'string', 'max:5000'],
            'to_place' => ['required', 'string', 'max:100'],
            'to_state' => ['required', 'string', 'max:100'],
            'to_state_code' => ['required', 'digits:2'],
            'to_pincode' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
            'transport_mode' => ['required', Rule::in(['road', 'rail', 'air', 'ship'])],
            'transporter_name' => ['nullable', 'string', 'max:100'],
            'transporter_id' => ['nullable', 'regex:/^\d{2}[0-9A-Z]{13}$/'],
            'transport_document_no' => ['nullable', 'required_unless:transport_mode,road', 'string', 'max:15'],
            'transport_document_date' => ['nullable', 'required_unless:transport_mode,road', 'date', 'after_or_equal:document_date'],
            'vehicle_no' => ['nullable', 'string', 'between:7,15'],
            'vehicle_type' => ['required', Rule::in(['regular', 'odc'])],
            'distance_km' => ['required', 'integer', 'between:1,4000'],
            'submission_key' => ['required', 'uuid', Rule::unique('eway_bills', 'submission_key')->where('business_id', $this->businessId())->ignore($bill?->id)],
            'items' => ['required', 'array', 'min:1', 'max:250'],
            'items.*.invoice_item_id' => ['nullable', 'integer', 'exists:invoice_items,id'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('business_id', $this->businessId())],
            'items.*.is_manual' => ['nullable', 'boolean'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.hsn_code' => ['required', 'regex:/^\d{4,8}$/'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_name' => ['nullable', 'string', 'max:50'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.taxable_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['required', 'numeric', 'between:0,100'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            $gstin = strtoupper(trim((string) $request->customer_gstin));
            $stateCode = (string) $request->to_state_code;
            if ($gstin !== '' && substr($gstin, 0, 2) !== $stateCode) {
                $validator->errors()->add('customer_gstin', 'The customer GSTIN state code must match the destination state code.');
            }

            if ($request->transport_mode === 'road'
                && blank($request->vehicle_no)
                && blank($request->transporter_id)) {
                $validator->errors()->add('vehicle_no', 'Enter a vehicle number or transporter ID for road transport.');
            }
        });

        return $validator->validate();
    }

    protected function invoiceForPayload(array $validated): Invoice
    {
        $invoice = Invoice::query()->with('items')->where('business_id', $this->businessId())->findOrFail((int) $validated['invoice_id']);
        abort_unless((int) $invoice->branch_id === (int) $validated['branch_id'], 422, 'The invoice does not belong to the selected branch.');
        if ($this->branchRestricted()) {
            abort_unless((int) $invoice->branch_id === $this->activeBranchId(), 403);
        }

        return $invoice;
    }

    protected function billValues(array $validated, Invoice $invoice): array
    {
        return [
            'branch_id' => $invoice->branch_id,
            'invoice_id' => $invoice->id,
            'customer_id' => $invoice->customer_id,
            'document_date' => $validated['document_date'],
            'status' => 'draft',
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'] ?? null,
            'customer_gstin' => strtoupper((string) ($validated['customer_gstin'] ?? '')) ?: null,
            'billing_address' => $validated['billing_address'] ?? null,
            'shipping_address' => $validated['shipping_address'] ?? null,
            'dispatch_address' => $validated['dispatch_address'] ?? null,
            'to_place' => $validated['to_place'],
            'to_state' => $validated['to_state'],
            'to_state_code' => $validated['to_state_code'],
            'to_pincode' => $validated['to_pincode'],
            'transport_mode' => $validated['transport_mode'],
            'transporter_name' => $validated['transporter_name'] ?? null,
            'transporter_id' => strtoupper((string) ($validated['transporter_id'] ?? '')) ?: null,
            'transport_document_no' => $validated['transport_document_no'] ?? null,
            'transport_document_date' => $validated['transport_document_date'] ?? null,
            'vehicle_no' => strtoupper((string) ($validated['vehicle_no'] ?? '')) ?: null,
            'vehicle_type' => $validated['vehicle_type'],
            'distance_km' => $validated['distance_km'],
            'submission_key' => $validated['submission_key'],
        ];
    }

    protected function totals(array $items, ?Invoice $invoice = null): array
    {
        $subtotal = 0;
        $taxTotal = 0;
        foreach ($items as $item) {
            $taxable = round((float) ($item['taxable_value'] ?? ((float) $item['qty'] * (float) $item['unit_price'])), 2);
            $tax = round($taxable * (float) $item['tax_percent'] / 100, 2);
            $subtotal += $taxable;
            $taxTotal += $tax;
        }

        $isFullInvoice = false;
        if ($invoice) {
            $hasOnlyLinkedItems = collect($items)
                ->every(fn (array $item) => filled($item['invoice_item_id'] ?? null));
            $selectedQuantities = collect($items)
                ->filter(fn (array $item) => filled($item['invoice_item_id'] ?? null))
                ->groupBy('invoice_item_id')
                ->map(fn ($rows) => round((float) $rows->sum('qty'), 3));
            $isFullInvoice = $hasOnlyLinkedItems
                && $selectedQuantities->count() === $invoice->items->count()
                && $invoice->items->every(function ($invoiceItem) use ($selectedQuantities): bool {
                    return abs(
                        (float) ($selectedQuantities->get($invoiceItem->id) ?? 0)
                        - (float) $invoiceItem->qty
                    ) < 0.0005;
                });
        }

        if ($isFullInvoice) {
            $taxTotal = (float) $invoice->tax_total;
            $invoiceValue = (float) $invoice->grand_total;
        } else {
            $invoiceValue = $subtotal + $taxTotal;
        }

        return [
            'subtotal' => round($subtotal, 2),
            'tax_total' => round($taxTotal, 2),
            'invoice_value' => round($invoiceValue, 2),
        ];
    }

    protected function normaliseItems(array $items, Invoice $invoice): array
    {
        $invoiceItems = $invoice->items->keyBy('id');
        $claimedQuantities = [];
        $errors = [];

        foreach ($items as $index => &$item) {
            $invoiceItemId = (int) ($item['invoice_item_id'] ?? 0);
            $qty = round((float) $item['qty'], 3);

            if ($invoiceItemId <= 0) {
                $item['invoice_item_id'] = null;
                $item['is_manual'] = true;
                $item['taxable_value'] = round($qty * (float) $item['unit_price'], 2);

                continue;
            }

            $source = $invoiceItems->get($invoiceItemId);
            if (! $source) {
                $errors["items.{$index}.invoice_item_id"] = 'This item does not belong to the selected invoice.';

                continue;
            }

            $sourceQty = (float) $source->qty;
            $claimedQuantities[$invoiceItemId] = round(
                ($claimedQuantities[$invoiceItemId] ?? 0) + $qty,
                3,
            );
            if ($sourceQty <= 0 || $claimedQuantities[$invoiceItemId] > $sourceQty + 0.0005) {
                $errors["items.{$index}.qty"] = 'The E-Way Bill quantity cannot exceed the invoiced quantity.';

                continue;
            }

            $unitTaxable = (float) $source->taxable_value / $sourceQty;
            $item = [
                ...$item,
                'invoice_item_id' => $source->id,
                'product_id' => $source->product_id,
                'is_manual' => false,
                'item_name' => $source->item_name,
                'description' => $source->description ?: ($item['description'] ?? null),
                'hsn_code' => $source->hsn_code ?: $item['hsn_code'],
                'qty' => $qty,
                'unit_name' => $source->unit_name ?: ($item['unit_name'] ?? 'NOS'),
                'unit_price' => (float) ($source->unit_price ?? $source->rate ?? 0),
                'taxable_value' => round($unitTaxable * $qty, 2),
                'tax_percent' => (float) $source->tax_percent,
            ];
        }
        unset($item);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $items;
    }

    protected function syncItems(EwayBill $bill, array $items, Invoice $invoice): void
    {
        $bill->items()->delete();
        foreach ($items as $item) {
            $invoiceItemId = $item['invoice_item_id'] ?? null;
            if ($invoiceItemId && ! $invoice->items->contains('id', (int) $invoiceItemId)) {
                throw new \RuntimeException('An E-Way Bill item does not belong to the selected invoice.');
            }
            $taxable = round((float) ($item['taxable_value'] ?? ((float) $item['qty'] * (float) $item['unit_price'])), 2);
            $tax = round($taxable * (float) $item['tax_percent'] / 100, 2);
            $bill->items()->create([
                'invoice_item_id' => $invoiceItemId,
                'product_id' => $item['product_id'] ?? null,
                'is_manual' => (bool) ($item['is_manual'] ?? false),
                'item_name' => $item['item_name'],
                'description' => $item['description'] ?? null,
                'hsn_code' => $item['hsn_code'],
                'qty' => $item['qty'],
                'unit_name' => $item['unit_name'] ?? null,
                'unit_price' => $item['unit_price'],
                'taxable_value' => $taxable,
                'tax_percent' => $item['tax_percent'],
                'tax_amount' => $tax,
                'line_total' => round($taxable + $tax, 2),
            ]);
        }
    }

    protected function validateProducts(array $items, int $branchId): void
    {
        $productIds = collect($items)->pluck('product_id')->filter()->unique()->values();
        if ($productIds->isEmpty()) {
            return;
        }

        $validCount = Product::query()
            ->where('business_id', $this->businessId())
            ->where('branch_id', $branchId)
            ->whereIn('id', $productIds)
            ->count();

        abort_if($validCount !== $productIds->count(), 422, 'One or more products do not belong to the selected branch.');
    }

    protected function nextDocumentNumber(int $branchId): string
    {
        $branch = Branch::query()->find($branchId);
        $base = strtoupper((string) ($branch?->code ?: 'EWB')).'-EWB-'.now()->format('Y').'-';
        $last = EwayBill::query()->where('business_id', $this->businessId())->where('document_no', 'like', $base.'%')->latest('id')->value('document_no');
        $sequence = $last && preg_match('/(\d+)$/', $last, $matches) ? ((int) $matches[1]) + 1 : 1;

        return $base.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }

    protected function products(?int $branchId)
    {
        return Product::query()->with('unit')->where('business_id', $this->businessId())
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->where('status', true)->orderBy('name')->get();
    }

    protected function invoices(?int $branchId)
    {
        return Invoice::query()->where('business_id', $this->businessId())
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->latest('document_date')->limit(500)->get();
    }

    protected function visibleBranches()
    {
        return Branch::query()->where('business_id', $this->businessId())->where('status', 1)
            ->when($this->branchRestricted(), fn ($q) => $q->whereKey($this->activeBranchId()))->orderBy('name')->get();
    }

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function branchRestricted(): bool
    {
        return ! auth()->user()->hasAnyRole(['Admin', 'Directors', 'Accounts', 'Auditor']);
    }

    protected function activeBranchId(): ?int
    {
        return auth()->user()->preferredBranchId(session()->has('active_branch_id') ? (int) session('active_branch_id') : null);
    }

    protected function canManage(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'Directors', 'Accounts', 'Store Manager', 'Billing', 'Sales', 'Delivery']);
    }

    protected function authorizeBill(EwayBill $bill): void
    {
        abort_unless((int) $bill->business_id === $this->businessId(), 403);
        if ($this->branchRestricted()) {
            abort_unless((int) $bill->branch_id === $this->activeBranchId(), 403);
        }
    }

    protected function parseDate(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    protected function safeGatewayError(Throwable $exception): string
    {
        $message = $exception->getMessage();

        if (str_starts_with($message, 'E-Way Bill requires ')
            || str_starts_with($message, 'E-Way Bill API is not configured')
            || str_starts_with($message, 'Could not connect to the E-Way Bill gateway')) {
            return Str::limit($message, 500);
        }

        return 'The gateway rejected the request. Verify the shipment and API configuration, then try again.';
    }
}
