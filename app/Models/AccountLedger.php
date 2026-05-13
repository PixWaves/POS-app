<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class AccountLedger extends Model
{
    use HasFactory;

    protected $table = 'account_ledgers';

    public const PAYMENT_ACCOUNT_TYPES = ['cash', 'bank', 'upi'];

    public const DEFAULT_FINANCE_LEDGERS = [
        ['name' => 'Cash In Hand', 'ledger_type' => 'cash', 'opening_balance' => 0],
        ['name' => 'Bank Account', 'ledger_type' => 'bank', 'opening_balance' => 0],
        ['name' => 'UPI Account', 'ledger_type' => 'upi', 'opening_balance' => 0],
        ['name' => 'Direct Income', 'ledger_type' => 'income', 'opening_balance' => 0],
        ['name' => 'Other Income', 'ledger_type' => 'income', 'opening_balance' => 0],
        ['name' => 'Purchase Expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Office Expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Transportation Expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Salary Expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'Other Expense', 'ledger_type' => 'expense', 'opening_balance' => 0],
        ['name' => 'GST Input Credit', 'ledger_type' => 'tax_input', 'opening_balance' => 0],
        ['name' => 'GST Output Payable', 'ledger_type' => 'tax_output', 'opening_balance' => 0],
    ];

    protected $fillable = [
        'business_id',
        'name',
        'ledger_type',
        'status',
        'opening_balance',
    ];

    protected $casts = [
        'status' => 'boolean',
        'opening_balance' => 'decimal:2',
    ];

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
        return $query->whereNotIn('ledger_type', array_merge(self::PAYMENT_ACCOUNT_TYPES, ['sales', 'cogs', 'inventory']));
    }

    public static function ensureDefaultFinanceLedgers(int $businessId): void
    {
        foreach (self::DEFAULT_FINANCE_LEDGERS as $ledger) {
            static::query()->firstOrCreate(
                [
                    'business_id' => $businessId,
                    'name' => $ledger['name'],
                ],
                [
                    'ledger_type' => $ledger['ledger_type'],
                    'status' => true,
                    'opening_balance' => $ledger['opening_balance'],
                ],
            );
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
