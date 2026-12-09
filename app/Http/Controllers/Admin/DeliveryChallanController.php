<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Customer;
use App\Models\DeliveryChallan;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Services\EwayBillService;
use App\Services\DeliveryChallanQuantityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class DeliveryChallanController extends Controller
{
    public function __construct(protected DeliveryChallanQuantityService $quantityService) {}

    public function index(Request $request): View
    {
        $query = DeliveryChallan::query()
            ->with(['branch', 'customer', 'invoice'])
            ->withCount('items')
            ->where('business_id', $this->businessId());

        if ($this->branchRestricted()) {
            $query->where('branch_id', $this->activeBranchId());
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        $query
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim((string) $request->search);
                $q->where(function ($sub) use ($search) {
                    $sub->where('challan_no', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhereHas('invoice', fn ($invoice) => $invoice->where('document_no', 'like', "%{$search}%"));
                });
            });

        return view('admin.delivery-challans.index', [
            'challans' => $query->latest('challan_date')->latest('id')->paginate(20)->withQueryString(),
            'branches' => $this->visibleBranches(),
            'canManage' => $this->canManage(),
        ]);
    }

    public function create(): View
    {
        abort_unless($this->canManage(), 403);

        $branchId = $this->activeBranchId();

        return view('admin.delivery-challans.create', [
            'challan' => new DeliveryChallan([
                'challan_date' => now(),
                'status' => 'draft',
                'purpose' => 'other',
                'transport_mode' => 'road',
                'vehicle_type' => 'regular',
                'submission_key' => (string) Str::uuid(),
            ]),
            'branches' => $this->visibleBranches(),
            'customers' => $this->customers($this->branchRestricted() ? $branchId : null),
            'products' => $this->products($this->branchRestricted() ? $branchId : null),
            'invoices' => $this->invoices($this->branchRestricted() ? $branchId : null),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->canManage(), 403);
        $validated = $this->validateChallan($request);
        $branchId = $this->resolveBranchId($validated);
        $validated['items'] = $this->linkInvoiceItems($validated);
        $this->validateProducts($validated['items'], $branchId);
        $this->validateDispatchQuantities($validated, null);

        $challan = DB::transaction(function () use ($validated, $branchId): DeliveryChallan {
            Business::query()->whereKey($this->businessId())->lockForUpdate()->firstOrFail();
            $this->validateDispatchQuantities($validated, null, true);

            $existing = DeliveryChallan::query()
                ->where('business_id', $this->businessId())
                ->where('submission_key', $validated['submission_key'])
                ->first();

            if ($existing) {
                return $existing;
            }

            $totals = $this->totals($validated['items']);
            $challan = DeliveryChallan::create([
                ...$this->challanValues($validated, $branchId),
                ...$totals,
                'business_id' => $this->businessId(),
                'challan_no' => $this->nextChallanNumber($branchId),
                'submission_key' => $validated['submission_key'],
                'created_by' => auth()->id(),
                'eway_status' => 'not_requested',
            ]);

            $this->syncItems($challan, $validated['items']);

            return $challan;
        }, 3);

        return redirect()
            ->route('delivery-challans.show', $challan)
            ->with('success', 'Delivery Challan created successfully.');
    }

    public function show(DeliveryChallan $deliveryChallan): View
    {
        $this->authorizeChallan($deliveryChallan);
        $deliveryChallan->load(['items.product', 'business', 'branch', 'customer', 'creator', 'invoice']);

        return view('admin.delivery-challans.show', [
            'challan' => $deliveryChallan,
            'canManage' => $this->canManage(),
        ]);
    }

    public function edit(DeliveryChallan $deliveryChallan): View
    {
        $this->authorizeChallan($deliveryChallan);
        abort_unless($this->canManage(), 403);
        abort_if($deliveryChallan->status === 'cancelled', 422, 'Cancelled challans cannot be edited.');

        $deliveryChallan->load('items');

        return view('admin.delivery-challans.edit', [
            'challan' => $deliveryChallan,
            'branches' => $this->visibleBranches(),
            'customers' => $this->customers($this->branchRestricted() ? (int) $deliveryChallan->branch_id : null),
            'products' => $this->products($this->branchRestricted() ? (int) $deliveryChallan->branch_id : null),
            'invoices' => $this->invoices($this->branchRestricted() ? (int) $deliveryChallan->branch_id : null),
        ]);
    }

    public function update(Request $request, DeliveryChallan $deliveryChallan): RedirectResponse
    {
        $this->authorizeChallan($deliveryChallan);
        abort_unless($this->canManage(), 403);
        abort_if($deliveryChallan->status === 'cancelled', 422, 'Cancelled challans cannot be edited.');

        $validated = $this->validateChallan($request, $deliveryChallan);
        $branchId = $this->resolveBranchId($validated);
        $validated['items'] = $this->linkInvoiceItems($validated);
        $this->validateProducts($validated['items'], $branchId);
        $this->validateDispatchQuantities($validated, $deliveryChallan);

        DB::transaction(function () use ($validated, $branchId, $deliveryChallan): void {
            $this->validateDispatchQuantities($validated, $deliveryChallan, true);
            $totals = $this->totals($validated['items']);
            $deliveryChallan->update([
                ...$this->challanValues($validated, $branchId),
                ...$totals,
            ]);
            $this->syncItems($deliveryChallan, $validated['items']);
        }, 3);

        return redirect()
            ->route('delivery-challans.show', $deliveryChallan)
            ->with('success', 'Delivery Challan updated successfully.');
    }

    public function destroy(DeliveryChallan $deliveryChallan): RedirectResponse
    {
        $this->authorizeChallan($deliveryChallan);
        abort_unless($this->canManage(), 403);

        $deliveryChallan->update(['status' => 'cancelled']);

        return redirect()
            ->route('delivery-challans.index')
            ->with('success', 'Delivery Challan cancelled. Its audit record was retained.');
    }

    public function print(DeliveryChallan $deliveryChallan): View
    {
        $this->authorizeChallan($deliveryChallan);
        $deliveryChallan->load(['items', 'business', 'branch', 'invoice']);

        return view('documents.delivery-challan.print', ['challan' => $deliveryChallan]);
    }

    public function pdf(DeliveryChallan $deliveryChallan)
    {
        $this->authorizeChallan($deliveryChallan);
        $deliveryChallan->load(['items', 'business', 'branch', 'invoice']);

        return Pdf::loadView('documents.delivery-challan.print', ['challan' => $deliveryChallan])
            ->setPaper('a4')
            ->download($deliveryChallan->challan_no.'.pdf');
    }

    public function generateEwayBill(
        DeliveryChallan $deliveryChallan,
        EwayBillService $ewayBillService
    ): RedirectResponse {
        $this->authorizeChallan($deliveryChallan);
        abort_unless($this->canManage(), 403);
        abort_if($deliveryChallan->status === 'cancelled', 422, 'Cancelled challans cannot generate E-Way Bills.');
        abort_if(! $deliveryChallan->eway_bill_required, 422, 'Enable E-Way Bill for this challan first.');

        $maySubmit = DB::transaction(function () use ($deliveryChallan): bool {
            $locked = DeliveryChallan::query()->lockForUpdate()->findOrFail($deliveryChallan->id);

            if (filled($locked->eway_bill_no)) {
                return false;
            }

            if ($locked->eway_status === 'pending' && $locked->updated_at?->gt(now()->subMinutes(2))) {
                return false;
            }

            $locked->update([
                'eway_status' => 'pending',
                'eway_error' => null,
            ]);

            return true;
        });

        if (! $maySubmit) {
            return back()->with('warning', 'This E-Way Bill is already generated or currently being submitted.');
        }

        try {
            $result = $ewayBillService->generate($deliveryChallan->fresh(['items', 'business', 'branch']));

            $deliveryChallan->update([
                'eway_status' => 'generated',
                'eway_bill_no' => $result['eway_bill_no'],
                'eway_generated_at' => $this->parseGatewayDate($result['generated_at']) ?? now(),
                'eway_valid_until' => $this->parseGatewayDate($result['valid_until']),
                'eway_response' => $result['response'],
                'eway_error' => null,
            ]);

            return back()->with('success', 'E-Way Bill generated successfully.');
        } catch (Throwable $exception) {
            Log::warning('E-Way Bill generation failed.', [
                'delivery_challan_id' => $deliveryChallan->id,
                'business_id' => $deliveryChallan->business_id,
                'exception' => $exception::class,
                'code' => $exception->getCode(),
            ]);

            $deliveryChallan->update([
                'eway_status' => 'failed',
                'eway_error' => 'The gateway rejected the request. Verify the shipment and API configuration, then try again.',
            ]);

            return back()->with('error', 'E-Way Bill generation failed. Verify the shipment and API configuration, then try again.');
        }
    }

    public function recordEwayBill(Request $request, DeliveryChallan $deliveryChallan): RedirectResponse
    {
        $this->authorizeChallan($deliveryChallan);
        abort_unless($this->canManage(), 403);

        $validated = $request->validate([
            'eway_bill_no' => ['required', 'regex:/^(?:\d{12}|\d{14})$/'],
            'eway_generated_at' => ['nullable', 'date'],
            'eway_valid_until' => ['nullable', 'date', 'after:eway_generated_at'],
        ]);

        $deliveryChallan->update([
            'eway_bill_required' => true,
            'eway_status' => 'generated',
            'eway_bill_no' => $validated['eway_bill_no'],
            'eway_generated_at' => $validated['eway_generated_at'] ?? now(),
            'eway_valid_until' => $validated['eway_valid_until'] ?? null,
            'eway_error' => null,
        ]);

        return back()->with('success', 'E-Way Bill number recorded successfully.');
    }

    protected function validateChallan(Request $request, ?DeliveryChallan $challan = null): array
    {
        return $request->validate([
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('business_id', $this->businessId()),
            ],
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('business_id', $this->businessId()),
            ],
            'invoice_id' => [
                'required',
                'integer',
                Rule::exists('invoices', 'id')->where('business_id', $this->businessId()),
            ],
            'challan_date' => ['required', 'date'],
            'purpose' => ['required', Rule::in(array_keys(DeliveryChallan::PURPOSES))],
            'status' => ['required', Rule::in(array_keys(DeliveryChallan::STATUSES))],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:30'],
            'recipient_gstin' => ['nullable', 'string', 'size:15'],
            'billing_address' => ['nullable', 'string', 'max:5000'],
            'shipping_address' => ['nullable', 'string', 'max:5000'],
            'dispatch_address' => ['nullable', 'string', 'max:5000'],
            'delivery_address' => ['required', 'string', 'max:1000'],
            'to_place' => ['required', 'string', 'max:100'],
            'to_state' => ['required', 'string', 'max:100'],
            // Delivery Challans accept the saved two-character state code used by
            // customer records (for example TN) as well as GST numeric codes.
            // Numeric-only validation belongs to the separate E-Way Bill form.
            'to_state_code' => ['nullable', 'string', 'size:2', 'regex:/^[A-Za-z0-9]{2}$/'],
            'to_pincode' => ['required_if:eway_bill_required,1', 'nullable', 'digits:6'],
            'transport_mode' => ['required', Rule::in(['road', 'rail', 'air', 'ship'])],
            'transporter_name' => ['nullable', 'string', 'max:100'],
            'transporter_id' => ['nullable', 'string', 'max:20'],
            'transport_document_no' => ['nullable', 'string', 'max:30'],
            'transport_document_date' => ['nullable', 'date'],
            'vehicle_no' => ['nullable', 'string', 'max:20'],
            'vehicle_type' => ['required', Rule::in(['regular', 'odc'])],
            'distance_km' => ['required_if:eway_bill_required,1', 'nullable', 'integer', 'between:1,4000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'eway_bill_required' => ['nullable', 'boolean'],
            'submission_key' => [
                'required',
                'uuid',
                ...($challan ? [
                    Rule::unique('delivery_challans', 'submission_key')
                        ->where('business_id', $this->businessId())
                        ->ignore($challan->id),
                ] : []),
            ],
            'items' => ['required', 'array', 'min:1', 'max:250'],
            'items.*.product_id' => [
                'nullable',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $this->businessId()),
            ],
            'items.*.invoice_item_id' => ['nullable', 'integer', 'exists:invoice_items,id'],
            'items.*.is_manual' => ['nullable', 'boolean'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.hsn_code' => ['required_if:eway_bill_required,1', 'nullable', 'string', 'max:20'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_name' => ['nullable', 'string', 'max:50'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['required', 'numeric', 'between:0,100'],
        ], [
            'to_state_code.size' => 'The state code must be exactly 2 characters.',
            'to_state_code.regex' => 'The state code may contain only letters or numbers.',
        ]);
    }

    protected function challanValues(array $validated, int $branchId): array
    {
        return [
            'branch_id' => $branchId,
            'customer_id' => $validated['customer_id'] ?? null,
            'invoice_id' => $validated['invoice_id'],
            'challan_date' => $validated['challan_date'],
            'purpose' => $validated['purpose'],
            'status' => $validated['status'],
            'recipient_name' => $validated['recipient_name'],
            'recipient_phone' => $validated['recipient_phone'] ?? null,
            'recipient_gstin' => strtoupper((string) ($validated['recipient_gstin'] ?? '')) ?: null,
            'billing_address' => $validated['billing_address'] ?? null,
            'shipping_address' => $validated['shipping_address'] ?? null,
            'dispatch_address' => $validated['dispatch_address'] ?? null,
            'delivery_address' => $validated['delivery_address'],
            'to_place' => $validated['to_place'],
            'to_state' => $validated['to_state'],
            'to_state_code' => strtoupper((string) ($validated['to_state_code'] ?? '')) ?: null,
            'to_pincode' => $validated['to_pincode'] ?? null,
            'transport_mode' => $validated['transport_mode'],
            'transporter_name' => $validated['transporter_name'] ?? null,
            'transporter_id' => strtoupper((string) ($validated['transporter_id'] ?? '')) ?: null,
            'transport_document_no' => $validated['transport_document_no'] ?? null,
            'transport_document_date' => $validated['transport_document_date'] ?? null,
            'vehicle_no' => strtoupper((string) ($validated['vehicle_no'] ?? '')) ?: null,
            'vehicle_type' => $validated['vehicle_type'],
            'distance_km' => $validated['distance_km'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'terms' => $validated['terms'] ?? null,
            'eway_bill_required' => (bool) ($validated['eway_bill_required'] ?? false),
            'submission_key' => $validated['submission_key'],
        ];
    }

    protected function totals(array $items): array
    {
        $subtotal = 0;
        $taxTotal = 0;

        foreach ($items as $item) {
            $taxable = round((float) $item['qty'] * (float) $item['unit_price'], 2);
            $tax = round($taxable * (float) $item['tax_percent'] / 100, 2);
            $subtotal += $taxable;
            $taxTotal += $tax;
        }

        return [
            'subtotal' => round($subtotal, 2),
            'tax_total' => round($taxTotal, 2),
            'grand_total' => round($subtotal + $taxTotal, 2),
        ];
    }

    protected function syncItems(DeliveryChallan $challan, array $items): void
    {
        $challan->items()->delete();

        foreach ($items as $item) {
            $taxable = round((float) $item['qty'] * (float) $item['unit_price'], 2);
            $tax = round($taxable * (float) $item['tax_percent'] / 100, 2);

            $challan->items()->create([
                'invoice_item_id' => $item['invoice_item_id'] ?? null,
                'product_id' => $item['product_id'] ?? null,
                'is_manual' => (bool) ($item['is_manual'] ?? false),
                'item_name' => $item['item_name'],
                'description' => $item['description'] ?? null,
                'hsn_code' => $item['hsn_code'] ?? null,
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

    protected function nextChallanNumber(int $branchId): string
    {
        $branch = Branch::query()->find($branchId);
        $prefix = strtoupper((string) ($branch?->code ?: 'DC'));
        $year = now()->format('Y');
        $base = "{$prefix}-DC-{$year}-";
        $latest = DeliveryChallan::query()
            ->where('business_id', $this->businessId())
            ->where('challan_no', 'like', $base.'%')
            ->orderByDesc('id')
            ->value('challan_no');
        $sequence = $latest && preg_match('/(\d+)$/', $latest, $matches)
            ? ((int) $matches[1]) + 1
            : 1;

        do {
            $number = $base.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
            $sequence++;
        } while (DeliveryChallan::query()
            ->where('business_id', $this->businessId())
            ->where('challan_no', $number)
            ->exists());

        return $number;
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

    public function invoiceData(Invoice $invoice)
    {
        abort_unless((int) $invoice->business_id === $this->businessId(), 403);
        if ($this->branchRestricted()) {
            abort_unless((int) $invoice->branch_id === $this->activeBranchId(), 403);
        }

        $invoice->load(['items.product', 'customer']);

        return response()->json([
            'id' => $invoice->id,
            'document_no' => $invoice->document_no,
            'branch_id' => $invoice->branch_id,
            'customer_id' => $invoice->customer_id,
            'customer_name' => $invoice->customer_name,
            'customer_phone' => $invoice->customer_phone,
            'customer_gstin' => $invoice->customer_gstin,
            'customer_state' => $invoice->customer_state,
            'billing_address' => $invoice->billing_address,
            'shipping_address' => $invoice->shipping_address,
            'dispatch_address' => $invoice->dispatch_address,
            'items' => $invoice->items->map(function ($item) use ($invoice): array {
                $alreadyDispatched = $this->dispatchedQuantity((int) $invoice->id, (int) $item->id);

                return [
                    'invoice_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'hsn_code' => $item->hsn_code,
                    'qty' => (float) $item->qty,
                    'remaining_qty' => $this->quantityService->remaining((float) $item->qty, $alreadyDispatched),
                    'unit_name' => $item->unit_name,
                    'unit_price' => (float) ($item->unit_price ?? $item->rate ?? 0),
                    'tax_percent' => (float) $item->tax_percent,
                ];
            })->values(),
        ]);
    }

    protected function invoices(?int $branchId = null)
    {
        return Invoice::query()
            ->where('business_id', $this->businessId())
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->latest('document_date')
            ->latest('id')
            ->limit(500)
            ->get(['id', 'branch_id', 'document_no', 'document_date', 'customer_name']);
    }

    protected function linkInvoiceItems(array $validated): array
    {
        $invoice = Invoice::query()
            ->with('items:id,invoice_id,product_id')
            ->where('business_id', $this->businessId())
            ->where('branch_id', (int) $validated['branch_id'])
            ->findOrFail((int) $validated['invoice_id']);

        foreach ($validated['items'] as &$item) {
            if (! empty($item['invoice_item_id']) || ! empty($item['is_manual']) || empty($item['product_id'])) {
                continue;
            }

            $matches = $invoice->items->where('product_id', (int) $item['product_id']);
            if ($matches->count() === 1) {
                $item['invoice_item_id'] = $matches->first()->id;
            }
        }
        unset($item);

        return $validated['items'];
    }

    protected function validateDispatchQuantities(array $validated, ?DeliveryChallan $current, bool $lock = false): void
    {
        $invoice = Invoice::query()
            ->where('business_id', $this->businessId())
            ->where('branch_id', (int) $validated['branch_id'])
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail((int) $validated['invoice_id']);

        $requestedByInvoiceItem = collect($validated['items'])
            ->filter(fn (array $item) => ! empty($item['invoice_item_id']))
            ->groupBy(fn (array $item) => (int) $item['invoice_item_id'])
            ->map(fn ($items) => (float) $items->sum(fn (array $item) => (float) $item['qty']));

        foreach ($requestedByInvoiceItem as $invoiceItemId => $requestedQuantity) {

            $invoiceItem = InvoiceItem::query()
                ->where('invoice_id', $invoice->id)
                ->when($lock, fn ($query) => $query->lockForUpdate())
                ->find((int) $invoiceItemId);

            if (! $invoiceItem) {
                throw new \RuntimeException('A delivery item does not belong to the selected invoice.');
            }

            $alreadyDispatched = $this->dispatchedQuantity(
                (int) $invoice->id,
                (int) $invoiceItem->id,
                $current?->id,
            );
            $this->quantityService->assertWithinInvoice(
                $requestedQuantity,
                (float) $invoiceItem->qty,
                $alreadyDispatched,
                (string) $invoiceItem->item_name,
            );
        }
    }

    protected function dispatchedQuantity(int $invoiceId, int $invoiceItemId, ?int $excludeChallanId = null): float
    {
        return (float) DB::table('delivery_challan_items')
            ->join('delivery_challans', 'delivery_challans.id', '=', 'delivery_challan_items.delivery_challan_id')
            ->where('delivery_challans.business_id', $this->businessId())
            ->where('delivery_challans.invoice_id', $invoiceId)
            ->where('delivery_challans.status', '!=', 'cancelled')
            ->where('delivery_challan_items.invoice_item_id', $invoiceItemId)
            ->when($excludeChallanId, fn ($query) => $query->where('delivery_challans.id', '!=', $excludeChallanId))
            ->sum('delivery_challan_items.qty');
    }

    protected function authorizeChallan(DeliveryChallan $challan): void
    {
        abort_unless((int) $challan->business_id === $this->businessId(), 403);

        if ($this->branchRestricted()) {
            abort_unless((int) $challan->branch_id === $this->activeBranchId(), 403);
        }
    }

    protected function resolveBranchId(array $validated): int
    {
        $branchId = $this->branchRestricted()
            ? $this->activeBranchId()
            : (int) $validated['branch_id'];

        abort_unless($branchId, 422, 'A branch is required.');

        return (int) $branchId;
    }

    protected function visibleBranches()
    {
        $query = Branch::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->orderBy('name');

        if ($this->branchRestricted()) {
            $query->whereKey($this->activeBranchId());
        }

        return $query->get();
    }

    protected function customers(?int $branchId)
    {
        return Customer::query()
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->when($branchId, fn ($q) => $q->where(function ($sub) use ($branchId) {
                $sub->whereNull('branch_id')->orWhere('branch_id', $branchId);
            }))
            ->orderBy('name')
            ->get();
    }

    protected function products(?int $branchId)
    {
        return Product::query()
            ->with(['unit', 'category'])
            ->where('business_id', $this->businessId())
            ->where('status', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();
    }

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function activeBranchId(): ?int
    {
        return auth()->user()->preferredBranchId(
            session()->has('active_branch_id') ? (int) session('active_branch_id') : null
        );
    }

    protected function branchRestricted(): bool
    {
        return auth()->user()->hasAnyRole(['Store Manager', 'Billing', 'Sales', 'Delivery']);
    }

    protected function canManage(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'Store Manager', 'Billing', 'Sales', 'Delivery']);
    }

    protected function parseGatewayDate(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }
}
