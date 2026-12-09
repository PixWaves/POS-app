<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\SalesReportController;
use App\Services\AccountingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class SalesReportAggregationTest extends TestCase
{
    private string $originalConnection;

    private mixed $originalSqliteDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = (string) config('database.default');
        $this->originalSqliteDatabase = config('database.connections.sqlite.database');
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        $this->createSchema();
        $this->seedReportData();
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        DB::setDefaultConnection($this->originalConnection);
        config([
            'database.default' => $this->originalConnection,
            'database.connections.sqlite.database' => $this->originalSqliteDatabase,
        ]);

        parent::tearDown();
    }

    public function test_product_month_and_actual_payment_method_reports_share_all_filters(): void
    {
        $accounting = Mockery::mock(AccountingService::class);
        $accounting->shouldReceive('statementSummary')->once()->andReturn([
            'profit_and_loss' => [],
            'balance_sheet' => [],
        ]);
        $accounting->shouldReceive('tallyProfitAndLoss')->once()->with([])->andReturn([]);
        $controller = new class($accounting) extends SalesReportController
        {
            public function reportForTest(Request $request): array
            {
                return $this->reportData($request, false);
            }

            protected function branchRestrictedRole(): bool
            {
                return false;
            }

            protected function activeBranchId(?Request $request = null): ?int
            {
                return null;
            }

            protected function rolePrefix(): string
            {
                return 'admin';
            }
        };

        $request = Request::create('/admin/reports/sales', 'GET', [
            'from_date' => '2026-12-01',
            'to_date' => '2026-12-31',
            'product_id' => 10,
            'item_type' => 'domestic',
            'collection_mode' => 'UPI',
        ]);
        $request->setLaravelSession(app('session')->driver());
        $request->session()->put('business_id', 1);

        $data = $controller->reportForTest($request);

        $this->assertSame(1, (int) $data['summary']->total_invoices);
        $this->assertCount(1, $data['salesTable']);
        $this->assertCount(1, $data['salesTable']->first()->items);
        $this->assertSame('Domestic Product', $data['salesTable']->first()->items->first()->item_name);

        $this->assertCount(1, $data['monthWiseCollection']);
        $this->assertSame('2026-12', $data['monthWiseCollection']->first()->month_key);
        $this->assertSame(236.0, (float) $data['monthWiseCollection']->first()->sales_amount);
        $this->assertSame(200.0, (float) $data['monthWiseCollection']->first()->gross_revenue_amount);
        $this->assertSame(36.0, (float) $data['monthWiseCollection']->first()->tax_amount);
        $this->assertSame(120.0, (float) $data['monthWiseCollection']->first()->purchase_cost);
        $this->assertSame(80.0, (float) $data['monthWiseCollection']->first()->profit_amount);
        $this->assertSame(40.0, (float) $data['monthWiseCollection']->first()->profit_percent);

        $this->assertSame(236.0, (float) $data['tallySalesSummary']->transaction_value);
        $this->assertSame(200.0, (float) $data['tallySalesSummary']->gross_revenue);
        $this->assertSame(120.0, (float) $data['tallySalesSummary']->purchase_cost);
        $this->assertSame(80.0, (float) $data['tallySalesSummary']->gross_profit);
        $this->assertSame(40.0, (float) $data['tallySalesSummary']->gross_profit_percent);

        $this->assertCount(1, $data['productWiseCollection']);
        $this->assertSame('Domestic Product', $data['productWiseCollection']->first()->product_name);
        $this->assertSame(2.0, (float) $data['productWiseCollection']->first()->quantity_sold);
        $this->assertSame(236.0, (float) $data['productWiseCollection']->first()->sales_amount);

        $this->assertCount(1, $data['paymentMethodCollection']);
        $this->assertSame('UPI', $data['paymentMethodCollection']->first()->payment_mode);
        $this->assertSame(236.0, (float) $data['paymentMethodCollection']->first()->collected_amount);
        $this->assertSame(0.0, (float) $data['summary']->cash_collected_amount);
        $this->assertSame(236.0, (float) $data['summary']->online_collected_amount);
        $this->assertSame('standard', $data['filters']['report_view']);
    }

    private function createSchema(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->string('name');
            $table->boolean('status')->default(true);
        });
        Schema::create('dealers', function (Blueprint $table): void {
            $table->id();
            $table->string('dealer_code')->nullable();
            $table->string('business_name')->nullable();
            $table->string('party_type')->nullable();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name');
            $table->string('model_no')->nullable();
            $table->string('invoice_group')->nullable();
            $table->decimal('mrp', 15, 2)->default(0);
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->boolean('status')->default(true);
        });
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('dealer_id')->nullable();
            $table->string('marketer_id')->nullable();
            $table->string('lead_source')->nullable();
            $table->string('document_no');
            $table->date('document_date');
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('customer_state')->nullable();
            $table->string('invoice_format')->nullable();
            $table->string('payment_mode')->nullable();
            $table->unsignedInteger('credit_period_days')->nullable();
            $table->string('payment_status')->nullable();
            $table->string('status')->nullable();
            $table->string('tax_label')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_total', 15, 2)->default(0);
            $table->decimal('cash_discount', 15, 2)->default(0);
            $table->decimal('tax_total', 15, 2)->default(0);
            $table->decimal('additional_charges_tax', 15, 2)->default(0);
            $table->decimal('courier_charge', 15, 2)->default(0);
            $table->decimal('freight_charge', 15, 2)->default(0);
            $table->decimal('packing_charge', 15, 2)->default(0);
            $table->decimal('installation_charge', 15, 2)->default(0);
            $table->decimal('transport_charge', 15, 2)->default(0);
            $table->decimal('wooden_packing_charge', 15, 2)->default(0);
            $table->decimal('advance_applied_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('pending_amount', 15, 2)->default(0);
            $table->softDeletes();
        });
        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('invoice_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('item_name');
            $table->string('model_number')->nullable();
            $table->string('hsn_code')->nullable();
            $table->decimal('qty', 15, 3);
            $table->string('unit_name')->nullable();
            $table->string('price_type')->nullable();
            $table->string('product_type')->nullable();
            $table->decimal('mrp_snapshot', 15, 2)->default(0);
            $table->decimal('purchase_price_snapshot', 15, 2)->default(0);
            $table->decimal('rate', 15, 2)->default(0);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('taxable_value', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
        });
        Schema::create('invoice_payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('invoice_id');
            $table->date('payment_date');
            $table->decimal('amount', 15, 2);
            $table->string('payment_mode');
        });
        Schema::create('amc_contracts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->date('start_date');
            $table->string('status');
            $table->decimal('amount', 15, 2)->default(0);
        });
    }

    private function seedReportData(): void
    {
        DB::table('branches')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Main', 'status' => 1]);
        DB::table('products')->insert([
            [
                'id' => 10,
                'business_id' => 1,
                'branch_id' => 1,
                'name' => 'Domestic Product',
                'model_no' => 'DOM-1',
                'invoice_group' => 'domestic',
                'mrp' => 118,
                'purchase_price' => 60,
                'status' => 1,
            ],
            [
                'id' => 20,
                'business_id' => 1,
                'branch_id' => 1,
                'name' => 'Professional Product',
                'model_no' => 'PRO-1',
                'invoice_group' => 'professional',
                'mrp' => 0,
                'purchase_price' => 80,
                'status' => 1,
            ],
        ]);
        DB::table('invoices')->insert([
            [
                'id' => 100,
                'business_id' => 1,
                'branch_id' => 1,
                'document_no' => 'INV-100',
                'document_date' => '2026-12-05',
                'customer_name' => 'December Customer',
                'customer_state' => 'Tamil Nadu',
                'invoice_format' => 'domestic',
                'payment_mode' => 'CASH',
                'payment_status' => 'paid',
                'status' => 'paid',
                'tax_label' => 'CGST/SGST',
                'subtotal' => 200,
                'tax_total' => 36,
                'grand_total' => 236,
                'paid_amount' => 236,
                'pending_amount' => 0,
                'deleted_at' => null,
            ],
            [
                'id' => 200,
                'business_id' => 1,
                'branch_id' => 1,
                'document_no' => 'INV-200',
                'document_date' => '2026-11-10',
                'customer_name' => 'November Customer',
                'customer_state' => 'Karnataka',
                'invoice_format' => 'professional',
                'payment_mode' => 'BANK_TRANSFER',
                'payment_status' => 'unpaid',
                'status' => 'sent',
                'tax_label' => 'IGST',
                'subtotal' => 100,
                'tax_total' => 18,
                'grand_total' => 118,
                'paid_amount' => 0,
                'pending_amount' => 118,
                'deleted_at' => null,
            ],
            [
                'id' => 300,
                'business_id' => 1,
                'branch_id' => 1,
                'document_no' => 'INV-DELETED',
                'document_date' => '2026-12-06',
                'customer_name' => 'Deleted Customer',
                'customer_state' => 'Tamil Nadu',
                'invoice_format' => 'domestic',
                'payment_mode' => 'UPI',
                'payment_status' => 'paid',
                'status' => 'paid',
                'tax_label' => 'CGST/SGST',
                'subtotal' => 100,
                'tax_total' => 18,
                'grand_total' => 118,
                'paid_amount' => 118,
                'pending_amount' => 0,
                'deleted_at' => '2026-12-07 00:00:00',
            ],
        ]);
        DB::table('invoice_items')->insert([
            [
                'id' => 1000,
                'invoice_id' => 100,
                'product_id' => 10,
                'item_name' => 'Domestic Product',
                'model_number' => 'DOM-1',
                'hsn_code' => '8471',
                'qty' => 2,
                'unit_name' => 'NOS',
                'price_type' => 'mrp',
                'product_type' => 'domestic',
                'mrp_snapshot' => 118,
                'purchase_price_snapshot' => 60,
                'rate' => 118,
                'unit_price' => 118,
                'discount_amount' => 0,
                'taxable_value' => 200,
                'tax_amount' => 36,
                'line_total' => 236,
            ],
            [
                'id' => 2000,
                'invoice_id' => 200,
                'product_id' => 20,
                'item_name' => 'Professional Product',
                'model_number' => 'PRO-1',
                'hsn_code' => '8471',
                'qty' => 1,
                'unit_name' => 'NOS',
                'price_type' => 'sales_price',
                'product_type' => 'professional',
                'mrp_snapshot' => 0,
                'purchase_price_snapshot' => 80,
                'rate' => 100,
                'unit_price' => 100,
                'discount_amount' => 0,
                'taxable_value' => 100,
                'tax_amount' => 18,
                'line_total' => 118,
            ],
            [
                'id' => 3000,
                'invoice_id' => 300,
                'product_id' => 10,
                'item_name' => 'Domestic Product',
                'model_number' => 'DOM-1',
                'hsn_code' => '8471',
                'qty' => 1,
                'unit_name' => 'NOS',
                'price_type' => 'mrp',
                'product_type' => 'domestic',
                'mrp_snapshot' => 118,
                'purchase_price_snapshot' => 60,
                'rate' => 118,
                'unit_price' => 118,
                'discount_amount' => 0,
                'taxable_value' => 100,
                'tax_amount' => 18,
                'line_total' => 118,
            ],
        ]);
        DB::table('invoice_payments')->insert([
            [
                'id' => 1,
                'business_id' => 1,
                'branch_id' => 1,
                'invoice_id' => 100,
                'payment_date' => '2026-12-05',
                'amount' => 236,
                'payment_mode' => 'UPI',
            ],
            [
                'id' => 2,
                'business_id' => 1,
                'branch_id' => 1,
                'invoice_id' => 300,
                'payment_date' => '2026-12-06',
                'amount' => 118,
                'payment_mode' => 'UPI',
            ],
        ]);
    }
}
