<?php

namespace App\Http\Requests;

use App\Models\Account;
use App\Models\AccountLedger;
use App\Models\Voucher;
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
            'type' => ['required', Rule::in(Account::TYPES)],
            'voucher_category' => ['required', Rule::in(array_keys(Voucher::CATEGORY_DEFINITIONS))],
            'ledger_id' => ['required', 'integer', Rule::exists('account_ledgers', 'id')->where('business_id', $businessId)],
            'payment_account_id' => ['nullable', 'integer', Rule::exists('account_ledgers', 'id')->where('business_id', $businessId)],
            'counterparty_ledger_id' => ['nullable', 'integer', Rule::exists('account_ledgers', 'id')->where('business_id', $businessId)],
            'secondary_ledger_id' => ['nullable', 'integer', Rule::exists('account_ledgers', 'id')->where('business_id', $businessId)],
            'principal_amount' => ['nullable', 'numeric', 'min:0'],
            'interest_amount' => ['nullable', 'numeric', 'min:0'],
            'taxable_amount' => ['nullable', 'numeric', 'min:0'],
            'gst_calculation_mode' => ['nullable', Rule::in(['inclusive', 'exclusive'])],
            'gst_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gst_amount' => ['nullable', 'numeric', 'min:0'],
            'tds_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tds_amount' => ['nullable', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'party_name' => ['nullable', 'string', 'max:255'],
            'receiver_gstin' => ['nullable', 'string', 'size:15'],
            'narration' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'payment_mode' => ['nullable', Rule::in(['cash', 'online', 'bank', 'upi', 'card', 'credit'])],
            'online_method' => ['nullable', Rule::in(['bank', 'upi', 'card'])],
            'reference_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn () => in_array($this->payment_mode, ['bank', 'upi', 'card'])),
            ],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
        ];
    }

    public function messages(): array
    {
        return [
            'ledger_id.required' => 'Ledger / Account Head is required.',
            'payment_account_id.required' => 'Cash / Bank / UPI account is required.',
            'voucher_category.required' => 'Voucher category is required.',
            'reference_number.required' => 'Reference number is required for Bank and UPI payment mode.',
            'receiver_gstin.required' => 'Receiver GSTIN is required for GST expense entries.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->filled('receiver_gstin')) {
            $payload['receiver_gstin'] = Str::upper(trim((string) $this->receiver_gstin));
        }

        if (strtolower((string) $this->input('payment_mode')) === 'online') {
            $payload['payment_mode'] = strtolower((string) $this->input('online_method', 'bank')) ?: 'bank';
        }

        if ($payload) {
            $this->merge($payload);
        }
    }

    public function withValidator($validator): void
    {
        $validator->sometimes('receiver_gstin', ['required'], function () {
            return $this->input('type') === Account::TYPE_EXPENSE && $this->hasGstEntry();
        });

        $validator->after(function ($validator) {
            $category = (string) $this->input('voucher_category');
            $categoryDefinition = Voucher::CATEGORY_DEFINITIONS[$category] ?? null;
            $amount = (float) $this->input('amount', 0);
            $tdsAmount = (float) $this->input('tds_amount', 0);
            $taxableAmount = $this->resolvedTaxableAmount();
            $principalAmount = round((float) $this->input('principal_amount', 0), 2);
            $interestAmount = round((float) $this->input('interest_amount', 0), 2);
            $paymentMode = strtolower(trim((string) $this->input('payment_mode', '')));
            $paymentAccountId = (int) $this->input('payment_account_id', 0);
            $counterpartyLedgerId = (int) $this->input('counterparty_ledger_id', 0);
            $businessId = (int) (auth()->user()->business_id ?? 0);

            if ($categoryDefinition && ($categoryDefinition['type'] ?? null) !== $this->input('type')) {
                $validator->errors()->add('type', 'Voucher type must match the selected voucher category.');
            }

            $ledger = AccountLedger::query()
                ->where('business_id', $businessId)
                ->find((int) $this->input('ledger_id'));

            if (!$ledger || !$ledger->account_type) {
                $validator->errors()->add('ledger_id', 'Selected ledger must be mapped to a valid account type.');
            } elseif ($ledger->account_type !== $this->input('type')) {
                $validator->errors()->add('type', 'Voucher type must match the selected ledger account type.');
            }

            if ($taxableAmount > 0 && $tdsAmount > $taxableAmount) {
                $validator->errors()->add('tds_amount', 'TDS amount cannot be greater than taxable amount.');
            }

            if (in_array($category, ['income_voucher', 'expense_voucher', 'salary_paid', 'rent_advance', 'manufacturer_advance', 'shop_development', 'loan_received', 'owner_capital', 'share_capital', 'customer_advance_received'], true) && $paymentAccountId <= 0) {
                $validator->errors()->add('payment_account_id', 'A payment account is required for this voucher category.');
            }

            if (in_array($category, ['credit_sale', 'salary_payable'], true) && $counterpartyLedgerId <= 0) {
                $validator->errors()->add('counterparty_ledger_id', 'A counterparty account is required for this voucher category.');
            }

            if ($category === 'customer_advance_received' && !$this->filled('party_name')) {
                $validator->errors()->add('party_name', 'Party name is required to track customer advance balances.');
            }

            if ($category === 'inventory_purchase' && $paymentAccountId <= 0 && $counterpartyLedgerId <= 0) {
                $validator->errors()->add('counterparty_ledger_id', 'Choose either a payment account or a supplier / advance account for inventory purchase.');
            }

            if ($category === 'loan_repayment') {
                if ($paymentAccountId <= 0) {
                    $validator->errors()->add('payment_account_id', 'A payment account is required for loan repayment.');
                }

                if ($principalAmount > 0 || $interestAmount > 0) {
                    if (round($principalAmount + $interestAmount, 2) !== round($amount, 2)) {
                        $validator->errors()->add('interest_amount', 'Principal amount plus interest amount must equal the total amount.');
                    }
                }

                if ($interestAmount > 0 && !$this->filled('secondary_ledger_id')) {
                    $validator->errors()->add('secondary_ledger_id', 'Select an interest expense ledger for interest split.');
                }
            }

            if ($paymentAccountId > 0 && !in_array($paymentMode, ['cash', 'bank', 'upi', 'card'], true)) {
                $validator->errors()->add('payment_mode', 'Payment mode must be cash or online when a payment account is selected.');
            }

            if ($paymentAccountId <= 0 && $paymentMode === '') {
                $this->merge(['payment_mode' => 'credit']);
            }

            if ($this->input('type') === Account::TYPE_EXPENSE && $this->hasGstEntry()) {
                $gstPercent = (float) $this->input('gst_percent', 0);
                $gstAmount = (float) $this->input('gst_amount', 0);

                if ($gstPercent < 0 || $gstPercent > 100) {
                    $validator->errors()->add('gst_percent', 'GST % must be between 0 and 100.');
                }

                if ($gstAmount < 0) {
                    $validator->errors()->add('gst_amount', 'GST amount cannot be negative.');
                }

                if ($amount > 0 && $gstAmount > $amount) {
                    $validator->errors()->add('gst_amount', 'GST amount cannot be greater than total amount.');
                }
            }
        });
    }

    protected function hasGstEntry(): bool
    {
        return (float) $this->input('gst_percent', 0) > 0
            || (float) $this->input('gst_amount', 0) > 0;
    }

    protected function resolvedTaxableAmount(): float
    {
        $amount = max(0, (float) $this->input('amount', 0));
        $gstPercent = max(0, (float) $this->input('gst_percent', 0));
        $gstAmount = max(0, (float) $this->input('gst_amount', 0));
        $gstMode = $this->input('gst_calculation_mode') === 'exclusive' ? 'exclusive' : 'inclusive';

        if ($gstMode === 'exclusive') {
            return round($amount, 2);
        }

        if ($gstPercent > 0) {
            return round($amount / (1 + ($gstPercent / 100)), 2);
        }

        if ($gstAmount > 0) {
            return round(max(0, $amount - min($gstAmount, $amount)), 2);
        }

        return round($amount, 2);
    }
}
