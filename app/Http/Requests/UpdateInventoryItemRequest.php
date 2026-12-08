<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $businessId = auth()->user()->business_id;
        $item = $this->route('item');
        $itemId = is_object($item) ? $item->id : $item;
        $currentModel = is_object($item)
            ? Str::upper(trim((string) $item->model_no))
            : null;
        $currentBranchId = is_object($item) ? (int) ($item->branch_id ?? 0) : 0;
        $submittedModel = Str::upper(trim((string) $this->input('model_no')));
        $submittedBranchId = (int) (
            $this->input('branch_id')
            ?? data_get($this->input('branch_stocks'), '0.branch_id')
            ?? $currentBranchId
        );
        $modelNumberRules = ['required', 'string', 'max:150'];

        if (
            $currentModel === null
            || $currentModel !== $submittedModel
            || $currentBranchId !== $submittedBranchId
        ) {
            $modelNumberRules[] = Rule::unique('products', 'model_no')
                ->ignore($itemId)
                ->where(function ($query) use ($businessId, $submittedBranchId) {
                    $query->where('business_id', $businessId);

                    if ($submittedBranchId > 0) {
                        $query->where('branch_id', $submittedBranchId);
                    }
                });
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['goods', 'service'])],
            'item_type' => ['required', Rule::in(['single', 'variants'])],
            'category_id' => ['nullable', 'integer'],
            'brand_id' => ['nullable', 'integer'],
            'manufacturer_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
            'item_code' => ['nullable', 'string', 'max:100'],
            'model_no' => $modelNumberRules,
            'serial_no' => ['nullable', 'string', 'max:150'],
            'part_no' => ['nullable', 'string', 'max:150'],
            'identifier_type' => ['nullable', 'string', 'max:100'],
            'identifier_value' => ['nullable', 'string', 'max:150'],
            'hsn_sac_code' => ['nullable', 'string', 'max:100'],
            'tax_preference' => ['nullable', 'string', 'max:50'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cgst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'sgst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'igst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'sales_price' => ['nullable', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'listing_price' => ['nullable', 'numeric', 'min:0'],
            'dealer_price' => ['nullable', 'numeric', 'min:0'],
            'reseller_price' => ['nullable', 'numeric', 'min:0'],
            'price_15' => ['nullable', 'numeric', 'min:0'],
            'price_20' => ['nullable', 'numeric', 'min:0'],
            'price_25' => ['nullable', 'numeric', 'min:0'],
            'price_30' => ['nullable', 'numeric', 'min:0'],
            'price_40' => ['nullable', 'numeric', 'min:0'],
            'price_50' => ['nullable', 'numeric', 'min:0'],
            'price_55' => ['nullable', 'numeric', 'min:0'],
            'sales_account_id' => ['nullable', 'integer'],
            'sales_description' => ['nullable', 'string'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'purchase_account_id' => ['nullable', 'integer'],
            'purchase_description' => ['nullable', 'string'],
            'preferred_vendor' => ['nullable', 'string', 'max:255'],
            'intra_tax_rate_id' => ['nullable', 'integer'],
            'inter_tax_rate_id' => ['nullable', 'integer'],
            'track_inventory' => ['nullable', 'boolean'],
            'inventory_account_id' => ['nullable', 'integer'],
            'inventory_valuation_method' => ['nullable', 'string', 'max:50'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
            'returnable_item' => ['nullable', 'boolean'],
            'is_serialized' => ['nullable', 'boolean'],
            'length' => ['nullable', 'numeric', 'min:0'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'dimension_unit' => ['nullable', 'string', 'max:20'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'weight_unit' => ['nullable', 'string', 'max:20'],
            'color' => ['nullable', 'string', 'max:100'],
            'size' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
            'front_image' => ['nullable', 'image', 'max:5120'],
            'rear_image' => ['nullable', 'image', 'max:5120'],
            'other_images.*' => ['nullable', 'image', 'max:5120'],
            'branch_stocks' => ['nullable', 'array'],
            'branch_stocks.*.branch_id' => ['required_with:branch_stocks', 'integer'],
            'branch_stocks.*.opening_qty' => ['nullable', 'numeric', 'min:0'],
            'branch_stocks.*.opening_value' => ['nullable', 'numeric', 'min:0'],
            'branch_stocks.*.inward_qty' => ['nullable', 'numeric', 'min:0'],
            'branch_stocks.*.outward_qty' => ['nullable', 'numeric', 'min:0'],
            'branch_stocks.*.closing_qty' => ['nullable', 'numeric', 'min:0'],
            'branch_stocks.*.closing_value' => ['nullable', 'numeric', 'min:0'],
            'branch_stocks.*.display_qty' => ['nullable', 'numeric', 'min:0'],
            'branch_stocks.*.spares_qty' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'model_no.unique' => 'A product with this Model Number already exists in the selected branch.',
        ];
    }
}
