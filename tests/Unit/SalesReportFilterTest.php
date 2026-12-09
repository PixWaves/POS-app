<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\SalesReportController;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Tests\TestCase;

class SalesReportFilterTest extends TestCase
{
    public function test_month_filter_resolves_to_the_exact_calendar_month(): void
    {
        [$from, $to, $month] = $this->controller()->dateRangeForTest(
            Request::create('/reports/sales', 'GET', [
                'month' => '2026-02',
                'from_date' => '2025-01-01',
                'to_date' => '2025-12-31',
            ]),
        );

        $this->assertSame('2026-02-01', $from->toDateString());
        $this->assertSame('2026-02-28', $to->toDateString());
        $this->assertSame('2026-02', $month);
    }

    public function test_item_product_collection_and_search_filters_target_the_correct_records(): void
    {
        [$sql, $bindings] = $this->controller()->invoiceFilterSqlForTest(
            Request::create('/reports/sales', 'GET', [
                'item_type' => 'domestic',
                'product_id' => 44,
                'collection_mode' => 'UPI',
                'search' => 'router',
            ]),
        );

        $this->assertStringContainsString('sales_report_type_items', $sql);
        $this->assertStringContainsString('sales_report_items', $sql);
        $this->assertStringContainsString('sales_report_payments', $sql);
        $this->assertStringContainsString('sales_report_search_items', $sql);
        $this->assertStringNotContainsString('invoice_format', $sql);
        $this->assertContains('domestic', $bindings);
        $this->assertContains(44, $bindings);
        $this->assertContains('UPI', $bindings);
    }

    public function test_product_totals_apply_filters_to_item_rows_not_only_parent_invoices(): void
    {
        [$sql, $bindings] = $this->controller()->itemFilterSqlForTest(
            Request::create('/reports/sales', 'GET', [
                'item_type' => 'professional',
                'product_id' => 91,
            ]),
        );

        $this->assertStringContainsString('invoice_items', $sql);
        $this->assertContains('professional', $bindings);
        $this->assertContains(91, $bindings);
    }

    public function test_tally_profit_and_loss_groups_direct_and_indirect_accounts(): void
    {
        $result = app(AccountingService::class)->tallyProfitAndLoss([
            'income_accounts' => collect([
                (object) ['code' => '4110', 'name' => 'Sales Income', 'balance' => 1000],
                (object) ['code' => '4130', 'name' => 'Other Income', 'balance' => 50],
            ]),
            'expense_accounts' => collect([
                (object) ['code' => '5180', 'name' => 'Cost of Goods Sold', 'balance' => 600],
                (object) ['code' => '5160', 'name' => 'Rent Expense', 'balance' => 100],
            ]),
        ]);

        $this->assertCount(1, $result['direct_income_accounts']);
        $this->assertCount(1, $result['indirect_income_accounts']);
        $this->assertCount(1, $result['direct_expense_accounts']);
        $this->assertCount(1, $result['indirect_expense_accounts']);
        $this->assertSame(400.0, $result['gross_profit']);
        $this->assertSame(350.0, $result['net_profit']);
        $this->assertSame(40.0, $result['gross_profit_percent']);
        $this->assertSame(35.0, $result['net_profit_percent']);
        $this->assertSame('Nett Profit', $result['result_label']);
    }

    private function controller(): object
    {
        return new class(app(AccountingService::class)) extends SalesReportController
        {
            public function dateRangeForTest(Request $request): array
            {
                return $this->resolveDateRange($request);
            }

            public function invoiceFilterSqlForTest(Request $request): array
            {
                $query = Invoice::query();
                $this->applyInvoiceFilters(
                    $query,
                    $request,
                    Carbon::parse('2026-01-01'),
                    Carbon::parse('2026-12-31'),
                    1,
                );

                return [$query->toSql(), $query->getBindings()];
            }

            public function itemFilterSqlForTest(Request $request): array
            {
                $query = InvoiceItem::query();
                $this->applyItemFilters($query, $request);

                return [$query->toSql(), $query->getBindings()];
            }

            protected function branchRestrictedRole(): bool
            {
                return false;
            }

            protected function activeBranchId(?Request $request = null): ?int
            {
                return null;
            }
        };
    }
}
