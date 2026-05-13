<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuotationRequest;
use App\Http\Requests\UpdateQuotationRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Support\AmountInWords;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class QuotationController extends Controller
{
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
        $products = Product::where('business_id', auth()->user()->business_id)
            ->where('status', true)
            ->orderBy('name')
            ->get();

        return view('admin.quotations.create', compact('products'));
    }

    public function store(StoreQuotationRequest $request)
    {
        DB::beginTransaction();

        try {
            $quotationNo = $this->generateQuotationNo();
            $customer = $this->createOrUpdateCustomerFromRequest($request);

            $quotation = Quotation::create([
                'business_id' => auth()->user()->business_id,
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
                'status' => $request->status ?? 'draft',
                'notes' => $request->notes,
                'terms' => $request->terms,
                'bank_name' => $request->bank_name,
                'bank_account_name' => $request->bank_account_name,
                'bank_account_no' => $request->bank_account_no,
                'bank_ifsc' => $request->bank_ifsc,
                'upi_id' => $request->upi_id,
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

    public function show(Quotation $quotation)
    {
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        $quotation->load('items.product', 'business', 'customer');

        return view('admin.quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation)
    {
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        $quotation->load('items.product', 'customer');

        $products = Product::where('business_id', auth()->user()->business_id)
            ->where('status', true)
            ->orderBy('name')
            ->get();

        return view('admin.quotations.edit', compact('quotation', 'products'));
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation)
    {
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        DB::beginTransaction();

        try {
            $customer = $this->createOrUpdateCustomerFromRequest($request);

            $quotation->update([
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
                'status' => $request->status ?? $quotation->status,
                'notes' => $request->notes,
                'terms' => $request->terms,
                'bank_name' => $request->bank_name,
                'bank_account_name' => $request->bank_account_name,
                'bank_account_no' => $request->bank_account_no,
                'bank_ifsc' => $request->bank_ifsc,
                'upi_id' => $request->upi_id,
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

    public function print(Quotation $quotation)
    {
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        $quotation->load('items.product', 'business', 'customer');

        return view('documents.quotation.print', compact('quotation'));
    }

    public function pdf(Quotation $quotation)
    {
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        $quotation->load('items.product', 'business', 'customer');

        $pdf = Pdf::loadView('documents.quotation.pdf', compact('quotation'))
            ->setPaper('a4', 'portrait');

        return $pdf->download($quotation->quotation_no . '.pdf');
    }

    public function email(Quotation $quotation)
    {
        abort_if($quotation->business_id !== auth()->user()->business_id, 403);

        if (!$quotation->customer_email) {
            return back()->with('warning', 'Customer email is missing.');
        }

        try {
            $quotation->load('items.product', 'business', 'customer');

            $pdf = Pdf::loadView('documents.quotation.pdf', compact('quotation'))
                ->setPaper('a4', 'portrait');

            Mail::raw('Please find attached quotation.', function ($message) use ($quotation, $pdf) {
                $message->to($quotation->customer_email)
                    ->subject('Quotation - ' . $quotation->quotation_no)
                    ->attachData($pdf->output(), $quotation->quotation_no . '.pdf');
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

        foreach ($items as $row) {
            $qty = (float) ($row['qty'] ?? 0);
            $unitPrice = (float) ($row['unit_price'] ?? 0);
            $discountPercent = (float) ($row['discount_percent'] ?? 0);
            $taxPercent = (float) ($row['tax_percent'] ?? 0);

            $base = $qty * $unitPrice;
            $discountAmount = ($base * $discountPercent) / 100;
            $afterDiscount = $base - $discountAmount;
            $taxAmount = ($afterDiscount * $taxPercent) / 100;
            $lineTotal = $afterDiscount + $taxAmount;

            $quotation->items()->create([
                'product_id' => $row['product_id'] ?? null,
                'item_name' => $row['item_name'],
                'description' => $row['description'] ?? null,
                'hsn_code' => $row['hsn_code'] ?? null,
                'model_number' => $row['model_number'] ?? null,
                'qty' => $qty,
                'unit_name' => $row['unit_name'] ?? null,
                'rate' => $unitPrice,
                'amount' => $base,
                'unit_price' => $unitPrice,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'tax_type' => $row['tax_type'] ?? ($quotation->tax_label ?? 'IGST'),
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'line_total' => $lineTotal,
            ]);

            $subtotal += $base;
            $discountTotal += $discountAmount;
            $taxTotal += $taxAmount;
            $rawGrandTotal += $lineTotal;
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
