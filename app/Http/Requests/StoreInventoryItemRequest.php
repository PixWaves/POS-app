<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && (
            auth()->user()->hasRole('Admin') ||
            auth()->user()->hasRole('Store Manager')
        );
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:goods,service'],
            'category_id' => ['nullable', 'exists:product_categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'manufacturer_id' => ['nullable', 'exists:manufacturers,id'],
            'hsn_sac_code' => ['nullable', 'string', 'max:100'],
            'tax_preference' => ['required', 'string', 'max:100'],

            'front_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'rear_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'other_images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],

            'item_type' => ['required', 'in:single,variants'],
            'unit_id' => ['required', 'exists:units,id'],
            'sku' => ['nullable', 'string', 'max:100'],
            'identifier_type' => ['nullable', 'string', 'max:100'],
            'identifier_value' => ['nullable', 'string', 'max:100'],

            'sales_price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'sales_account_id' => ['required', 'exists:account_ledgers,id'],
            'sales_description' => ['nullable', 'string'],

            'purchase_price' => ['required', 'numeric', 'min:0'],
            'purchase_account_id' => ['required', 'exists:account_ledgers,id'],
            'purchase_description' => ['nullable', 'string'],
            'preferred_vendor' => ['nullable', 'string', 'max:255'],

            'intra_tax_rate_id' => ['nullable', 'exists:tax_rates,id'],
            'inter_tax_rate_id' => ['nullable', 'exists:tax_rates,id'],

            'track_inventory' => ['nullable', 'boolean'],
            'inventory_account_id' => ['nullable', 'exists:account_ledgers,id'],
            'inventory_valuation_method' => ['nullable', 'string', 'max:100'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],

            'returnable_item' => ['required', 'boolean'],

            'length' => ['nullable', 'numeric', 'min:0'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'dimension_unit' => ['nullable', 'string', 'max:20'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'weight_unit' => ['nullable', 'string', 'max:20'],

            'status' => ['nullable', 'boolean'],
        ];
    }
}
