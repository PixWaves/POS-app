<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && (
            auth()->user()->hasRole('Admin') ||
            auth()->user()->hasRole('Billing') ||
            auth()->user()->hasRole('Sales') ||
            auth()->user()->hasRole('Store Manager')
        );
    }

    public function rules(): array
    {
        return [
            'quotation_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'billing_address' => ['nullable', 'string'],
            'shipping_address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'max:50'],
            'invoice_format' => ['required', 'in:domestic,professional'],
            'payment_mode' => ['nullable', 'in:CASH,UPI,CARD,ONLINE,BANK_TRANSFER,CHEQUE,OTHER,CREDIT'],
            'credit_period_days' => ['nullable', 'required_if:payment_mode,CREDIT', 'integer', 'min:1', 'max:3650'],
            'attach_warranty_letter' => ['nullable', 'boolean'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.price_type' => ['required', 'string', 'max:50'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
