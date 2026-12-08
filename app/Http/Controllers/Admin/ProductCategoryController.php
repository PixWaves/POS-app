<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use App\Support\RoleBranchSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductCategoryController extends Controller
{
    use RoleBranchSupport;

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    protected function resolveCategory(
        ProductCategory|string|int $category,
        ProductCategory|string|int|null $nestedCategory = null
    ): ProductCategory {
        if ($category instanceof ProductCategory) {
            return $category;
        }

        if ($nestedCategory instanceof ProductCategory) {
            return $nestedCategory;
        }

        $id = $nestedCategory ?: $category;

        return ProductCategory::query()->findOrFail((int) $id);
    }

    public function index(Request $request): View
    {
        $categories = ProductCategory::query()
            ->where('business_id', $this->businessId())
            ->withCount('products')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.inventory.categories.index', [
            'categories' => $categories,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request),
            'canManageCategories' => $this->canManageCategories(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($this->canManageCategories(), 403);

        return view('admin.inventory.categories.create', [
            'category' => new ProductCategory(['status' => true]),
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->canManageCategories(), 403);

        $validated = $this->validateCategory($request);

        ProductCategory::create([
            'business_id' => $this->businessId(),
            'name' => Str::title((string) $validated['name']),
            'code' => Str::upper((string) $validated['code']),
            'status' => $request->boolean('status', true),
            ...$this->priceConfiguration($request),
        ]);

        return redirect()
            ->route($this->rolePrefix().'.inventory.categories.index', $this->routeParams($request))
            ->with('success', 'Category created successfully.');
    }

    public function edit(Request $request, ProductCategory|string|int $category, ProductCategory|string|int|null $nestedCategory = null): View
    {
        $category = $this->resolveCategory($category, $nestedCategory);
        $this->authorizeCategory($category);
        abort_unless($this->canManageCategories(), 403);

        return view('admin.inventory.categories.edit', [
            'category' => $category,
            'rolePrefix' => $this->rolePrefix(),
            'routeParams' => $this->routeParams($request),
        ]);
    }

    public function update(Request $request, ProductCategory|string|int $category, ProductCategory|string|int|null $nestedCategory = null): RedirectResponse
    {
        $category = $this->resolveCategory($category, $nestedCategory);
        $this->authorizeCategory($category);
        abort_unless($this->canManageCategories(), 403);

        $validated = $this->validateCategory($request, $category->id);

        $category->update([
            'name' => Str::title((string) $validated['name']),
            'code' => Str::upper((string) $validated['code']),
            'status' => $request->boolean('status', true),
            ...$this->priceConfiguration($request),
        ]);

        return redirect()
            ->route($this->rolePrefix().'.inventory.categories.index', $this->routeParams($request))
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(Request $request, ProductCategory|string|int $category, ProductCategory|string|int|null $nestedCategory = null): RedirectResponse
    {
        $category = $this->resolveCategory($category, $nestedCategory);
        $this->authorizeCategory($category);
        abort_unless($this->canManageCategories(), 403);

        DB::transaction(function () use ($category) {
            $category->products()->update(['category_id' => null]);
            $category->delete();
        });

        return redirect()
            ->route($this->rolePrefix().'.inventory.categories.index', $this->routeParams($request))
            ->with('success', 'Category deleted successfully.');
    }

    protected function validateCategory(Request $request, ?int $categoryId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('product_categories', 'code')
                    ->ignore($categoryId)
                    ->where('business_id', $this->businessId()),
            ],
            'status' => ['nullable', 'boolean'],
            'enable_purchase_price' => ['nullable', 'boolean'],
            'enable_mrp' => ['nullable', 'boolean'],
            'enable_listing_price' => ['nullable', 'boolean'],
            'enable_dealer_price' => ['nullable', 'boolean'],
            'enable_reseller_price' => ['nullable', 'boolean'],
            'enable_price_15' => ['nullable', 'boolean'],
            'enable_price_20' => ['nullable', 'boolean'],
            'enable_price_25' => ['nullable', 'boolean'],
            'enable_price_30' => ['nullable', 'boolean'],
            'enable_price_40' => ['nullable', 'boolean'],
            'enable_price_50' => ['nullable', 'boolean'],
            'enable_price_55' => ['nullable', 'boolean'],
        ]);
    }

    protected function priceConfiguration(Request $request): array
    {
        return collect(array_keys(ProductCategory::PRICE_FIELDS))
            ->filter(fn (string $field): bool => Schema::hasColumn(
                'product_categories',
                'enable_'.$field
            ))
            ->mapWithKeys(fn (string $field): array => [
                'enable_'.$field => $request->boolean('enable_'.$field),
            ])
            ->all();
    }

    protected function authorizeCategory(ProductCategory $category): void
    {
        abort_unless((int) $category->business_id === $this->businessId(), 403);
    }

    protected function canManageCategories(): bool
    {
        return in_array($this->rolePrefix(), ['admin', 'store-manager'], true);
    }

    protected function routeParams(Request $request): array
    {
        if ($this->rolePrefix() === 'admin') {
            return [];
        }

        return ['branch' => $this->activeBranchId($request)];
    }

    protected function ensureDefaultCategories(): void
    {
        foreach ([
            ['name' => 'Commercial Items', 'code' => 'COMM'],
            ['name' => 'Spare Parts', 'code' => 'SPARE'],
            ['name' => 'Domestic', 'code' => 'DOM'],
            ['name' => 'International', 'code' => 'INTL'],
        ] as $category) {
            ProductCategory::firstOrCreate(
                [
                    'business_id' => $this->businessId(),
                    'code' => $category['code'],
                ],
                [
                    'name' => $category['name'],
                    'status' => true,
                ]
            );
        }
    }
}
