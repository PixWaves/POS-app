<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockTransferRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Directors')) return 'directors';
        if ($user->hasRole('Accounts')) return 'accounts';
        if ($user->hasRole('Store Manager')) return 'store-manager';
        if ($user->hasRole('Billing')) return 'billing';
        if ($user->hasRole('Sales')) return 'sales';

        return 'admin';
    }

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function resolveTransfer(
        StockTransfer|Branch|string|int $transfer,
        StockTransfer|string|int|null $nestedTransfer = null
    ): StockTransfer {
        if ($transfer instanceof StockTransfer) {
            return $transfer;
        }

        if ($nestedTransfer instanceof StockTransfer) {
            return $nestedTransfer;
        }

        $id = $nestedTransfer ?: $transfer;

        return StockTransfer::query()->findOrFail((int) $id);
    }

    protected function activeBranchId(): ?int
    {
        if (request()->route('branch')) {
            $branch = request()->route('branch');
            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        return auth()->user()?->preferredBranchId(session()->has('active_branch_id') ? (int) session('active_branch_id') : null);
    }

    protected function isRestrictedBranchRole(): bool
    {
        return !in_array($this->rolePrefix(), ['admin', 'directors', 'accounts'], true);
    }

    protected function accessibleBranches()
    {
        $query = Branch::where('business_id', $this->businessId())
            ->where('status', true)
            ->orderBy('name');

        if ($this->isRestrictedBranchRole()) {
            $query->where('id', $this->activeBranchId());
        }

        return $query->get();
    }

    protected function generateTransferNo(): string
    {
        $count = StockTransfer::where('business_id', $this->businessId())->count() + 1;
        return 'ST-' . now()->format('Ymd') . '-' . str_pad((string) $count, 5, '0', STR_PAD_LEFT);
    }

    protected function availableProducts(?int $branchId)
    {
        return Product::query()
            ->where('business_id', $this->businessId())
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->where('status', 1)
            ->orderBy('name')
            ->get(['id', 'name', 'item_code', 'model_no', 'purchase_price', 'current_stock'])
            ->map(function ($product) {
                return [
                    'id' => (int) $product->id,
                    'name' => (string) $product->name,
                    'item_code' => (string) ($product->item_code ?? ''),
                    'model_no' => (string) ($product->model_no ?? ''),
                    'purchase_price' => (float) ($product->purchase_price ?? 0),
                    'current_stock' => (int) ($product->current_stock ?? 0),
                ];
            })
            ->values();
    }

    public function index(Request $request): View
    {
        $query = StockTransfer::with(['fromBranch', 'toBranch', 'creator'])
            ->withCount('items')
            ->where('business_id', $this->businessId());

        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : $this->activeBranchId();

        if ($this->isRestrictedBranchRole()) {
            $query->where(function ($q) {
                $q->where('from_branch_id', $this->activeBranchId())
                  ->orWhere('to_branch_id', $this->activeBranchId());
            });
        } elseif ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->where('from_branch_id', $branchId)
                  ->orWhere('to_branch_id', $branchId);
            });
        }

        if ($request->filled('search')) {
            $query->where('transfer_no', 'like', '%' . trim($request->search) . '%');
        }

        $transfers = $query->latest('transfer_at')->paginate(20)->withQueryString();
        $branches = Branch::where('business_id', $this->businessId())->where('status', 1)->orderBy('name')->get();

        return view('admin.inventory.transfers.index', compact('transfers', 'branches'));
    }

    public function create(): View
    {
        $businessId = $this->businessId();
        $activeBranchId = $this->activeBranchId();

        $branches = $this->isRestrictedBranchRole()
            ? Branch::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get()
            : Branch::where('business_id', $businessId)->where('status', 1)->orderBy('name')->get();

        $defaultFromBranchId = old('from_branch_id', $activeBranchId ?: optional($branches->first())->id);
        $defaultToBranchId = old(
            'to_branch_id',
            optional($branches->firstWhere('id', '!=', (int) $defaultFromBranchId))->id ?: optional($branches->first())->id,
        );
        $products = $this->availableProducts($defaultFromBranchId);

        return view('admin.inventory.transfers.create', [
            'branches' => $branches,
            'products' => $products,
            'transferNo' => $this->generateTransferNo(),
            'defaultFromBranchId' => $defaultFromBranchId,
            'defaultToBranchId' => $defaultToBranchId,
            'branchProductsUrl' => route(
                $this->rolePrefix() . '.inventory.transfers.source-products',
                $this->rolePrefix() === 'admin' ? [] : ['branch' => $defaultFromBranchId]
            ),
        ]);
    }

    public function branchProductsJson(Request $request): JsonResponse
    {
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : $this->activeBranchId();

        return response()->json([
            'products' => $this->availableProducts($branchId),
        ]);
    }

    public function store(StoreStockTransferRequest $request): RedirectResponse
    {
        $businessId = $this->businessId();
        $fromBranchId = $this->isRestrictedBranchRole() ? $this->activeBranchId() : (int) $request->from_branch_id;
        $toBranchId = (int) $request->to_branch_id;
        $transferAt = $request->filled('transfer_at') ? now()->parse($request->transfer_at) : now();

        DB::transaction(function () use ($request, $businessId, $fromBranchId, $toBranchId, $transferAt) {
            $transfer = StockTransfer::create([
                'business_id' => $businessId,
                'transfer_no' => $this->generateTransferNo(),
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $toBranchId,
                'transfer_at' => $transferAt,
                'status' => 'completed',
                'remarks' => $request->remarks,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            foreach ($request->items as $item) {
                $sourceProduct = Product::where('business_id', $businessId)
                    ->where('branch_id', $fromBranchId)
                    ->where('id', (int) $item['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $qty = (int) $item['qty'];
                $unitCost = (float) ($item['unit_cost'] ?? $sourceProduct->purchase_price ?? 0);

                if ((float) $sourceProduct->current_stock < $qty) {
                    abort(422, 'Insufficient stock for product ' . $sourceProduct->name);
                }

                $destinationProduct = Product::where('business_id', $businessId)
                    ->where('branch_id', $toBranchId)
                    ->where('model_no', $sourceProduct->model_no)
                    ->lockForUpdate()
                    ->first();

                if (!$destinationProduct) {
                    $destinationProduct = $sourceProduct->replicate([
                        'opening_stock',
                        'current_stock',
                        'created_at',
                        'updated_at',
                    ]);
                    $destinationProduct->branch_id = $toBranchId;
                    $destinationProduct->opening_stock = 0;
                    $destinationProduct->current_stock = 0;
                    $destinationProduct->created_by = auth()->id();
                    $destinationProduct->save();
                }

                $sourceProduct->current_stock = (int) $sourceProduct->current_stock - $qty;
                $sourceProduct->save();

                $destinationProduct->current_stock = (int) $destinationProduct->current_stock + $qty;
                $destinationProduct->save();

                $transfer->items()->create([
                    'business_id' => $businessId,
                    'product_id' => $sourceProduct->id,
                    'qty' => $qty,
                    'unit_cost' => $unitCost,
                    'amount' => round($qty * $unitCost, 2),
                    'remarks' => $item['remarks'] ?? null,
                ]);

                StockMovement::create([
                    'business_id' => $businessId,
                    'product_id' => $sourceProduct->id,
                    'branch_id' => $fromBranchId,
                    'from_branch_id' => $fromBranchId,
                    'to_branch_id' => $toBranchId,
                    'movement_date' => $transferAt->toDateString(),
                    'movement_at' => $transferAt,
                    'movement_type' => 'transfer_out',
                    'qty' => $qty,
                    'balance_qty' => $sourceProduct->current_stock,
                    'unit_cost' => $unitCost,
                    'amount' => round($qty * $unitCost, 2),
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'notes' => $request->remarks,
                    'created_by' => auth()->id(),
                    'performed_by' => auth()->id(),
                ]);

                StockMovement::create([
                    'business_id' => $businessId,
                    'product_id' => $destinationProduct->id,
                    'branch_id' => $toBranchId,
                    'from_branch_id' => $fromBranchId,
                    'to_branch_id' => $toBranchId,
                    'movement_date' => $transferAt->toDateString(),
                    'movement_at' => $transferAt,
                    'movement_type' => 'transfer_in',
                    'qty' => $qty,
                    'balance_qty' => $destinationProduct->current_stock,
                    'unit_cost' => $unitCost,
                    'amount' => round($qty * $unitCost, 2),
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'notes' => $request->remarks,
                    'created_by' => auth()->id(),
                    'performed_by' => auth()->id(),
                ]);
            }
        });

        return redirect()
            ->route($this->rolePrefix() . '.inventory.transfers.index', $this->rolePrefix() === 'admin' ? [] : ['branch' => $fromBranchId])
            ->with('success', 'Stock transferred successfully.');
    }

    public function show(StockTransfer|Branch|string|int $transfer, StockTransfer|string|int|null $nestedTransfer = null): View
    {
        $transfer = $this->resolveTransfer($transfer, $nestedTransfer);
        abort_if((int) $transfer->business_id !== $this->businessId(), 403);

        if ($this->isRestrictedBranchRole()) {
            if ((int) $transfer->from_branch_id !== (int) $this->activeBranchId() &&
                (int) $transfer->to_branch_id !== (int) $this->activeBranchId()) {
                abort(403);
            }
        }

        $transfer->load(['fromBranch', 'toBranch', 'items.product', 'creator']);

        return view('admin.inventory.transfers.show', compact('transfer'));
    }
}
