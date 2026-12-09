<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'eway_gstin' => strtoupper(trim((string) $this->eway_gstin)) ?: null,
            'eway_state_code' => trim((string) $this->eway_state_code) ?: null,
            'eway_pincode' => trim((string) $this->eway_pincode) ?: null,
        ]);
    }

    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->hasRole('Admin');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'business_type' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'string', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:50'],
            'upi_id' => ['nullable', 'string', 'max:100'],
            'pan_no' => ['nullable', 'string', 'max:50'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'fiscal_year' => ['nullable', 'string', 'max:50'],
            'base_currency' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'language' => ['nullable', 'string', 'max:100'],
            'date_format' => ['nullable', 'string', 'max:50'],
            'date_separator' => ['nullable', 'string', 'max:10'],

            'invoice_prefix' => ['nullable', 'string', 'max:30'],
            'invoice_start_number' => ['nullable', 'integer', 'min:1'],
            'invoice_due_days' => ['nullable', 'integer', 'min:0'],
            'invoice_print_type' => ['required', 'in:a4,thermal_58,thermal_80'],
            'invoice_footer' => ['nullable', 'string'],
            'invoice_terms' => ['nullable', 'string'],

            'show_logo_on_invoice' => ['nullable', 'boolean'],
            'show_bank_details_on_invoice' => ['nullable', 'boolean'],
            'show_upi_on_invoice' => ['nullable', 'boolean'],

            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'bank_branch' => ['nullable', 'string', 'max:255'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_ifsc' => ['nullable', 'string', 'max:50'],
            'bank_swift_code' => ['nullable', 'string', 'max:50'],
            'whatsapp_enabled' => ['nullable', 'boolean'],
            'whatsapp_api_key' => ['nullable', 'string'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:80'],
            'whatsapp_message_id' => ['nullable', 'string', 'max:80'],
            'whatsapp_template_name' => ['nullable', 'string', 'max:120'],
            'whatsapp_template_language' => ['nullable', 'string', 'max:20'],
            'whatsapp_invoice_template' => ['nullable', 'string'],
            'eway_enabled' => ['nullable', 'boolean'],
            'eway_base_url' => ['nullable', 'required_if:eway_enabled,1', 'url', 'max:500'],
            'eway_generate_path' => ['nullable', 'required_if:eway_enabled,1', 'string', 'max:255'],
            'eway_api_key' => ['nullable', 'string', 'max:5000'],
            'eway_client_id' => ['nullable', 'string', 'max:5000'],
            'eway_client_secret' => ['nullable', 'string', 'max:5000'],
            'eway_auth_token' => ['nullable', 'string', 'max:10000'],
            'eway_gstin' => ['nullable', 'regex:/^\d{2}[0-9A-Z]{13}$/'],
            'eway_state_code' => ['nullable', 'digits:2'],
            'eway_pincode' => ['nullable', 'digits:6'],
            'eway_timeout' => ['nullable', 'integer', 'between:5,120'],

            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'warranty_letter' => ['nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240'],
        ];
    }
}
