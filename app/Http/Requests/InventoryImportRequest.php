<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'invoice_group' => ['nullable', Rule::in(['domestic', 'professional'])],
        ];
    }
}
