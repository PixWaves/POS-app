<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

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

        return 'admin';
    }

    public function index(Request $request)
    {
        $customers = Customer::query()
            ->where('business_id', auth()->user()->business_id)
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
            ->withCount('invoices')
            ->withSum('invoices as total_purchase', 'grand_total')
            ->withSum('invoices as total_paid', 'paid_amount')
            ->withSum('invoices as total_pending', 'pending_amount')
            ->latest('id')
            ->paginate(20);

        return view('admin.customers.index', compact('customers'));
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
            'phone' => ['nullable', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'pan' => ['nullable', 'string', 'max:30'],
            'state' => ['nullable', 'string', 'max:100'],
            'tax_type' => ['nullable', 'string', 'max:50'],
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
                'gstin' => $request->gstin,
                'pan' => $request->pan,
                'state' => $request->state,
                'tax_type' => $request->tax_type,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'notes' => $request->notes,
                'status' => $request->boolean('status', true),
                'created_by' => auth()->id(),
            ]);

            return redirect()->route($this->rolePrefix() . '.customers.show', $customer->id)
                ->with('success', 'Customer created successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Customer creation failed: ' . $e->getMessage());
        }
    }

    public function show(Customer $customer)
    {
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

    public function edit(Customer $customer)
    {
        abort_if($customer->business_id !== auth()->user()->business_id, 403);

        return view('admin.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        abort_if($customer->business_id !== auth()->user()->business_id, 403);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'pan' => ['nullable', 'string', 'max:30'],
            'state' => ['nullable', 'string', 'max:100'],
            'tax_type' => ['nullable', 'string', 'max:50'],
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
                'gstin' => $request->gstin,
                'pan' => $request->pan,
                'state' => $request->state,
                'tax_type' => $request->tax_type,
                'billing_address' => $request->billing_address,
                'shipping_address' => $request->shipping_address,
                'notes' => $request->notes,
                'status' => $request->boolean('status', true),
            ]);

            return redirect()->route($this->rolePrefix() . '.customers.show', $customer->id)
                ->with('success', 'Customer updated successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Customer update failed: ' . $e->getMessage());
        }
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
            ]);

        return response()->json($customers);
    }

    protected function generateCustomerCode(): string
    {
        $lastId = (Customer::max('id') ?? 0) + 1;
        return 'CUS-' . str_pad((string) $lastId, 5, '0', STR_PAD_LEFT);
    }
}
