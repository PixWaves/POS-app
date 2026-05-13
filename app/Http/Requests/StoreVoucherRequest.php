<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $businessId = (int) (auth()->user()->business_id ?? 0);

        return [
            'voucher_date' => ['required', 'date'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'ledger_id' => ['required', 'integer', Rule::exists('account_ledgers', 'id')->where('business_id', $businessId)],
            'payment_account_id' => ['required', 'integer', Rule::exists('account_ledgers', 'id')->where('business_id', $businessId)],
            'taxable_amount' => ['nullable', 'numeric', 'min:0'],
            'gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gst_amount' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'party_name' => ['nullable', 'string', 'max:255'],
            'receiver_gstin' => ['nullable', 'string', 'size:15'],
            'narration' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'payment_mode' => ['required', Rule::in(['cash', 'bank', 'upi'])],
            'reference_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn () => in_array($this->payment_mode, ['bank', 'upi'])),
            ],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
        ];
    }

    public function messages(): array
    {
        return [
            'ledger_id.required' => 'Ledger / Account Head is required.',
            'payment_account_id.required' => 'Cash / Bank / UPI account is required.',
            'reference_number.required' => 'Reference number is required for Bank and UPI payment mode.',
            'receiver_gstin.required' => 'Receiver GSTIN is required for GST expense entries.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('receiver_gstin')) {
            $this->merge([
                'receiver_gstin' => Str::upper(trim((string) $this->receiver_gstin)),
            ]);
        }
    }

    public function withValidator($validator): void
    {
        $validator->sometimes('receiver_gstin', ['required'], function () {
            return $this->input('type') === 'expense' && $this->hasGstEntry();
        });

        $validator->after(function ($validator) {
            if ($this->input('type') !== 'expense' || !$this->hasGstEntry()) {
                return;
            }

            $gstPercent = (float) $this->input('gst_percent', 0);
            $gstAmount = (float) $this->input('gst_amount', 0);
            $amount = (float) $this->input('amount', 0);

            if ($gstPercent < 0 || $gstPercent > 100) {
                $validator->errors()->add('gst_percent', 'GST % must be between 0 and 100.');
            }

            if ($gstAmount < 0) {
                $validator->errors()->add('gst_amount', 'GST amount cannot be negative.');
            }

            if ($amount > 0 && $gstAmount > $amount) {
                $validator->errors()->add('gst_amount', 'GST amount cannot be greater than total amount.');
            }
        });
    }

    protected function hasGstEntry(): bool
    {
        return (float) $this->input('gst_percent', 0) > 0
            || (float) $this->input('gst_amount', 0) > 0;
    }
}
