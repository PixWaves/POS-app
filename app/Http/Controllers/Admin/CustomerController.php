<?php

namespace App\Http\Controllers\Admin;

use App\Exports\CustomersExport;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\ProformaInvoice;
use App\Services\ProductPriceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class CustomerController extends Controller
{
    protected function rolePrefix(): string
    {
        $user = auth()->user();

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

        if ($user->hasRole('Auditor')) {
            return 'auditor';
        }

        if ($user->hasRole('CRM')) {
            return 'crm';
        }

        return 'admin';
    }

    protected function customerRouteParams(Request $request, int $customerId): array
    {
        if ($request->route('branch')) {
            return [
                'branch' => $request->route('branch'),
                'customer' => $customerId,
            ];
        }

        return ['customer' => $customerId];
    }

    protected function resolveCustomer(
        Customer|Branch|string|int $customer,
        Customer|string|int|null $nestedCustomer = null
    ): Customer {
        if ($customer instanceof Customer) {
            return $customer;
        }

        if ($nestedCustomer instanceof Customer) {
            return $nestedCustomer;
        }

        $id = $nestedCustomer ?: $customer;

        return Customer::query()->findOrFail((int) $id);
    }

    public function index(Request $request)
    {
        $businessId = (int) auth()->user()->business_id;
        $this->syncInvoiceCustomers($businessId);
        $this->syncProformaCustomers($businessId);

        $routeBranch = $request->route('branch');
        $selectedBranchId = $routeBranch
            ? (int) (is_object($routeBranch) ? $routeBranch->id : $routeBranch)
            : (int) $request->input('branch_id', 0);
        $clientType = $request->input('client_type', 'all');
        $branches = Branch::query()
            ->where('business_id', $businessId)
            ->orderBy('name')
            ->get();

        $customers = $this->filteredCustomersQuery($request, $businessId, $selectedBranchId, $clientType)
            ->withCount(['invoices', 'proformaInvoices'])
            ->withSum('invoices as total_purchase', 'grand_total')
            ->withSum('invoices as total_paid', 'paid_amount')
            ->withSum('invoices as total_pending', 'pending_amount')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'branches', 'selectedBranchId', 'clientType'));
    }

    public function export(Request $request, string $format)
    {
        abort_unless(in_array($format, ['xlsx', 'csv'], true), 404);

        $businessId = (int) auth()->user()->business_id;
        $scope = $request->input('scope', 'filtered');
        $routeBranch = $request->route('branch');
        $selectedBranchId = $routeBranch
            ? (int) (is_object($routeBranch) ? $routeBranch->id : $routeBranch)
            : (int) $request->input('branch_id', 0);
        $clientType = $request->input('client_type', 'all');

        $query = $scope === 'all'
            ? Customer::query()->where('business_id', $businessId)
            : $this->filteredCustomersQuery($request, $businessId, $selectedBranchId, $clientType);

        if ($scope === 'selected') {
            $ids = collect(explode(',', (string) $request->input('selected_ids')))
                ->filter(fn ($id) => ctype_digit($id) && (int) $id > 0)
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            abort_if($ids->isEmpty(), 422, 'Select at least one customer before exporting.');
            $query->whereKey($ids);
        }

        $writerType = $format === 'csv' ? ExcelWriter::CSV : ExcelWriter::XLSX;

        return Excel::download(
            new CustomersExport($query->orderBy('name')),
            'customers-'.now()->format('Y-m-d').'.'.$format,
            $writerType,
        );
    }

    protected function filteredCustomersQuery(
        Request $request,
        int $businessId,
        int $selectedBranchId,
        string $clientType
    ) {
        return Customer::query()
            ->where('business_id', $businessId)
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('gstin', 'like', "%{$search}%")
                        ->orWhere('customer_code', 'like', "%{$search}%");
                });
            })
            ->when($selectedBranchId > 0, function ($q) use ($selectedBranchId) {
                $q->where(function ($sub) use ($selectedBranchId) {
                    if (Schema::hasColumn('customers', 'branch_id')) {
                        $sub->where('branch_id', $selectedBranchId);
                    }

                    $sub->orWhereHas('invoices', function ($invoiceQuery) use ($selectedBranchId) {
                        $invoiceQuery->where('branch_id', $selectedBranchId);
                    })->orWhereHas('proformaInvoices', function ($proformaQuery) use ($selectedBranchId) {
                        $proformaQuery->where('branch_id', $selectedBranchId);
                    });
                });
            })
            ->when($clientType === 'tax_invoice', function ($q) {
                $q->whereHas('invoices');
            })
            ->when($clientType === 'proforma', function ($q) {
                $q->whereHas('proformaInvoices');
            })
            ->when($clientType === 'both', function ($q) {
                $q->whereHas('invoices')->whereHas('proformaInvoices');
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status === 'active'));
    }

    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'sales_person_name' => ['nullable', 'string', 'max:150'],
            'marketing_person_name' => ['nullable', 'string', 'max:150'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'pan' => ['nullable', 'string', 'max:30'],
            'state' => ['nullable', 'string', 'max:100'],
            'tax_type' => ['nullable', 'string', 'max:50'],
            'allotted_price_type' => ['nullable', Rule::in(array_merge([''], array_keys(ProductPriceService::TYPES)))],
            'billing_address' => ['nullable', 'string'],
            'shipping_address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ]);

        try {
            $customer = Customer::create([
                'business_id' => auth()->user()->business_id,
                'customer_code' => $this->generateCustomerCode(),
                'name' => $request->name,
                'company_name' => $request->company_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'alternate_phone' => $request->alternate_phone,
                'sales_person_name' => $request->sales_person_name,
                'marketing_person_name' => $request->marketing_person_name,
                'gstin' => $request->gstin,
                'pan' => $request->pan,
                'state' => $request->state,
                'tax_type' => $request->tax_type,
                'allotted_price_type' => $request->allotted_price_type ?: null,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'notes' => $request->notes,
                'status' => $request->boolean('status', true),
                'created_by' => auth()->id(),
            ]);

            return redirect()->route($this->rolePrefix() . '.customers.show', $this->customerRouteParams($request, $customer->id))
                ->with('success', 'Customer created successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Customer creation failed: ' . $e->getMessage());
        }
    }

    public function show(Customer|Branch|string|int $customer, Customer|string|int|null $nestedCustomer = null)
    {
        $customer = $this->resolveCustomer($customer, $nestedCustomer);
        abort_if($customer->business_id !== auth()->user()->business_id, 403);

        $customer->load([
            'invoices' => function ($q) {
                $q->latest('id');
            },
            'quotations' => function ($q) {
                $q->latest('id');
            },
            'proformaInvoices' => function ($q) {
                $q->latest('id');
            },
        ]);

        $summary = [
            'total_purchase' => (float) $customer->invoices()->sum('grand_total'),
            'total_paid' => (float) $customer->invoices()->sum('paid_amount'),
            'total_pending' => (float) $customer->invoices()->sum('pending_amount'),
            'invoice_count' => (int) $customer->invoices()->count(),
            'quotation_count' => (int) $customer->quotations()->count(),
            'proforma_count' => (int) $customer->proformaInvoices()->count(),
            'last_purchase_date' => optional($customer->invoices()->latest('document_date')->first())->document_date,
        ];

        return view('admin.customers.show', compact('customer', 'summary'));
    }

    public function edit(Customer|Branch|string|int $customer, Customer|string|int|null $nestedCustomer = null)
    {
        $customer = $this->resolveCustomer($customer, $nestedCustomer);
        abort_if($customer->business_id !== auth()->user()->business_id, 403);

        return view('admin.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer|Branch|string|int $customer, Customer|string|int|null $nestedCustomer = null)
    {
        $customer = $this->resolveCustomer($customer, $nestedCustomer);
        abort_if($customer->business_id !== auth()->user()->business_id, 403);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'sales_person_name' => ['nullable', 'string', 'max:150'],
            'marketing_person_name' => ['nullable', 'string', 'max:150'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'pan' => ['nullable', 'string', 'max:30'],
            'state' => ['nullable', 'string', 'max:100'],
            'tax_type' => ['nullable', 'string', 'max:50'],
            'allotted_price_type' => ['nullable', Rule::in(array_merge([''], array_keys(ProductPriceService::TYPES)))],
            'billing_address' => ['nullable', 'string'],
            'shipping_address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ]);

        try {
            $customer->update([
                'name' => $request->name,
                'company_name' => $request->company_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'alternate_phone' => $request->alternate_phone,
                'sales_person_name' => $request->sales_person_name,
                'marketing_person_name' => $request->marketing_person_name,
                'gstin' => $request->gstin,
                'pan' => $request->pan,
                'state' => $request->state,
                'tax_type' => $request->tax_type,
                'allotted_price_type' => $request->allotted_price_type ?: null,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'notes' => $request->notes,
                'status' => $request->boolean('status', true),
            ]);

            return redirect()->route($this->rolePrefix() . '.customers.show', $this->customerRouteParams($request, $customer->id))
                ->with('success', 'Customer updated successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Customer update failed: ' . $e->getMessage());
        }
    }

    public function toggleStatus(Customer|Branch|string|int $customer, Customer|string|int|null $nestedCustomer = null)
    {
        $customer = $this->resolveCustomer($customer, $nestedCustomer);
        abort_if($customer->business_id !== auth()->user()->business_id, 403);

        $customer->update(['status' => !$customer->status]);

        return back()->with('success', 'Customer status updated successfully.');
    }

    public function search(Request $request)
    {
        $customers = Customer::query()
            ->where('business_id', auth()->user()->business_id)
            ->when($request->filled('q'), function ($q) use ($request) {
                $search = $request->q;
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('gstin', 'like', "%{$search}%")
                        ->orWhere('customer_code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get([
                'id',
                'customer_code',
                'name',
                'company_name',
                'email',
                'phone',
                'alternate_phone',
                'gstin',
                'pan',
                'state',
                'tax_type',
                'billing_address',
                'shipping_address',
                'sales_person_name',
                'marketing_person_name',
            ]);

        return response()->json($customers);
    }

    protected function generateCustomerCode(): string
    {
        $lastId = (Customer::max('id') ?? 0) + 1;
        return 'CUS-' . str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }

    protected function syncInvoiceCustomers(int $businessId): void
    {
        $invoices = Invoice::query()
            ->where('business_id', $businessId)
            ->where(function ($query) {
                $query->whereNull('customer_id')
                    ->orWhereDoesntHave('customer');
            })
            ->where(function ($query) {
                $query->whereNotNull('customer_phone')
                    ->orWhereNotNull('customer_name')
                    ->orWhereNotNull('customer_gstin')
                    ->orWhereNotNull('customer_email');
            })
            ->orderBy('id')
            ->get();

        if ($invoices->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($businessId, $invoices) {
            foreach ($invoices as $invoice) {
                $phone = $this->normalizeCustomerPhone($invoice->customer_phone);
                $name = trim((string) $invoice->customer_name);
                $email = trim((string) $invoice->customer_email);
                $gstin = strtoupper(trim((string) $invoice->customer_gstin));

                if ($phone === '' && $name === '' && $email === '' && $gstin === '') {
                    continue;
                }

                $customer = Customer::query()
                    ->where('business_id', $businessId)
                    ->when($phone !== '', function ($query) use ($phone) {
                        $query->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), ' ', ''), '-', ''), '+', ''), '(', '') like ?", ['%' . $phone]);
                    })
                    ->first();

                if (!$customer && $gstin !== '') {
                    $customer = Customer::query()
                        ->where('business_id', $businessId)
                        ->where('gstin', $gstin)
                        ->first();
                }

                if (!$customer && $email !== '') {
                    $customer = Customer::query()
                        ->where('business_id', $businessId)
                        ->where('email', $email)
                        ->first();
                }

                if (!$customer && $name !== '' && $phone === '') {
                    $customer = Customer::query()
                        ->where('business_id', $businessId)
                        ->where('name', $name)
                        ->first();
                }

                if (!$customer) {
                    $customer = Customer::create([
                        'business_id' => $businessId,
                        'branch_id' => $invoice->branch_id,
                        'customer_code' => $this->generateCustomerCode(),
                        'name' => $name !== '' ? $name : 'Customer ' . (string) Str::of($phone ?: $invoice->id)->limit(12, ''),
                        'email' => $email ?: null,
                        'phone' => $phone ?: $invoice->customer_phone,
                        'gstin' => $gstin ?: null,
                        'pan' => $invoice->customer_pan,
                        'state' => $invoice->customer_state,
                        'billing_address' => $invoice->billing_address,
                        'shipping_address' => $invoice->shipping_address,
                        'status' => true,
                        'created_by' => auth()->id(),
                    ]);
                }

                $matchQuery = Invoice::query()
                    ->where('business_id', $businessId)
                    ->whereNull('customer_id');

                if ($phone !== '') {
                    $matchQuery->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(customer_phone, ''), ' ', ''), '-', ''), '+', ''), '(', '') like ?", ['%' . $phone]);
                } elseif ($gstin !== '') {
                    $matchQuery->where('customer_gstin', $gstin);
                } elseif ($email !== '') {
                    $matchQuery->where('customer_email', $email);
                } else {
                    $matchQuery->where('customer_name', $name);
                }

                $matchQuery->update(['customer_id' => $customer->id]);
            }
        });
    }

    protected function syncProformaCustomers(int $businessId): void
    {
        $proformaInvoices = ProformaInvoice::query()
            ->where('business_id', $businessId)
            ->where(function ($query) {
                $query->whereNull('customer_id')
                    ->orWhereDoesntHave('customer');
            })
            ->where(function ($query) {
                $query->whereNotNull('customer_phone')
                    ->orWhereNotNull('customer_name')
                    ->orWhereNotNull('customer_gstin')
                    ->orWhereNotNull('customer_email');
            })
            ->orderBy('id')
            ->get();

        if ($proformaInvoices->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($businessId, $proformaInvoices) {
            foreach ($proformaInvoices as $proformaInvoice) {
                $phone = $this->normalizeCustomerPhone($proformaInvoice->customer_phone);
                $name = trim((string) $proformaInvoice->customer_name);
                $email = trim((string) $proformaInvoice->customer_email);
                $gstin = strtoupper(trim((string) $proformaInvoice->customer_gstin));

                if ($phone === '' && $name === '' && $email === '' && $gstin === '') {
                    continue;
                }

                $customer = Customer::query()
                    ->where('business_id', $businessId)
                    ->when($phone !== '', function ($query) use ($phone) {
                        $query->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phone, ''), ' ', ''), '-', ''), '+', ''), '(', '') like ?", ['%' . $phone]);
                    })
                    ->first();

                if (!$customer && $gstin !== '') {
                    $customer = Customer::query()
                        ->where('business_id', $businessId)
                        ->where('gstin', $gstin)
                        ->first();
                }

                if (!$customer && $email !== '') {
                    $customer = Customer::query()
                        ->where('business_id', $businessId)
                        ->where('email', $email)
                        ->first();
                }

                if (!$customer && $name !== '' && $phone === '') {
                    $customer = Customer::query()
                        ->where('business_id', $businessId)
                        ->where('name', $name)
                        ->first();
                }

                if (!$customer) {
                    $customerPayload = [
                        'business_id' => $businessId,
                        'customer_code' => $this->generateCustomerCode(),
                        'name' => $name !== '' ? $name : 'Customer ' . (string) Str::of($phone ?: $proformaInvoice->id)->limit(12, ''),
                        'email' => $email ?: null,
                        'phone' => $phone ?: $proformaInvoice->customer_phone,
                        'gstin' => $gstin ?: null,
                        'pan' => $proformaInvoice->customer_pan,
                        'state' => $proformaInvoice->customer_state,
                        'billing_address' => $proformaInvoice->billing_address,
                        'shipping_address' => $proformaInvoice->shipping_address,
                        'status' => true,
                        'created_by' => auth()->id(),
                    ];

                    if (Schema::hasColumn('customers', 'branch_id')) {
                        $customerPayload['branch_id'] = $proformaInvoice->branch_id;
                    }

                    $customer = Customer::create($customerPayload);
                }

                $matchQuery = ProformaInvoice::query()
                    ->where('business_id', $businessId)
                    ->whereNull('customer_id');

                if ($phone !== '') {
                    $matchQuery->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(customer_phone, ''), ' ', ''), '-', ''), '+', ''), '(', '') like ?", ['%' . $phone]);
                } elseif ($gstin !== '') {
                    $matchQuery->where('customer_gstin', $gstin);
                } elseif ($email !== '') {
                    $matchQuery->where('customer_email', $email);
                } else {
                    $matchQuery->where('customer_name', $name);
                }

                $matchQuery->update(['customer_id' => $customer->id]);
            }
        });
    }

    protected function normalizeCustomerPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?: '';

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }
}
