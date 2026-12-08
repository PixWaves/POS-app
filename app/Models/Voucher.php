<?php

namespace App\Models;

use App\Support\AmountInWords;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    use HasFactory;

    public const CATEGORY_DEFINITIONS = [
        'income_voucher' => ['label' => 'Income Voucher', 'type' => 'income', 'requires_payment' => true],
        'credit_sale' => ['label' => 'Credit Sale Voucher', 'type' => 'income', 'requires_counterparty' => true, 'default_counterparty' => 'Trade Receivables'],
        'expense_voucher' => ['label' => 'Expense Voucher', 'type' => 'expense', 'requires_payment' => true],
        'salary_paid' => ['label' => 'Salary Paid Voucher', 'type' => 'expense', 'requires_payment' => true, 'default_ledger' => 'Salary Expense'],
        'salary_payable' => ['label' => 'Salary Payable Voucher', 'type' => 'expense', 'requires_counterparty' => true, 'default_ledger' => 'Salary Expense', 'default_counterparty' => 'Salary Payable'],
        'rent_advance' => ['label' => 'Rent Advance / Deposit Voucher', 'type' => 'asset', 'requires_payment' => true, 'default_ledger' => 'Rent Advance / Security Deposit'],
        'manufacturer_advance' => ['label' => 'Manufacturer Advance Voucher', 'type' => 'asset', 'requires_payment' => true, 'default_ledger' => 'Manufacturer Advance'],
        'inventory_purchase' => ['label' => 'Inventory Purchase Voucher', 'type' => 'asset', 'default_ledger' => 'Inventory / Stock', 'payment_or_counterparty' => true, 'default_counterparty' => 'Supplier Payable'],
        'shop_development' => ['label' => 'Shop Development Voucher', 'type' => 'asset', 'requires_payment' => true, 'default_ledger' => 'Shop Development Asset'],
        'loan_received' => ['label' => 'Loan Received Voucher', 'type' => 'liability', 'requires_payment' => true, 'default_ledger' => 'Company Loan'],
        'loan_repayment' => ['label' => 'Loan Principal + Interest Repayment', 'type' => 'liability', 'requires_payment' => true, 'default_ledger' => 'Company Loan', 'supports_interest_split' => true, 'default_secondary' => 'Interest Expense'],
        'owner_capital' => ['label' => 'Owner Capital Voucher', 'type' => 'equity', 'requires_payment' => true, 'default_ledger' => 'Owner Capital'],
        'share_capital' => ['label' => 'Share Capital Voucher', 'type' => 'equity', 'requires_payment' => true, 'default_ledger' => 'Share Capital'],
        'customer_advance_received' => ['label' => 'Advance Received / Deposit Voucher', 'type' => 'liability', 'requires_payment' => true, 'default_ledger' => 'Customer Advance / Deposit'],
    ];

    protected $fillable = [
        'business_id',
        'voucher_date',
        'voucher_no',
        'type',
        'voucher_category',
        'ledger_id',
        'payment_account_id',
        'counterparty_ledger_id',
        'secondary_ledger_id',
        'principal_amount',
        'interest_amount',
        'taxable_amount',
        'gst_percent',
        'gst_amount',
        'tds_percent',
        'tds_amount',
        'amount',
        'party_name',
        'receiver_gstin',
        'narration',
        'attachment_path',
        'payment_mode',
        'reference_number',
        'created_by',
        'branch_id',
        'source_type',
        'source_id',
        'is_system_generated',
    ];

    protected $casts = [
        'voucher_date' => 'date',
        'principal_amount' => 'decimal:2',
        'interest_amount' => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'gst_percent' => 'decimal:2',
        'gst_amount' => 'decimal:2',
        'tds_percent' => 'decimal:2',
        'tds_amount' => 'decimal:2',
        'amount' => 'decimal:2',
        'is_system_generated' => 'boolean',
    ];

    public function ledger(): BelongsTo
    {
        return $this->belongsTo(AccountLedger::class, 'ledger_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(AccountLedger::class, 'payment_account_id');
    }

    public function counterpartyLedger(): BelongsTo
    {
        return $this->belongsTo(AccountLedger::class, 'counterparty_ledger_id');
    }

    public function secondaryLedger(): BelongsTo
    {
        return $this->belongsTo(AccountLedger::class, 'secondary_ledger_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function getAmountInWordsAttribute(): string
    {
        return AmountInWords::convert((float) $this->amount);
    }

    public function getEffectiveTaxableAmountAttribute(): float
    {
        if (!is_null($this->taxable_amount)) {
            return (float) $this->taxable_amount;
        }

        return round(max(0, (float) $this->amount - (float) ($this->gst_amount ?? 0)), 2);
    }

    public function getEffectiveGstAmountAttribute(): float
    {
        return round((float) ($this->gst_amount ?? 0), 2);
    }

    public function getEffectiveGstPercentAttribute(): float
    {
        $taxableAmount = $this->effective_taxable_amount;
        $gstAmount = $this->effective_gst_amount;

        if (!is_null($this->gst_percent)) {
            return (float) $this->gst_percent;
        }

        if ($taxableAmount <= 0 || $gstAmount <= 0) {
            return 0;
        }

        return round(($gstAmount / $taxableAmount) * 100, 2);
    }

    public function getEffectiveTdsAmountAttribute(): float
    {
        return round((float) ($this->tds_amount ?? 0), 2);
    }

    public function getEffectiveTdsPercentAttribute(): float
    {
        return round((float) ($this->tds_percent ?? 0), 2);
    }

    public function getNetAmountAfterTdsAttribute(): float
    {
        return round(max(0, (float) $this->amount - $this->effective_tds_amount), 2);
    }

    public function getCategoryLabelAttribute(): string
    {
        $key = $this->voucher_category ?: match ($this->type) {
            'income' => 'income_voucher',
            'expense' => 'expense_voucher',
            'asset' => 'rent_advance',
            'liability' => 'loan_received',
            'equity' => 'owner_capital',
            default => 'expense_voucher',
        };

        return self::CATEGORY_DEFINITIONS[$key]['label'] ?? ucfirst(str_replace('_', ' ', $key));
    }

    public function getDisplayPartyNameAttribute(): string
    {
        return $this->party_name
            ?: ($this->counterpartyLedger?->name
                ?: ($this->secondaryLedger?->name ?: '-'));
    }
}
