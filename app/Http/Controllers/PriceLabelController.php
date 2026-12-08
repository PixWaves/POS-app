<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\PriceLabel;
use App\Models\Product;
use App\Services\PriceLabelAccessService;
use App\Services\PriceLabelRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PriceLabelController extends Controller
{
    public function __construct(
        private readonly PriceLabelAccessService $access,
        private readonly PriceLabelRenderer $renderer,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $branchIds = $this->access->branchIds($user);
        $branches = Branch::query()->whereIn('id', $branchIds)->orderBy('name')->get();

        $selectedBranchId = $request->integer('branch_id') ?: $user->preferredBranchId();
        if ($selectedBranchId && ! in_array($selectedBranchId, $branchIds, true)) {
            abort(403, 'You are not allowed to access this branch.');
        }

        $labels = $this->access
            ->scopeLabels(PriceLabel::query(), $user)
            ->with(['branch:id,name', 'product:id,name,model_no', 'creator:id,name'])
            ->when($selectedBranchId, fn ($query) => $query->where('branch_id', $selectedBranchId))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($nested) use ($search) {
                    $nested->where('model_no', 'like', "%{$search}%")
                        ->orWhereHas('product', fn ($product) => $product->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $selectedProduct = old('product_id')
            ? Product::query()
                ->whereKey(old('product_id'))
                ->where('business_id', $user->business_id)
                ->whereIn('branch_id', $branchIds)
                ->first(['id', 'branch_id', 'name', 'model_no', 'mrp'])
            : null;

        return view('price-labels.index', [
            'labels' => $labels,
            'branches' => $branches,
            'selectedBranchId' => $selectedBranchId,
            'business' => $user->business,
            'selectedProduct' => $selectedProduct,
        ]);
    }

    public function productLookup(Request $request)
    {
        $user = $request->user();
        $branchIds = $this->access->branchIds($user);

        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:100'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        $selectedBranchId = isset($validated['branch_id']) ? (int) $validated['branch_id'] : null;
        if ($selectedBranchId && ! in_array($selectedBranchId, $branchIds, true)) {
            abort(403, 'You are not allowed to access this branch.');
        }

        $search = trim($validated['query']);
        $products = Product::query()
            ->select(['id', 'branch_id', 'name', 'model_no', 'mrp', 'sales_price'])
            ->with('branch:id,name')
            ->where('business_id', $user->business_id)
            ->where('status', true)
            ->whereNotNull('model_no')
            ->where('model_no', '<>', '')
            ->whereNotNull('mrp')
            ->where('mrp', '>', 0)
            ->whereIn('branch_id', $selectedBranchId ? [$selectedBranchId] : $branchIds)
            ->where(function ($query) use ($search) {
                $query->where('model_no', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            })
            ->orderByRaw('CASE WHEN model_no = ? THEN 0 ELSE 1 END', [$search])
            ->orderBy('model_no')
            ->limit(15)
            ->get();

        return response()->json($products->map(fn (Product $product) => [
            'id' => $product->id,
            'branch_id' => $product->branch_id,
            'branch_name' => $product->branch?->name,
            'name' => $product->name,
            'model_no' => $product->model_no,
            'mrp' => $product->mrp === null ? null : (float) $product->mrp,
            'sales_price' => (float) $product->sales_price,
        ]));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $branchIds = $this->access->branchIds($user);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', Rule::in($branchIds)],
            'product_id' => ['required', 'integer'],
            'offer_type' => ['required', Rule::in(['amount', 'percent'])],
            'offer_value' => ['required', 'numeric', 'min:0'],
        ], [
            'product_id.required' => 'Select a model number from the inventory search results.',
            'branch_id.in' => 'You are not allowed to create labels for that branch.',
        ]);

        $product = Product::query()
            ->whereKey($validated['product_id'])
            ->where('business_id', $user->business_id)
            ->where('branch_id', $validated['branch_id'])
            ->where('status', true)
            ->first();

        if (! $product || blank($product->model_no)) {
            throw ValidationException::withMessages([
                'product_id' => 'The selected model is not available in this branch.',
            ]);
        }

        $mrp = round((float) $product->mrp, 2);
        if ($product->mrp === null || $mrp <= 0) {
            throw ValidationException::withMessages([
                'product_id' => 'This inventory item does not have a valid MRP.',
            ]);
        }

        $offerValue = round((float) $validated['offer_value'], 2);
        if ($validated['offer_type'] === 'percent' && $offerValue > 100) {
            throw ValidationException::withMessages([
                'offer_value' => 'Discount percentage cannot exceed 100.',
            ]);
        }

        if ($validated['offer_type'] === 'amount' && $offerValue > $mrp) {
            throw ValidationException::withMessages([
                'offer_value' => 'Offer price cannot exceed the MRP.',
            ]);
        }

        $offerPrice = $validated['offer_type'] === 'percent'
            ? round($mrp * (1 - ($offerValue / 100)), 2)
            : $offerValue;

        [$heading, $subheading] = $this->headings($user->business);

        $label = DB::transaction(fn () => PriceLabel::create([
            'business_id' => $user->business_id,
            'branch_id' => $product->branch_id,
            'product_id' => $product->id,
            'model_no' => $product->model_no,
            'mrp' => $mrp,
            'offer_type' => $validated['offer_type'],
            'offer_value' => $offerValue,
            'offer_price' => $offerPrice,
            'heading' => $heading,
            'subheading' => $subheading,
            'width_mm' => 48,
            'height_mm' => 30,
            'created_by' => $user->id,
        ]));

        return redirect()
            ->route('price-labels.index', ['branch_id' => $label->branch_id])
            ->with('success', 'Price label saved and ready for mobile printing.');
    }

    public function image(Request $request, PriceLabel $priceLabel)
    {
        $this->access->ensureLabel($request->user(), $priceLabel);

        return response($this->renderer->renderPng($priceLabel), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="price-label-'.$priceLabel->id.'-48x30mm.png"',
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }

    public function destroy(Request $request, PriceLabel $priceLabel)
    {
        $this->access->ensureLabel($request->user(), $priceLabel);
        $priceLabel->delete();

        return back()->with('success', 'Price label deleted.');
    }

    private function headings($business): array
    {
        $name = trim((string) ($business?->name ?: config('variables.templateName', 'PRICE LABEL')));
        $subheading = trim((string) ($business?->business_type ?: ''));

        if ($subheading === '' && preg_match('/^(.+?)\s+(KITCHEN\s+SOLUTIONS)$/i', $name, $matches)) {
            return [trim($matches[1]), trim($matches[2])];
        }

        return [$name, $subheading ?: null];
    }
}
