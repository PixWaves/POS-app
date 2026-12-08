<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AmcContract;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AmcContractController extends Controller
{
    public function index(Request $request)
    {
        $businessId = (int) auth()->user()->business_id;
        $contracts = AmcContract::with(['customer', 'product', 'branch'])
            ->where('business_id', $businessId)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim((string) $request->search);
                $q->where(fn ($sub) => $sub->where('contract_no', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%")));
            })
            ->orderBy('end_date')->paginate(20)->withQueryString();

        $base = AmcContract::where('business_id', $businessId);
        $dueSoon = (clone $base)->where('status', 'active')->whereBetween('end_date', [today(), today()->addDays(30)])->count();
        $amcTotals = (object) [
            'total_subscriptions' => (clone $base)->count(),
            'active_subscriptions' => (clone $base)->where('status', 'active')->count(),
            'total_amount' => (float) (clone $base)->sum('amount'),
            'active_amount' => (float) (clone $base)->where('status', 'active')->sum('amount'),
        ];

        return view('admin.amc-contracts.index', compact('contracts', 'dueSoon', 'amcTotals'));
    }

    public function report(Request $request)
    {
        $businessId = (int) auth()->user()->business_id;
        $fromDate = $request->filled('from_date') ? $request->from_date : now()->startOfYear()->toDateString();
        $toDate = $request->filled('to_date') ? $request->to_date : now()->toDateString();

        $query = AmcContract::with(['customer', 'product', 'branch'])
            ->where('business_id', $businessId)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', (int) $request->branch_id))
            ->whereBetween('start_date', [$fromDate, $toDate]);

        $contracts = (clone $query)->orderByDesc('start_date')->paginate(30)->withQueryString();
        $totals = (object) [
            'total_subscriptions' => (clone $query)->count(),
            'active_subscriptions' => (clone $query)->where('status', 'active')->count(),
            'total_amount' => (float) (clone $query)->sum('amount'),
            'active_amount' => (float) (clone $query)->where('status', 'active')->sum('amount'),
        ];
        $branches = Branch::where('business_id', $businessId)->where('status', true)->orderBy('name')->get();

        return view('admin.amc-contracts.report', compact('contracts', 'totals', 'branches', 'fromDate', 'toDate'));
    }

    public function create()
    {
        return view('admin.amc-contracts.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['business_id'] = auth()->user()->business_id;
        $data['contract_no'] = $this->nextNumber();
        $data['created_by'] = auth()->id();
        $this->hydrateProductSnapshot($data);
        AmcContract::create($data);

        return redirect()->route('amc-contracts.index')->with('success', 'AMC subscription created.');
    }

    public function edit(AmcContract $amcContract)
    {
        $this->authorizeBusiness($amcContract);

        return view('admin.amc-contracts.edit', [...$this->formData(), 'amcContract' => $amcContract]);
    }

    public function update(Request $request, AmcContract $amcContract)
    {
        $this->authorizeBusiness($amcContract);
        $data = $this->validated($request);
        $this->hydrateProductSnapshot($data);
        $amcContract->update($data);

        return redirect()->route('amc-contracts.index')->with('success', 'AMC subscription updated.');
    }

    public function renew(Request $request, AmcContract $amcContract)
    {
        $this->authorizeBusiness($amcContract);
        $renewal = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($amcContract, $renewal) {
            $amcContract->update(['status' => 'renewed', 'renewed_on' => today()]);
            $copy = $amcContract->replicate(['contract_no', 'start_date', 'end_date', 'amount', 'status', 'renewed_on']);
            $copy->fill($renewal + [
                'contract_no' => $this->nextNumber(),
                'status' => 'active',
                'renewed_from_id' => $amcContract->id,
                'created_by' => auth()->id(),
            ])->save();
        });

        return back()->with('success', 'AMC renewed as a new subscription period.');
    }

    public function destroy(AmcContract $amcContract)
    {
        $this->authorizeBusiness($amcContract);
        $amcContract->delete();

        return back()->with('success', 'AMC subscription removed.');
    }

    private function formData(): array
    {
        $businessId = auth()->user()->business_id;

        return [
            'customers' => Customer::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'products' => Product::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
            'branches' => Branch::where('business_id', $businessId)->where('status', true)->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $businessId = auth()->user()->business_id;

        return $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('business_id', $businessId)],
            'product_id' => ['nullable', Rule::exists('products', 'id')->where('business_id', $businessId)],
            'product_name' => ['required_without:product_id', 'nullable', 'string', 'max:255'],
            'model_number' => ['nullable', 'string', 'max:150'],
            'serial_number' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'reminder_days' => ['required', 'integer', 'min:1', 'max:365'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'expired', 'cancelled', 'renewed'])],
            'coverage_details' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function hydrateProductSnapshot(array &$data): void
    {
        $businessId = auth()->user()->business_id;

        if (! empty($data['product_id'])) {
            $product = Product::where('business_id', $businessId)->findOrFail($data['product_id']);
            $data['product_name'] = $product->name;
            $data['model_number'] = $product->model_no;

            return;
        }

        $model = trim((string) ($data['model_number'] ?? ''));
        if ($model === '') {
            return;
        }

        $product = Product::query()
            ->where('business_id', $businessId)
            ->where('status', true)
            ->whereRaw('UPPER(TRIM(model_no)) = ?', [strtoupper($model)])
            ->orderBy('name')
            ->first();

        if (! $product) {
            return;
        }

        $data['product_id'] = $product->id;
        $data['product_name'] = $product->name;
        $data['model_number'] = $product->model_no;
    }

    private function nextNumber(): string
    {
        $lastId = (int) (AmcContract::where('business_id', auth()->user()->business_id)->max('id') ?? 0);

        return 'NGP-AMC-'.str_pad((string) ($lastId + 1), 5, '0', STR_PAD_LEFT);
    }

    private function authorizeBusiness(AmcContract $contract): void
    {
        abort_if((int) $contract->business_id !== (int) auth()->user()->business_id, 403);
    }
}
