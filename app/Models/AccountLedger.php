<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class AccountLedger extends Model
{
    use HasFactory;

    protected $table = 'account_ledgers';

    public const PAYMENT_ACCOUNT_TYPES = ['cash', 'bank', 'upi'];

    public const DEFAULT_FINANCE_LEDGERS = [
        ['name' => 'Cash In Hand', 'code' => '1110', 'account_type' => 'asset', 'ledger_type' => 'cash', 'opening_balance' => 0],
        ['name' => 'Bank Account', 'code' => '1120', 'account_type' => 'asset', 'ledger_type' => 'bank', 'opening_balance' => 0],
        ['name' => 'UPI Account', 'code' => '1130', 'account_type' => 'asset', 'ledger_type' => 'upi', 'opening_balance' => 0],
        ['name' => 'Trade Receivables', 'code' => '1140', 'account_type' => 'asset', 'ledger_type' => 'receivable', 'opening_balance' => 0],
        ['name' => 'TDS Receivable', 'code' => '1150', 'account_type' => 'asset', 'ledger_type' => 'receivable', 'opening_balance' => 0],
        ['name' => 'GST Input Credit', 'code' => '1160', 'account_type' => 'asset', 'ledger_type' => 'tax_input', 'opening_balance' => 0],
        ['name' => 'Manufacturer Advance', 'code' => '1170', 'account_type' => 'asset', 'ledger_type' => 'advance', 'opening_balance' => 0],
        ['name' => 'Rent Advance / Security Deposit', 'code' => '1180', 'account_type' => 'asset', 'ledger_type' => 'advance', 'opening_balance' => 0],
        ['name' => 'Inventory / Stock', 'code' => '1190', 'account_type' => 'asset', 'ledger_type' => 'inventory', 'opening_balance' => 0],
        ['name' => 'Inventory Asset', 'code' => '1191', 'account_type' => 'asset', 'ledger_type' => 'inventory', 'opening_balance' => 0],
        ['name' => 'Shop Development Asset', 'code' => '1210', 'account_type' => 'asset', 'ledger_type' => 'asset', 'opening_balance' => 0],
        ['name' => 'Direct Income', 'code' => '4120', 'account_type' => 'income', 'ledger_type' => 'income', 'opening_balance' => 0],
        ['name' => 'Other Income', 'code' => '4130', 'account_type' => 'income', 'ledger_type' => 'income', 'opening_balance' => 0],
        ['name' => 'Sales Income', 'code' => '4110', 'account_type' => 'income', 'ledger_type' => 'sales', 'opening_balance' => 0],
        ['name' => 'Sales', 'code' => '4111', 'account_type' => 'income', 'ledger_type' => 'sales', 'opening_balance' => 0],
        ['name' => 'Purchase Expense', 'code' => '5110', 'account_type' => 'expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Office Expense', 'code' => '5120', 'account_type' => 'expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Transportation Expense', 'code' => '5130', 'account_type' => 'expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Salary Expense', 'code' => '5140', 'account_type' => 'expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Promotion Expense', 'code' => '5150', 'account_type' => 'expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Rent Expense', 'code' => '5160', 'account_type' => 'expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Interest Expense', 'code' => '5170', 'account_type' => 'expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Cost of Goods Sold', 'code' => '5180', 'account_type' => 'expense', 'ledger_type' => 'cogs', 'opening_balance' => 0],
        ['name' => 'Other Expense', 'code' => '5190', 'account_type' => 'expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'GST Output Payable', 'code' => '2110', 'account_type' => 'liability', 'ledger_type' => 'tax_output', 'opening_balance' => 0],
        ['name' => 'IGST Output Payable', 'code' => '2111', 'account_type' => 'liability', 'ledger_type' => 'tax_output', 'opening_balance' => 0],
        ['name' => 'CGST Output Payable', 'code' => '2112', 'account_type' => 'liability', 'ledger_type' => 'tax_output', 'opening_balance' => 0],
        ['name' => 'SGST Output Payable', 'code' => '2113', 'account_type' => 'liability', 'ledger_type' => 'tax_output', 'opening_balance' => 0],
        ['name' => 'TDS Payable', 'code' => '2120', 'account_type' => 'liability', 'ledger_type' => 'payable', 'opening_balance' => 0],
        ['name' => 'Salary Payable', 'code' => '2130', 'account_type' => 'liability', 'ledger_type' => 'payable', 'opening_balance' => 0],
        ['name' => 'Supplier Payable', 'code' => '2140', 'account_type' => 'liability', 'ledger_type' => 'payable', 'opening_balance' => 0],
        ['name' => 'Customer Advance / Deposit', 'code' => '2150', 'account_type' => 'liability', 'ledger_type' => 'payable', 'opening_balance' => 0],
        ['name' => 'Company Loan', 'code' => '2210', 'account_type' => 'liability', 'ledger_type' => 'loan', 'opening_balance' => 0],
        ['name' => 'Owner Capital', 'code' => '3110', 'account_type' => 'equity', 'ledger_type' => 'equity', 'opening_balance' => 0],
        ['name' => 'Share Capital', 'code' => '3120', 'account_type' => 'equity', 'ledger_type' => 'equity', 'opening_balance' => 0],
    ];

    protected $fillable = [
        'business_id',
        'name',
        'code',
        'account_type',
        'account_id',
        'ledger_type',
        'status',
        'opening_balance',
    ];

    protected $casts = [
        'status' => 'boolean',
        'opening_balance' => 'decimal:2',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class, 'ledger_id');
    }

    public function paymentVouchers(): HasMany
    {
        return $this->hasMany(Voucher::class, 'payment_account_id');
    }

    public function scopePaymentAccounts(Builder $query): Builder
    {
        return $query->whereIn('ledger_type', self::PAYMENT_ACCOUNT_TYPES);
    }

    public function scopeVoucherHeads(Builder $query): Builder
    {
        return $query->whereNotIn('ledger_type', self::PAYMENT_ACCOUNT_TYPES);
    }

    public static function ensureDefaultFinanceLedgers(int $businessId): void
    {
        foreach (self::DEFAULT_FINANCE_LEDGERS as $ledger) {
            $model = static::query()->firstOrCreate(
                [
                    'business_id' => $businessId,
                    'name' => $ledger['name'],
                ],
                [
                    'code' => $ledger['code'],
                    'account_type' => $ledger['account_type'],
                    'ledger_type' => $ledger['ledger_type'],
                    'status' => true,
                    'opening_balance' => $ledger['opening_balance'],
                ],
            );

            $dirty = false;

            if (!$model->code) {
                $model->code = $ledger['code'];
                $dirty = true;
            }

            if (!$model->account_type) {
                $model->account_type = $ledger['account_type'];
                $dirty = true;
            }

            if ($dirty) {
                $model->save();
            }
        }
    }

    public static function paymentModeLedgerNames(): array
    {
        return [
            'cash' => 'Cash In Hand',
            'bank' => 'Bank Account',
            'upi' => 'UPI Account',
        ];
    }
}
