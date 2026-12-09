<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountLedger;
use App\Models\AccountingTransaction;
use App\Models\TransactionLine;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingService
{
    protected const DEFAULT_ACCOUNTS = [
        ['code' => '1000', 'name' => 'Assets', 'type' => Account::TYPE_ASSET],
        ['code' => '1100', 'name' => 'Current Assets', 'type' => Account::TYPE_ASSET, 'parent_code' => '1000'],
        ['code' => '1110', 'name' => 'Cash In Hand', 'type' => Account::TYPE_ASSET, 'parent_code' => '1100'],
        ['code' => '1120', 'name' => 'Bank Account', 'type' => Account::TYPE_ASSET, 'parent_code' => '1100'],
        ['code' => '1130', 'name' => 'UPI Account', 'type' => Account::TYPE_ASSET, 'parent_code' => '1100'],
        ['code' => '1140', 'name' => 'Trade Receivables', 'type' => Account::TYPE_ASSET, 'parent_code' => '1100'],
        ['code' => '1150', 'name' => 'TDS Receivable', 'type' => Account::TYPE_ASSET, 'parent_code' => '1100'],
        ['code' => '1160', 'name' => 'GST Input Credit', 'type' => Account::TYPE_ASSET, 'parent_code' => '1100'],
        ['code' => '1170', 'name' => 'Manufacturer Advance', 'type' => Account::TYPE_ASSET, 'parent_code' => '1100'],
        ['code' => '1180', 'name' => 'Rent Advance / Security Deposit', 'type' => Account::TYPE_ASSET, 'parent_code' => '1100'],
        ['code' => '1190', 'name' => 'Inventory / Stock', 'type' => Account::TYPE_ASSET, 'parent_code' => '1100'],
        ['code' => '1200', 'name' => 'Non Current Assets', 'type' => Account::TYPE_ASSET, 'parent_code' => '1000'],
        ['code' => '1210', 'name' => 'Shop Development Asset', 'type' => Account::TYPE_ASSET, 'parent_code' => '1200'],
        ['code' => '2000', 'name' => 'Liabilities', 'type' => Account::TYPE_LIABILITY],
        ['code' => '2100', 'name' => 'Current Liabilities', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2000'],
        ['code' => '2110', 'name' => 'GST Output Payable', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2100'],
        ['code' => '2111', 'name' => 'IGST Output Payable', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2100'],
        ['code' => '2112', 'name' => 'CGST Output Payable', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2100'],
        ['code' => '2113', 'name' => 'SGST Output Payable', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2100'],
        ['code' => '2120', 'name' => 'TDS Payable', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2100'],
        ['code' => '2130', 'name' => 'Salary Payable', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2100'],
        ['code' => '2140', 'name' => 'Supplier Payable', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2100'],
        ['code' => '2150', 'name' => 'Customer Advance / Deposit', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2100'],
        ['code' => '2200', 'name' => 'Long Term Liabilities', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2000'],
        ['code' => '2210', 'name' => 'Company Loan', 'type' => Account::TYPE_LIABILITY, 'parent_code' => '2200'],
        ['code' => '3000', 'name' => 'Equity', 'type' => Account::TYPE_EQUITY],
        ['code' => '3100', 'name' => 'Owner Equity', 'type' => Account::TYPE_EQUITY, 'parent_code' => '3000'],
        ['code' => '3110', 'name' => 'Owner Capital', 'type' => Account::TYPE_EQUITY, 'parent_code' => '3100'],
        ['code' => '3120', 'name' => 'Share Capital', 'type' => Account::TYPE_EQUITY, 'parent_code' => '3100'],
        ['code' => '3130', 'name' => 'Retained Earnings', 'type' => Account::TYPE_EQUITY, 'parent_code' => '3100'],
        ['code' => '3140', 'name' => 'Opening Balance Equity', 'type' => Account::TYPE_EQUITY, 'parent_code' => '3100'],
        ['code' => '4000', 'name' => 'Income', 'type' => Account::TYPE_INCOME],
        ['code' => '4100', 'name' => 'Operating Income', 'type' => Account::TYPE_INCOME, 'parent_code' => '4000'],
        ['code' => '4110', 'name' => 'Sales Income', 'type' => Account::TYPE_INCOME, 'parent_code' => '4100'],
        ['code' => '4120', 'name' => 'Direct Income', 'type' => Account::TYPE_INCOME, 'parent_code' => '4100'],
        ['code' => '4130', 'name' => 'Other Income', 'type' => Account::TYPE_INCOME, 'parent_code' => '4100'],
        ['code' => '5000', 'name' => 'Expenses', 'type' => Account::TYPE_EXPENSE],
        ['code' => '5100', 'name' => 'Operating Expenses', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5000'],
        ['code' => '5110', 'name' => 'Purchase Expense', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5100'],
        ['code' => '5120', 'name' => 'Office Expense', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5100'],
        ['code' => '5130', 'name' => 'Transportation Expense', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5100'],
        ['code' => '5140', 'name' => 'Salary Expense', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5100'],
        ['code' => '5150', 'name' => 'Promotion Expense', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5100'],
        ['code' => '5160', 'name' => 'Rent Expense', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5100'],
        ['code' => '5170', 'name' => 'Interest Expense', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5100'],
        ['code' => '5180', 'name' => 'Cost of Goods Sold', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5100'],
        ['code' => '5190', 'name' => 'Other Expense', 'type' => Account::TYPE_EXPENSE, 'parent_code' => '5100'],
    ];

    public function ensureBusinessSetup(int $businessId): void
    {
        $this->seedDefaultAccounts($businessId);
        AccountLedger::ensureDefaultFinanceLedgers($businessId);
        $this->syncLegacyLedgers($businessId);
    }

    public function seedDefaultAccounts(int $businessId): void
    {
        $parentIds = [];

        foreach (self::DEFAULT_ACCOUNTS as $definition) {
            $account = Account::query()->firstOrNew([
                'business_id' => $businessId,
                'code' => $definition['code'],
            ]);

            $account->name = $definition['name'];
            $account->type = $definition['type'];
            $parentCode = $definition['parent_code'] ?? null;
            $account->parent_id = $parentCode ? ($parentIds[$parentCode] ?? null) : null;
            $account->is_active = true;
            $account->opening_balance = $account->opening_balance ?? 0;
            $account->save();

            $parentIds[$definition['code']] = $account->id;
        }
    }

    public function syncLegacyLedgers(int $businessId): void
    {
        AccountLedger::query()
            ->where('business_id', $businessId)
            ->orderBy('id')
            ->get()
            ->each(function (AccountLedger $ledger) use ($businessId) {
                $type = $ledger->account_type ?: $this->inferAccountType($ledger);
                $code = $ledger->code ?: $this->inferAccountCode($ledger, $type);

                $account = Account::query()->firstOrNew([
                    'business_id' => $businessId,
                    'code' => $code,
                ]);

                if (!$account->exists && !$account->name) {
                    $account->name = $ledger->name;
                    $account->type = $type;
                    $account->is_active = (bool) $ledger->status;
                    $account->opening_balance = $ledger->opening_balance ?? 0;
                    $account->parent_id = $this->defaultParentId($businessId, $type);
                    $account->save();
                } else {
                    $account->name = $account->name ?: $ledger->name;
                    $account->type = $account->type ?: $type;
                    $account->is_active = (bool) ($ledger->status ?? $account->is_active);

                    if ((float) ($ledger->opening_balance ?? 0) !== (float) ($account->opening_balance ?? 0)) {
                        $account->opening_balance = $ledger->opening_balance ?? 0;
                    }

                    if (!$account->parent_id) {
                        $account->parent_id = $this->defaultParentId($businessId, $account->type);
                    }

                    $account->save();
                }

                $ledger->account_type = $type;
                $ledger->code = $code;
                $ledger->account_id = $account->id;
                $ledger->save();
            });
    }

    public function accountForLedger(?AccountLedger $ledger): ?Account
    {
        if (!$ledger) {
            return null;
        }

        $this->ensureBusinessSetup((int) $ledger->business_id);

        if ($ledger->account_id) {
            return Account::query()
                ->where('business_id', $ledger->business_id)
                ->find($ledger->account_id);
        }

        $this->syncLegacyLedgers((int) $ledger->business_id);

        return $ledger->fresh()?->account;
    }

    public function accountByName(int $businessId, string $name, ?string $type = null): ?Account
    {
        $query = Account::query()
            ->where('business_id', $businessId)
            ->where('name', $name);

        if ($type) {
            $query->where('type', $type);
        }

        return $query->orderBy('id')->first();
    }

    public function requireAccountByName(int $businessId, string $name, ?string $type = null): Account
    {
        $this->ensureBusinessSetup($businessId);

        return $this->accountByName($businessId, $name, $type)
            ?? throw ValidationException::withMessages([
                'account' => ["Required account not found: {$name}."],
            ]);
    }

    public function upsertTransaction(array $attributes, array $lines): AccountingTransaction
    {
        $businessId = (int) ($attributes['business_id'] ?? 0);
        if ($businessId <= 0) {
            throw ValidationException::withMessages([
                'business_id' => ['Business is required for accounting transactions.'],
            ]);
        }

        $this->ensureBusinessSetup($businessId);

        $normalizedLines = $this->normalizeLines($businessId, $lines);
        $totals = $this->validateBalancedLines($normalizedLines);

        return DB::transaction(function () use ($attributes, $normalizedLines, $totals) {
            $transaction = null;
            $sourceType = $attributes['source_type'] ?? null;
            $sourceId = $attributes['source_id'] ?? null;

            if ($sourceType && $sourceId) {
                $transaction = AccountingTransaction::query()
                    ->where('business_id', (int) $attributes['business_id'])
                    ->where('source_type', $sourceType)
                    ->where('source_id', (int) $sourceId)
                    ->first();
            }

            if (!$transaction) {
                $transaction = new AccountingTransaction();
            }

            $transaction->fill([
                'business_id' => (int) $attributes['business_id'],
                'branch_id' => $attributes['branch_id'] ?? null,
                'voucher_no' => $attributes['voucher_no'] ?? null,
                'date' => $attributes['date'],
                'description' => $attributes['description'] ?? null,
                'voucher_type' => $attributes['voucher_type'] ?? 'journal',
                'reference_no' => $attributes['reference_no'] ?? null,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'total_debit' => $totals['total_debit'],
                'total_credit' => $totals['total_credit'],
                'created_by' => $attributes['created_by'] ?? auth()->id(),
            ]);
            $transaction->save();

            $transaction->lines()->delete();

            foreach ($normalizedLines as $line) {
                $transaction->lines()->create($line);
            }

            return $transaction->fresh(['lines.account']);
        });
    }

    public function deleteTransactionForSource(int $businessId, string $sourceType, int $sourceId): void
    {
        AccountingTransaction::query()
            ->where('business_id', $businessId)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->each(function (AccountingTransaction $transaction) {
                $transaction->delete();
            });
    }

    public function accountBalances(
        int $businessId,
        ?string $asOfDate = null,
        ?int $branchId = null,
        ?array $types = null,
        bool $onlyActive = true
    ): Collection {
        $this->ensureBusinessSetup($businessId);

        $debitCreditByAccount = TransactionLine::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_lines.transaction_id')
            ->where('transactions.business_id', $businessId)
            ->when($branchId, fn ($query) => $query->where('transactions.branch_id', $branchId))
            ->when($asOfDate, fn ($query) => $query->whereDate('transactions.date', '<=', $asOfDate))
            ->selectRaw('transaction_lines.account_id, SUM(transaction_lines.debit) as total_debit, SUM(transaction_lines.credit) as total_credit')
            ->groupBy('transaction_lines.account_id')
            ->get()
            ->keyBy('account_id');

        return Account::query()
            ->where('business_id', $businessId)
            ->when($types, fn ($query) => $query->whereIn('type', $types))
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('code')
            ->get()
            ->map(function (Account $account) use ($debitCreditByAccount) {
                $totals = $debitCreditByAccount->get($account->id);
                $totalDebit = round((float) ($totals->total_debit ?? 0), 2);
                $totalCredit = round((float) ($totals->total_credit ?? 0), 2);
                $openingBalance = round((float) ($account->opening_balance ?? 0), 2);
                $movement = in_array($account->type, [Account::TYPE_ASSET, Account::TYPE_EXPENSE], true)
                    ? $totalDebit - $totalCredit
                    : $totalCredit - $totalDebit;
                $balance = round($openingBalance + $movement, 2);

                return (object) [
                    'account_id' => (int) $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'type' => $account->type,
                    'opening_balance' => $openingBalance,
                    'total_debit' => $totalDebit,
                    'total_credit' => $totalCredit,
                    'movement' => round($movement, 2),
                    'balance' => $balance,
                ];
            });
    }

    public function periodAccountBalances(
        int $businessId,
        ?string $fromDate = null,
        ?string $toDate = null,
        ?int $branchId = null,
        ?array $types = null
    ): Collection {
        $this->ensureBusinessSetup($businessId);

        $debitCreditByAccount = TransactionLine::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_lines.transaction_id')
            ->join('accounts', 'accounts.id', '=', 'transaction_lines.account_id')
            ->where('transactions.business_id', $businessId)
            ->when($branchId, fn ($query) => $query->where('transactions.branch_id', $branchId))
            ->when($fromDate, fn ($query) => $query->whereDate('transactions.date', '>=', $fromDate))
            ->when($toDate, fn ($query) => $query->whereDate('transactions.date', '<=', $toDate))
            ->when($types, fn ($query) => $query->whereIn('accounts.type', $types))
            ->selectRaw('transaction_lines.account_id, accounts.name, accounts.code, accounts.type, SUM(transaction_lines.debit) as total_debit, SUM(transaction_lines.credit) as total_credit')
            ->groupBy('transaction_lines.account_id', 'accounts.name', 'accounts.code', 'accounts.type')
            ->orderBy('accounts.code')
            ->get();

        return $debitCreditByAccount->map(function ($row) {
            $balance = in_array($row->type, [Account::TYPE_ASSET, Account::TYPE_EXPENSE], true)
                ? ((float) $row->total_debit - (float) $row->total_credit)
                : ((float) $row->total_credit - (float) $row->total_debit);

            return (object) [
                'account_id' => (int) $row->account_id,
                'code' => $row->code,
                'name' => $row->name,
                'type' => $row->type,
                'total_debit' => round((float) $row->total_debit, 2),
                'total_credit' => round((float) $row->total_credit, 2),
                'balance' => round($balance, 2),
            ];
        });
    }

    public function statementSummary(int $businessId, array $filters = []): array
    {
        $branchId = $filters['branch_id'] ?? null;
        $fromDate = $filters['from_date'] ?? null;
        $toDate = $filters['to_date'] ?? null;
        $asOfDate = $toDate ?: now()->toDateString();

        $periodBalances = $this->periodAccountBalances(
            $businessId,
            $fromDate,
            $toDate,
            $branchId,
            [Account::TYPE_INCOME, Account::TYPE_EXPENSE],
        );

        $incomeAccounts = $periodBalances->where('type', Account::TYPE_INCOME)->values();
        $expenseAccounts = $periodBalances->where('type', Account::TYPE_EXPENSE)->values();

        $totalIncome = round((float) $incomeAccounts->sum('balance'), 2);
        $totalExpense = round((float) $expenseAccounts->sum('balance'), 2);
        $netProfit = round($totalIncome - $totalExpense, 2);

        $balanceSheetAccounts = $this->accountBalances(
            $businessId,
            $asOfDate,
            $branchId,
            [Account::TYPE_ASSET, Account::TYPE_LIABILITY, Account::TYPE_EQUITY],
        );

        $assets = $balanceSheetAccounts->where('type', Account::TYPE_ASSET)->values();
        $liabilities = $balanceSheetAccounts->where('type', Account::TYPE_LIABILITY)->values();
        $equityAccounts = $balanceSheetAccounts->where('type', Account::TYPE_EQUITY)->values();

        $totalAssets = round((float) $assets->sum('balance'), 2);
        $totalLiabilities = round((float) $liabilities->sum('balance'), 2);
        $equityBalance = round((float) $equityAccounts->sum('balance'), 2);
        $ownerEquity = round($equityBalance + $netProfit, 2);
        $balanceSheetCheck = round($totalAssets - $totalLiabilities - $ownerEquity, 2);

        return [
            'profit_and_loss' => [
                'income_accounts' => $incomeAccounts,
                'expense_accounts' => $expenseAccounts,
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'net_profit' => $netProfit,
                'result_label' => $netProfit >= 0 ? 'Profit' : 'Loss',
            ],
            'balance_sheet' => [
                'as_of_date' => $asOfDate,
                'asset_accounts' => $assets,
                'liability_accounts' => $liabilities,
                'equity_accounts' => $equityAccounts,
                'total_assets' => $totalAssets,
                'total_liabilities' => $totalLiabilities,
                'equity_balance' => $equityBalance,
                'owner_equity' => $ownerEquity,
                'balance_sheet_check' => $balanceSheetCheck,
                'is_balanced' => abs($balanceSheetCheck) < 0.01,
            ],
        ];
    }

    /**
     * Groups posted income and expense balances into the familiar Tally
     * trading-account and income-statement sections.
     */
    public function tallyProfitAndLoss(array $profitAndLoss): array
    {
        $incomeAccounts = collect($profitAndLoss['income_accounts'] ?? [])->values();
        $expenseAccounts = collect($profitAndLoss['expense_accounts'] ?? [])->values();

        $directIncomeAccounts = $incomeAccounts
            ->filter(fn ($account) => $this->isDirectIncomeAccount($account))
            ->values();
        $indirectIncomeAccounts = $incomeAccounts
            ->reject(fn ($account) => $this->isDirectIncomeAccount($account))
            ->values();
        $directExpenseAccounts = $expenseAccounts
            ->filter(fn ($account) => $this->isDirectExpenseAccount($account))
            ->values();
        $indirectExpenseAccounts = $expenseAccounts
            ->reject(fn ($account) => $this->isDirectExpenseAccount($account))
            ->values();

        $directIncome = round((float) $directIncomeAccounts->sum('balance'), 2);
        $indirectIncome = round((float) $indirectIncomeAccounts->sum('balance'), 2);
        $directExpense = round((float) $directExpenseAccounts->sum('balance'), 2);
        $indirectExpense = round((float) $indirectExpenseAccounts->sum('balance'), 2);
        $grossProfit = round($directIncome - $directExpense, 2);
        $netProfit = round($grossProfit + $indirectIncome - $indirectExpense, 2);
        $salesBase = abs($directIncome) > 0.0 ? abs($directIncome) : abs($directIncome + $indirectIncome);

        return [
            'direct_income_accounts' => $directIncomeAccounts,
            'indirect_income_accounts' => $indirectIncomeAccounts,
            'direct_expense_accounts' => $directExpenseAccounts,
            'indirect_expense_accounts' => $indirectExpenseAccounts,
            'direct_income' => $directIncome,
            'indirect_income' => $indirectIncome,
            'direct_expense' => $directExpense,
            'indirect_expense' => $indirectExpense,
            'total_income' => round($directIncome + $indirectIncome, 2),
            'total_expense' => round($directExpense + $indirectExpense, 2),
            'gross_profit' => $grossProfit,
            'gross_result_label' => $grossProfit >= 0 ? 'Gross Profit' : 'Gross Loss',
            'net_profit' => $netProfit,
            'result_label' => $netProfit >= 0 ? 'Nett Profit' : 'Nett Loss',
            'sales_base' => $salesBase,
            'gross_profit_percent' => $salesBase > 0.0 ? round(($grossProfit / $salesBase) * 100, 2) : 0.0,
            'net_profit_percent' => $salesBase > 0.0 ? round(($netProfit / $salesBase) * 100, 2) : 0.0,
        ];
    }

    protected function isDirectIncomeAccount(object $account): bool
    {
        $code = trim((string) ($account->code ?? ''));
        $name = strtolower(trim((string) ($account->name ?? '')));

        return str_starts_with($code, '411')
            || str_starts_with($code, '412')
            || str_contains($name, 'sales')
            || str_contains($name, 'direct income');
    }

    protected function isDirectExpenseAccount(object $account): bool
    {
        $code = trim((string) ($account->code ?? ''));
        $name = strtolower(trim((string) ($account->name ?? '')));

        return in_array($code, ['5110', '5180'], true)
            || str_contains($name, 'purchase expense')
            || str_contains($name, 'cost of goods')
            || str_contains($name, 'direct expense');
    }

    public function paymentAccountBalances(int $businessId, ?int $branchId = null): array
    {
        $this->ensureBusinessSetup($businessId);

        $paymentLedgers = AccountLedger::query()
            ->where('business_id', $businessId)
            ->where('status', true)
            ->paymentAccounts()
            ->orderByRaw("CASE ledger_type WHEN 'cash' THEN 0 WHEN 'bank' THEN 1 WHEN 'upi' THEN 2 ELSE 99 END")
            ->orderBy('name')
            ->get();

        $balances = $this->accountBalances($businessId, now()->toDateString(), $branchId);
        $balanceByAccountId = $balances->keyBy('account_id');

        $accounts = $paymentLedgers->map(function (AccountLedger $ledger) use ($balanceByAccountId) {
            $accountRow = $balanceByAccountId->get((int) $ledger->account_id);
            $openingBalance = round((float) ($accountRow->opening_balance ?? $ledger->opening_balance ?? 0), 2);
            $currentBalance = round((float) ($accountRow->balance ?? $openingBalance), 2);

            return [
                'id' => (int) $ledger->id,
                'type' => $ledger->ledger_type,
                'name' => $ledger->name,
                'opening_balance' => $openingBalance,
                'journal_balance' => round($currentBalance - $openingBalance, 2),
                'current_balance' => $currentBalance,
            ];
        })->values();

        $byType = $accounts->keyBy('type');

        return [
            'accounts' => $accounts,
            'current_cash_balance' => (float) ($byType->get('cash')['current_balance'] ?? 0),
            'current_bank_balance' => (float) ($byType->get('bank')['current_balance'] ?? 0),
            'current_upi_balance' => (float) ($byType->get('upi')['current_balance'] ?? 0),
            'current_online_balance' => round(
                (float) ($byType->get('bank')['current_balance'] ?? 0) + (float) ($byType->get('upi')['current_balance'] ?? 0),
                2,
            ),
            'current_total_balance' => round((float) $accounts->sum('current_balance'), 2),
        ];
    }

    protected function normalizeLines(int $businessId, array $lines): array
    {
        return collect($lines)->map(function (array $line) use ($businessId) {
            $accountId = (int) ($line['account_id'] ?? 0);
            $account = Account::query()
                ->where('business_id', $businessId)
                ->find($accountId);

            if (!$account) {
                throw ValidationException::withMessages([
                    'lines' => ['Selected account does not exist.'],
                ]);
            }

            return [
                'account_id' => $accountId,
                'debit' => round((float) ($line['debit'] ?? 0), 2),
                'credit' => round((float) ($line['credit'] ?? 0), 2),
                'narration' => $line['narration'] ?? null,
            ];
        })->values()->all();
    }

    protected function validateBalancedLines(array $lines): array
    {
        if (empty($lines)) {
            throw ValidationException::withMessages([
                'lines' => ['At least one journal line is required.'],
            ]);
        }

        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($lines as $index => $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);

            if ($debit > 0 && $credit > 0) {
                throw ValidationException::withMessages([
                    "lines.{$index}" => ['Debit and credit cannot both be greater than zero in the same line.'],
                ]);
            }

            if ($debit <= 0 && $credit <= 0) {
                throw ValidationException::withMessages([
                    "lines.{$index}" => ['Either debit or credit must be greater than zero in the same line.'],
                ]);
            }

            if ($debit < 0 || $credit < 0) {
                throw ValidationException::withMessages([
                    "lines.{$index}" => ['Amount must be positive.'],
                ]);
            }

            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        $totalDebit = round($totalDebit, 2);
        $totalCredit = round($totalCredit, 2);

        if (abs($totalDebit - $totalCredit) >= 0.01) {
            throw ValidationException::withMessages([
                'lines' => ['Total debit must be equal to total credit before saving the transaction.'],
            ]);
        }

        return [
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
        ];
    }

    protected function inferAccountType(AccountLedger $ledger): string
    {
        $name = strtolower(trim((string) $ledger->name));
        $ledgerType = strtolower(trim((string) $ledger->ledger_type));

        return match (true) {
            in_array($ledgerType, ['cash', 'bank', 'upi', 'inventory', 'tax_input', 'receivable'], true) => Account::TYPE_ASSET,
            in_array($ledgerType, ['tax_output', 'payable', 'loan'], true) => Account::TYPE_LIABILITY,
            $ledgerType === 'equity' => Account::TYPE_EQUITY,
            in_array($ledgerType, ['income', 'sales'], true) => Account::TYPE_INCOME,
            in_array($ledgerType, ['expense', 'cogs'], true) => Account::TYPE_EXPENSE,
            str_contains($name, 'receivable') || str_contains($name, 'advance') || str_contains($name, 'deposit') || str_contains($name, 'inventory') || str_contains($name, 'stock') || str_contains($name, 'asset') => Account::TYPE_ASSET,
            str_contains($name, 'payable') || str_contains($name, 'loan') => Account::TYPE_LIABILITY,
            str_contains($name, 'capital') || str_contains($name, 'equity') || str_contains($name, 'share') => Account::TYPE_EQUITY,
            str_contains($name, 'income') || str_contains($name, 'sales') => Account::TYPE_INCOME,
            default => Account::TYPE_EXPENSE,
        };
    }

    protected function inferAccountCode(AccountLedger $ledger, string $type): string
    {
        $matched = collect(self::DEFAULT_ACCOUNTS)
            ->first(fn (array $definition) => strtolower($definition['name']) === strtolower(trim((string) $ledger->name)));

        if ($matched) {
            return $matched['code'];
        }

        return $this->nextAvailableCode((int) $ledger->business_id, $type);
    }

    protected function nextAvailableCode(int $businessId, string $type): string
    {
        $base = match ($type) {
            Account::TYPE_ASSET => 1300,
            Account::TYPE_LIABILITY => 2300,
            Account::TYPE_EQUITY => 3200,
            Account::TYPE_INCOME => 4200,
            Account::TYPE_EXPENSE => 5200,
            default => 9000,
        };

        $maxCode = (int) Account::query()
            ->where('business_id', $businessId)
            ->where('type', $type)
            ->pluck('code')
            ->map(fn ($code) => (int) $code)
            ->max();

        $next = $maxCode >= $base ? $maxCode + 10 : $base;

        return (string) $next;
    }

    protected function defaultParentId(int $businessId, string $type): ?int
    {
        $code = match ($type) {
            Account::TYPE_ASSET => '1100',
            Account::TYPE_LIABILITY => '2100',
            Account::TYPE_EQUITY => '3100',
            Account::TYPE_INCOME => '4100',
            Account::TYPE_EXPENSE => '5100',
            default => null,
        };

        if (!$code) {
            return null;
        }

        return Account::query()
            ->where('business_id', $businessId)
            ->where('code', $code)
            ->value('id');
    }
}
