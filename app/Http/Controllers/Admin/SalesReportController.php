<?php

namespace App\Http\Controllers\Admin;

use App\Exports\SalesReportExport;
use App\Http\Controllers\Controller;
use App\Models\AmcContract;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Product;
use App\Services\AccountingService;
use App\Services\ProductPriceService;
use App\Support\InvoiceTaxSplit;
use App\Support\RoleBranchSupport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    use RoleBranchSupport;

    public function __construct(
        protected AccountingService $accountingService,
    ) {}

    public function index(Request $request)
    {
        return view('admin.reports.sales', $this->reportData($request, true));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $data = $this->reportData($request, false);
        $rows = $data['salesTable'];

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Date',
                'Invoice No',
                'Branch',
                'Customer',
                'Customer Type',
                'Invoice Type',
                'Products',
                'Product Types',
                'Price Types',
                'State',
                'Payment Mode',
                'Credit Period Days',
                'Payment Status',
                'Invoice Status',
                'Gross Selling',
                'Discount',
                'Cash Discount',
                'Taxable Amount',
                'Tax Type',
                'Tax Collected',
                'Courier Charge',
                'Installation Charge',
                'Advance Applied',
                'Filtered Item Total',
                'Purchase Cost',
                'Profit Amount',
                'Profit %',
                'Grand Total',
                'Collected',
                'Pending',
            ]);

            foreach ($rows as $invoice) {
                fputcsv($handle, [
                    optional($invoice->document_date)->format('Y-m-d'),
                    $invoice->document_no,
                    optional($invoice->branch)->name ?: 'Unassigned',
                    $invoice->customer_name,
                    ucfirst((string) ($invoice->dealer?->party_type ?: 'customer')),
                    ucfirst((string) ($invoice->invoice_format ?: 'professional')),
                    $invoice->items->pluck('item_name')->filter()->unique()->implode(', '),
                    $invoice->items->pluck('product_type')->filter()->unique()->map(fn ($value) => ucfirst($value))->implode(', '),
                    $invoice->items->pluck('price_type')->filter()->unique()->map(fn ($value) => ProductPriceService::TYPES[$value] ?? $value)->implode(', '),
                    $invoice->customer_state,
                    $invoice->payment_mode,
                    strtoupper((string) $invoice->payment_mode) === 'CREDIT' ? (int) $invoice->credit_period_days : '',
                    $invoice->payment_status,
                    $invoice->status,
                    number_format((float) ($invoice->item_selling_total ?? $invoice->subtotal ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->item_discount_total ?? $invoice->discount_total ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->cash_discount ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->taxable_value_total ?? 0), 2, '.', ''),
                    InvoiceTaxSplit::split((float) ($invoice->tax_total ?? 0), $invoice->tax_label)['label'],
                    number_format((float) ($invoice->tax_total ?? $invoice->item_tax_collected_total ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->courier_charge ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->installation_charge ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->advance_applied_amount ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->item_final_collected_total ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->purchase_cost_total ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->profit_amount ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->profit_percent ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->grand_total ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->paid_amount ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->pending_amount ?? 0), 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, 'sales-report.csv');
    }

    public function exportPdf(Request $request)
    {
        $data = $this->reportData($request, false);

        $pdf = Pdf::loadView('admin.reports.sales-pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->download('sales-report.pdf');
    }

    public function exportExcel(Request $request)
    {
        $data = $this->reportData($request, false);

        return Excel::download(
            new SalesReportExport(collect($data['salesTable'])),
            'sales-report-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    protected function reportData(Request $request, bool $paginate = true): array
    {
        $businessId = $this->getBusinessId($request);
        [$fromDate, $toDate, $reportMonth] = $this->resolveDateRange($request);
        $activeBranchId = $this->activeBranchId($request);
        $isBranchRestricted = $this->branchRestrictedRole();

        $summaryQuery = Invoice::query();
        $this->applyInvoiceFilters($summaryQuery, $request, $fromDate, $toDate, $businessId);

        $summary = (clone $summaryQuery)
            ->selectRaw('
                COUNT(*) as total_invoices,
                COALESCE(SUM(subtotal), 0) as subtotal_amount,
                COALESCE(SUM(discount_total), 0) as discount_amount,
                COALESCE(SUM(cash_discount), 0) as cash_discount_amount,
                COALESCE(SUM(tax_total), 0) as tax_amount,
                COALESCE(SUM(additional_charges_tax), 0) as charges_tax_amount,
                COALESCE(SUM(CASE WHEN UPPER(REPLACE(COALESCE(tax_label, \'IGST\'), \' \', \'\')) IN (\'GST\', \'CGST/SGST\', \'CGST-SGST\') THEN tax_total ELSE 0 END), 0) as cgst_sgst_amount,
                COALESCE(SUM(CASE WHEN UPPER(REPLACE(COALESCE(tax_label, \'IGST\'), \' \', \'\')) NOT IN (\'GST\', \'CGST/SGST\', \'CGST-SGST\') THEN tax_total ELSE 0 END), 0) as igst_amount,
                COALESCE(SUM(courier_charge), 0) as courier_amount,
                COALESCE(SUM(freight_charge), 0) as freight_amount,
                COALESCE(SUM(packing_charge), 0) as packing_amount,
                COALESCE(SUM(installation_charge), 0) as installation_amount,
                COALESCE(SUM(transport_charge), 0) as transport_amount,
                COALESCE(SUM(wooden_packing_charge), 0) as wooden_packing_amount,
                COALESCE(SUM(advance_applied_amount), 0) as advance_applied_amount,
                COALESCE(SUM(grand_total), 0) as grand_total_amount,
                COALESCE(SUM(CASE WHEN UPPER(COALESCE(payment_mode, \'\')) = \'CASH\' THEN grand_total ELSE 0 END), 0) as cash_sales_amount,
                COALESCE(SUM(CASE WHEN UPPER(COALESCE(payment_mode, \'\')) = \'CREDIT\' THEN grand_total ELSE 0 END), 0) as credit_sales_amount,
                COALESCE(SUM(paid_amount), 0) as collected_amount,
                COALESCE(SUM(pending_amount), 0) as pending_amount,
                COALESCE(AVG(grand_total), 0) as average_invoice_value,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(payment_mode, \'\')) = \'cash\' THEN paid_amount ELSE 0 END), 0) as cash_collected_amount,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(payment_mode, \'\')) <> \'cash\' AND COALESCE(payment_mode, \'\') <> \'\' THEN paid_amount ELSE 0 END), 0) as online_collected_amount
            ')
            ->first();

        $itemSummaryQuery = InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('products', 'products.id', '=', 'invoice_items.product_id');
        $this->applyInvoiceFilters($itemSummaryQuery, $request, $fromDate, $toDate, $businessId, 'invoices');
        $this->applyItemFilters($itemSummaryQuery, $request);

        $itemSummary = $itemSummaryQuery
            ->selectRaw('
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(invoice_items.product_type, products.invoice_group, \'\')) = \'domestic\' THEN invoice_items.qty * COALESCE(NULLIF(invoice_items.mrp_snapshot, 0), products.mrp, invoice_items.rate, invoice_items.unit_price, 0) ELSE 0 END), 0) as total_mrp_amount,
                COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.unit_price, invoice_items.rate, 0)), 0) as total_selling_amount,
                COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.discount_amount, 0)), 0) as total_discount_amount,
                COALESCE(SUM(invoice_items.taxable_value), 0) as total_taxable_amount,
                COALESCE(SUM(invoice_items.tax_amount), 0) as total_tax_amount,
                COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.purchase_price_snapshot, products.purchase_price, 0)), 0) as total_purchase_cost,
                COALESCE(SUM(invoice_items.line_total), 0) as total_final_collected_amount,
                COALESCE(SUM(invoice_items.taxable_value - (invoice_items.qty * COALESCE(invoice_items.purchase_price_snapshot, products.purchase_price, 0))), 0) as total_profit_amount
            ')
            ->first();
        $itemSummary->total_tax_amount = (float) ($summary->tax_amount ?? 0);
        $itemSummary->total_igst_amount = (float) ($summary->igst_amount ?? 0);
        $itemSummary->total_cgst_amount = round(((float) ($summary->cgst_sgst_amount ?? 0)) / 2, 2);
        $itemSummary->total_sgst_amount = round(((float) ($summary->cgst_sgst_amount ?? 0)) - $itemSummary->total_cgst_amount, 2);
        $itemSummary->total_charges_amount = round(
            (float) ($summary->courier_amount ?? 0)
            + (float) ($summary->freight_amount ?? 0)
            + (float) ($summary->packing_amount ?? 0)
            + (float) ($summary->installation_amount ?? 0)
            + (float) ($summary->transport_amount ?? 0)
            + (float) ($summary->wooden_packing_amount ?? 0),
            2
        );
        $itemSummary->total_taxable_amount = round(
            (float) ($itemSummary->total_taxable_amount ?? 0) + $itemSummary->total_charges_amount,
            2
        );
        $itemSummary->total_profit_percent = (float) ($itemSummary->total_purchase_cost ?? 0) > 0
            ? round((((float) $itemSummary->total_profit_amount - (float) ($summary->cash_discount_amount ?? 0)) / (float) $itemSummary->total_purchase_cost) * 100, 2)
            : 0;
        $itemSummary->total_profit_amount = round(
            (float) $itemSummary->total_profit_amount - (float) ($summary->cash_discount_amount ?? 0),
            2,
        );

        $amcSummaryQuery = AmcContract::query()->where('business_id', $businessId);
        if ($isBranchRestricted && $activeBranchId) {
            $amcSummaryQuery->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $amcSummaryQuery->where('branch_id', (int) $request->branch_id);
        }
        $amcSummaryQuery->whereBetween('start_date', [$fromDate->toDateString(), $toDate->toDateString()]);
        $amcSummary = $amcSummaryQuery->selectRaw('
            COUNT(*) as total_subscriptions,
            COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as active_subscriptions,
            COALESCE(SUM(amount), 0) as total_amount
        ', ['active'])->first();

        $paymentModeQuery = Invoice::query();
        $this->applyInvoiceFilters($paymentModeQuery, $request, $fromDate, $toDate, $businessId);
        $invoicePaymentModeExpression = "COALESCE(NULLIF(UPPER(payment_mode), ''), 'N/A')";
        $paymentModeCollection = $paymentModeQuery
            ->select(
                DB::raw("{$invoicePaymentModeExpression} as payment_mode"),
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('COALESCE(SUM(grand_total), 0) as sales_amount'),
                DB::raw('COALESCE(SUM(paid_amount), 0) as collected_amount'),
                DB::raw('COALESCE(SUM(pending_amount), 0) as pending_amount')
            )
            ->groupByRaw($invoicePaymentModeExpression)
            ->orderByDesc('sales_amount')
            ->get();

        $paymentMethodCollection = $this->paymentMethodCollection(
            $request,
            $fromDate,
            $toDate,
            $businessId,
        );
        $summary->cash_collected_amount = (float) optional(
            $paymentMethodCollection->firstWhere('payment_mode', 'CASH')
        )->collected_amount;
        $summary->online_collected_amount = (float) $paymentMethodCollection
            ->where('payment_mode', '!=', 'CASH')
            ->sum('collected_amount');

        $monthExpression = $this->monthExpression('invoices.document_date');
        $monthItemTotalsQuery = InvoiceItem::query()
            ->join('invoices as month_report_invoices', 'month_report_invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('products as month_report_products', 'month_report_products.id', '=', 'invoice_items.product_id');
        $this->applyInvoiceFilters(
            $monthItemTotalsQuery,
            $request,
            $fromDate,
            $toDate,
            $businessId,
            'month_report_invoices',
        );
        $this->applyItemFilters($monthItemTotalsQuery, $request);
        $monthItemTotalsQuery
            ->selectRaw('invoice_items.invoice_id')
            ->selectRaw('COALESCE(SUM(invoice_items.taxable_value), 0) as taxable_amount')
            ->selectRaw('COALESCE(SUM(invoice_items.tax_amount), 0) as tax_amount')
            ->selectRaw('COALESCE(SUM(invoice_items.line_total), 0) as transaction_value')
            ->selectRaw('COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.purchase_price_snapshot, month_report_products.purchase_price, 0)), 0) as purchase_cost')
            ->groupBy('invoice_items.invoice_id');

        $hasItemFilters = $request->filled('product_id')
            || in_array(
                strtolower((string) $request->input('item_type', $request->input('product_type', ''))),
                ['domestic', 'professional'],
                true,
            );
        $transactionValueExpression = $hasItemFilters
            ? 'COALESCE(month_item_totals.transaction_value, 0)'
            : 'invoices.grand_total';
        $grossRevenueExpression = $hasItemFilters
            ? 'COALESCE(month_item_totals.taxable_amount, 0)'
            : '(invoices.grand_total - invoices.tax_total)';
        $taxAmountExpression = $hasItemFilters
            ? 'COALESCE(month_item_totals.tax_amount, 0)'
            : 'invoices.tax_total';

        $monthWiseQuery = Invoice::query()
            ->leftJoinSub(
                $monthItemTotalsQuery,
                'month_item_totals',
                fn ($join) => $join->on('month_item_totals.invoice_id', '=', 'invoices.id'),
            );
        $this->applyInvoiceFilters($monthWiseQuery, $request, $fromDate, $toDate, $businessId);
        $monthWiseCollection = $monthWiseQuery
            ->selectRaw("{$monthExpression} as month_key")
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw("COALESCE(SUM({$transactionValueExpression}), 0) as sales_amount")
            ->selectRaw("COALESCE(SUM({$grossRevenueExpression}), 0) as gross_revenue_amount")
            ->selectRaw("COALESCE(SUM({$taxAmountExpression}), 0) as tax_amount")
            ->selectRaw('COALESCE(SUM(month_item_totals.purchase_cost), 0) as purchase_cost')
            ->selectRaw("COALESCE(SUM({$grossRevenueExpression} - COALESCE(month_item_totals.purchase_cost, 0)), 0) as profit_amount")
            ->selectRaw('COALESCE(SUM(invoices.paid_amount), 0) as collected_amount')
            ->selectRaw('COALESCE(SUM(invoices.pending_amount), 0) as pending_amount')
            ->groupByRaw($monthExpression)
            ->orderBy('month_key')
            ->get()
            ->each(function ($row): void {
                $grossRevenue = (float) ($row->gross_revenue_amount ?? 0);
                $row->profit_percent = $grossRevenue !== 0.0
                    ? round(((float) $row->profit_amount / abs($grossRevenue)) * 100, 2)
                    : 0.0;
            });

        $tallySalesSummary = (object) [
            'invoice_count' => (int) $monthWiseCollection->sum('invoice_count'),
            'transaction_value' => round((float) $monthWiseCollection->sum('sales_amount'), 2),
            'gross_revenue' => round((float) $monthWiseCollection->sum('gross_revenue_amount'), 2),
            'tax_amount' => round((float) $monthWiseCollection->sum('tax_amount'), 2),
            'purchase_cost' => round((float) $monthWiseCollection->sum('purchase_cost'), 2),
            'gross_profit' => round((float) $monthWiseCollection->sum('profit_amount'), 2),
            'collected_amount' => round((float) $monthWiseCollection->sum('collected_amount'), 2),
            'pending_amount' => round((float) $monthWiseCollection->sum('pending_amount'), 2),
        ];
        $tallySalesSummary->gross_profit_percent = $tallySalesSummary->gross_revenue !== 0.0
            ? round(($tallySalesSummary->gross_profit / abs($tallySalesSummary->gross_revenue)) * 100, 2)
            : 0.0;

        $productNameExpression = "COALESCE(NULLIF(products.name, ''), NULLIF(invoice_items.item_name, ''), 'Manual Item')";
        $productTypeExpression = "LOWER(COALESCE(NULLIF(invoice_items.product_type, ''), NULLIF(products.invoice_group, ''), 'professional'))";
        $productWiseQuery = InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('products', 'products.id', '=', 'invoice_items.product_id');
        $this->applyInvoiceFilters($productWiseQuery, $request, $fromDate, $toDate, $businessId, 'invoices');
        $this->applyItemFilters($productWiseQuery, $request);
        $productWiseCollection = $productWiseQuery
            ->select('invoice_items.product_id')
            ->selectRaw("{$productNameExpression} as product_name")
            ->selectRaw('MAX(COALESCE(products.model_no, invoice_items.model_number)) as model_number')
            ->selectRaw('MAX(invoice_items.hsn_code) as hsn_code')
            ->selectRaw("{$productTypeExpression} as product_type")
            ->selectRaw('COUNT(DISTINCT invoice_items.invoice_id) as invoice_count')
            ->selectRaw('COALESCE(SUM(invoice_items.qty), 0) as quantity_sold')
            ->selectRaw('COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.unit_price, invoice_items.rate, 0)), 0) as gross_sales_amount')
            ->selectRaw('COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.discount_amount, 0)), 0) as discount_amount')
            ->selectRaw('COALESCE(SUM(invoice_items.taxable_value), 0) as taxable_amount')
            ->selectRaw('COALESCE(SUM(invoice_items.tax_amount), 0) as tax_amount')
            ->selectRaw('COALESCE(SUM(invoice_items.line_total), 0) as sales_amount')
            ->selectRaw('COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.purchase_price_snapshot, products.purchase_price, 0)), 0) as purchase_cost')
            ->selectRaw('COALESCE(SUM(invoice_items.taxable_value - (invoice_items.qty * COALESCE(invoice_items.purchase_price_snapshot, products.purchase_price, 0))), 0) as profit_amount')
            ->groupBy('invoice_items.product_id')
            ->groupByRaw($productNameExpression)
            ->groupByRaw($productTypeExpression)
            ->orderByDesc('sales_amount')
            ->get();

        $stateWiseQuery = Invoice::query();
        $this->applyInvoiceFilters($stateWiseQuery, $request, $fromDate, $toDate, $businessId);
        $stateWiseCollection = $stateWiseQuery
            ->select(
                DB::raw("COALESCE(NULLIF(customer_state, ''), 'N/A') as customer_state"),
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('COALESCE(SUM(grand_total), 0) as sales_amount'),
                DB::raw('COALESCE(SUM(paid_amount), 0) as collected_amount'),
                DB::raw('COALESCE(SUM(pending_amount), 0) as pending_amount')
            )
            ->groupBy('customer_state')
            ->orderByDesc('sales_amount')
            ->get();

        $branchWiseQuery = Invoice::query()
            ->leftJoin('branches', 'branches.id', '=', 'invoices.branch_id');
        $this->applyInvoiceFilters($branchWiseQuery, $request, $fromDate, $toDate, $businessId);
        $branchWiseCollection = $branchWiseQuery
            ->select(
                DB::raw("COALESCE(NULLIF(branches.name, ''), 'Unassigned') as branch_name"),
                'invoices.branch_id',
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('COALESCE(SUM(invoices.grand_total), 0) as sales_amount'),
                DB::raw('COALESCE(SUM(invoices.paid_amount), 0) as collected_amount'),
                DB::raw('COALESCE(SUM(invoices.pending_amount), 0) as pending_amount')
            )
            ->groupBy('invoices.branch_id', 'branches.name')
            ->orderByDesc('sales_amount')
            ->get();

        $dealerWiseQuery = Invoice::query()
            ->join('dealers', 'dealers.id', '=', 'invoices.dealer_id')
            ->leftJoin('branches', 'branches.id', '=', 'invoices.branch_id');
        $this->applyInvoiceFilters($dealerWiseQuery, $request, $fromDate, $toDate, $businessId);
        $dealerWiseCollection = $dealerWiseQuery
            ->whereNotNull('invoices.dealer_id')
            ->select(
                'invoices.dealer_id',
                'dealers.dealer_code',
                'dealers.business_name',
                DB::raw('COUNT(invoices.id) as invoice_count'),
                DB::raw('COALESCE(SUM(invoices.grand_total), 0) as sales_amount'),
                DB::raw('COALESCE(SUM(invoices.paid_amount), 0) as collected_amount'),
                DB::raw('COALESCE(SUM(invoices.pending_amount), 0) as pending_amount')
            )
            ->groupBy('invoices.dealer_id', 'dealers.dealer_code', 'dealers.business_name')
            ->orderByDesc('pending_amount')
            ->get();

        $marketerWiseQuery = Invoice::query();
        $this->applyInvoiceFilters($marketerWiseQuery, $request, $fromDate, $toDate, $businessId);
        $marketerWiseCollection = $marketerWiseQuery
            ->whereNotNull('marketer_id')
            ->where('marketer_id', '!=', '')
            ->select(
                DB::raw("COALESCE(NULLIF(marketer_id, ''), 'N/A') as marketer_id"),
                DB::raw("COALESCE(NULLIF(lead_source, ''), 'N/A') as lead_source"),
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('COALESCE(SUM(grand_total), 0) as sales_amount'),
                DB::raw('COALESCE(SUM(paid_amount), 0) as collected_amount'),
                DB::raw('COALESCE(SUM(pending_amount), 0) as pending_amount')
            )
            ->groupBy('marketer_id', 'lead_source')
            ->orderByDesc('sales_amount')
            ->get();

        $invoiceItemTotalsQuery = InvoiceItem::query()
            ->join('invoices as report_invoices', 'report_invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('products', 'products.id', '=', 'invoice_items.product_id');
        $this->applyInvoiceFilters($invoiceItemTotalsQuery, $request, $fromDate, $toDate, $businessId, 'report_invoices');
        $this->applyItemFilters($invoiceItemTotalsQuery, $request);
        $invoiceItemTotalsQuery
            ->selectRaw('invoice_items.invoice_id')
            ->selectRaw('COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.unit_price, invoice_items.rate, 0)), 0) as item_selling_total')
            ->selectRaw('COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.discount_amount, 0)), 0) as item_discount_total')
            ->selectRaw('COALESCE(SUM(invoice_items.taxable_value), 0) as taxable_value_total')
            ->selectRaw('COALESCE(SUM(invoice_items.qty * COALESCE(invoice_items.purchase_price_snapshot, products.purchase_price, 0)), 0) as purchase_cost_total')
            ->selectRaw('COALESCE(SUM(invoice_items.tax_amount), 0) as item_tax_collected_total')
            ->selectRaw('COALESCE(SUM(invoice_items.line_total), 0) as item_final_collected_total')
            ->selectRaw('COALESCE(SUM(invoice_items.taxable_value - (invoice_items.qty * COALESCE(invoice_items.purchase_price_snapshot, products.purchase_price, 0))), 0) as profit_amount')
            ->groupBy('invoice_items.invoice_id');

        $salesTableQuery = Invoice::query()
            ->select('invoices.*')
            ->with([
                'branch',
                'dealer',
                'items' => function ($query) use ($request): void {
                    $this->applyItemFilters($query, $request);
                },
            ])
            ->leftJoinSub($invoiceItemTotalsQuery, 'item_totals', fn ($join) => $join->on('item_totals.invoice_id', '=', 'invoices.id'))
            ->selectRaw('COALESCE(item_totals.item_selling_total, 0) as item_selling_total')
            ->selectRaw('COALESCE(item_totals.item_discount_total, 0) as item_discount_total')
            ->selectRaw('COALESCE(item_totals.taxable_value_total, 0) as taxable_value_total')
            ->selectRaw('COALESCE(item_totals.purchase_cost_total, 0) as purchase_cost_total')
            ->selectRaw('COALESCE(item_totals.item_tax_collected_total, 0) as item_tax_collected_total')
            ->selectRaw('COALESCE(item_totals.item_final_collected_total, 0) as item_final_collected_total')
            ->selectRaw('COALESCE(item_totals.profit_amount, 0) as profit_amount');
        $this->applyInvoiceFilters($salesTableQuery, $request, $fromDate, $toDate, $businessId);
        $salesTableQuery
            ->orderByDesc('document_date')
            ->orderByDesc('id');

        $salesTable = $paginate
            ? $salesTableQuery->paginate(20)->appends($request->query())
            : $salesTableQuery->get();

        $statementSummary = $this->accountingService->statementSummary($businessId, [
            'from_date' => $fromDate->format('Y-m-d'),
            'to_date' => $toDate->format('Y-m-d'),
            'branch_id' => $isBranchRestricted ? $activeBranchId : ($request->filled('branch_id') ? (int) $request->branch_id : null),
        ]);
        $tallyProfitAndLoss = $this->accountingService->tallyProfitAndLoss($statementSummary['profit_and_loss'] ?? []);

        $profitTransform = function ($invoice) {
            $purchaseCost = (float) ($invoice->purchase_cost_total ?? 0);
            $profitAmount = (float) ($invoice->profit_amount ?? 0) - (float) ($invoice->cash_discount ?? 0);
            $invoice->profit_amount = round($profitAmount, 2);
            $invoice->profit_percent = $purchaseCost > 0 ? round(($profitAmount / $purchaseCost) * 100, 2) : 0;
            $invoice->tax_split = InvoiceTaxSplit::split((float) ($invoice->tax_total ?? 0), $invoice->tax_label);
            $invoice->charges_total = $this->invoiceBilledChargesTotal($invoice);
            $invoice->taxable_value_total = round((float) ($invoice->taxable_value_total ?? 0) + $invoice->charges_total, 2);

            return $invoice;
        };

        if (method_exists($salesTable, 'getCollection')) {
            $salesTable->getCollection()->transform($profitTransform);
        } else {
            $salesTable->transform($profitTransform);
        }

        $statesQuery = Invoice::query()
            ->where('business_id', $businessId)
            ->whereNotNull('customer_state')
            ->where('customer_state', '!=', '');
        if ($isBranchRestricted && $activeBranchId) {
            $statesQuery->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $statesQuery->where('branch_id', (int) $request->branch_id);
        }
        $states = $statesQuery
            ->distinct()
            ->orderBy('customer_state')
            ->pluck('customer_state');

        $paymentModesQuery = Invoice::query()
            ->where('business_id', $businessId)
            ->whereNotNull('payment_mode')
            ->where('payment_mode', '!=', '');
        if ($isBranchRestricted && $activeBranchId) {
            $paymentModesQuery->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $paymentModesQuery->where('branch_id', (int) $request->branch_id);
        }
        $paymentModes = $paymentModesQuery
            ->distinct()
            ->orderBy('payment_mode')
            ->pluck('payment_mode')
            ->map(fn ($mode) => strtoupper((string) $mode))
            ->unique()
            ->sort()
            ->values();

        $collectionModes = InvoicePayment::query()
            ->where('business_id', $businessId)
            ->whereHas('invoice', fn ($query) => $query->where('business_id', $businessId))
            ->when($isBranchRestricted && $activeBranchId, fn ($query) => $query->where('branch_id', $activeBranchId))
            ->when(! $isBranchRestricted && $request->filled('branch_id'), fn ($query) => $query->where('branch_id', (int) $request->branch_id))
            ->whereNotNull('payment_mode')
            ->where('payment_mode', '!=', '')
            ->distinct()
            ->orderBy('payment_mode')
            ->pluck('payment_mode')
            ->map(fn ($mode) => strtoupper((string) $mode))
            ->merge($paymentModes->map(fn ($mode) => strtoupper((string) $mode)))
            ->reject(fn ($mode) => $mode === 'CREDIT' || $mode === '')
            ->unique()
            ->sort()
            ->values();

        $marketersQuery = Invoice::query()
            ->where('business_id', $businessId)
            ->whereNotNull('marketer_id')
            ->where('marketer_id', '!=', '');
        if ($isBranchRestricted && $activeBranchId) {
            $marketersQuery->where('branch_id', $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $marketersQuery->where('branch_id', (int) $request->branch_id);
        }
        $marketers = $marketersQuery
            ->distinct()
            ->orderBy('marketer_id')
            ->pluck('marketer_id');

        $products = Product::query()
            ->where('business_id', $businessId)
            ->when($isBranchRestricted && $activeBranchId, fn ($query) => $query->where('branch_id', $activeBranchId))
            ->when(! $isBranchRestricted && $request->filled('branch_id'), fn ($query) => $query->where('branch_id', (int) $request->branch_id))
            ->orderBy('name')
            ->get(['id', 'name', 'model_no']);

        $branchesQuery = Branch::query()
            ->where('business_id', $businessId)
            ->where('status', true)
            ->orderBy('name');
        if ($isBranchRestricted && $activeBranchId) {
            $branchesQuery->whereKey($activeBranchId);
        }
        $branches = $branchesQuery->get();

        return [
            'summary' => $summary,
            'itemSummary' => $itemSummary,
            'amcSummary' => $amcSummary,
            'statementSummary' => $statementSummary,
            'tallyProfitAndLoss' => $tallyProfitAndLoss,
            'tallySalesSummary' => $tallySalesSummary,
            'paymentModeCollection' => $paymentModeCollection,
            'paymentMethodCollection' => $paymentMethodCollection,
            'monthWiseCollection' => $monthWiseCollection,
            'productWiseCollection' => $productWiseCollection,
            'stateWiseCollection' => $stateWiseCollection,
            'branchWiseCollection' => $branchWiseCollection,
            'dealerWiseCollection' => $dealerWiseCollection,
            'marketerWiseCollection' => $marketerWiseCollection,
            'salesTable' => $salesTable,
            'states' => $states,
            'paymentModes' => $paymentModes,
            'collectionModes' => $collectionModes,
            'marketers' => $marketers,
            'products' => $products,
            'branches' => $branches,
            'rolePrefix' => $this->rolePrefix(),
            'activeBranchId' => $activeBranchId,
            'isBranchRestricted' => $isBranchRestricted,
            'filters' => [
                'from_date' => $fromDate->toDateString(),
                'to_date' => $toDate->toDateString(),
                'month' => $reportMonth,
                'payment_mode' => $request->input('payment_mode'),
                'collection_mode' => $request->input('collection_mode'),
                'state' => $request->input('state'),
                'payment_status' => $request->input('payment_status'),
                'status' => $request->input('status'),
                'marketer_id' => $request->input('marketer_id'),
                'customer' => $request->input('customer'),
                'customer_type' => $request->input('customer_type'),
                'invoice_type' => $request->input('invoice_type'),
                'product_id' => $request->input('product_id'),
                'item_type' => $request->input('item_type', $request->input('product_type')),
                'branch_id' => $isBranchRestricted ? $activeBranchId : $request->input('branch_id'),
                'search' => $request->input('search'),
                'report_view' => $request->input('report_view') === 'tally' ? 'tally' : 'standard',
            ],
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: ?string}
     */
    protected function resolveDateRange(Request $request): array
    {
        $validated = Validator::make($request->only(['from_date', 'to_date', 'month']), [
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'month' => ['nullable', 'date_format:Y-m'],
        ], [
            'to_date.after_or_equal' => 'The To Date must be on or after the From Date.',
        ])->validate();

        $reportMonth = $validated['month'] ?? null;
        if ($reportMonth) {
            $month = Carbon::createFromFormat('Y-m', $reportMonth);

            return [$month->copy()->startOfMonth(), $month->copy()->endOfMonth(), $reportMonth];
        }

        $fromDate = filled($validated['from_date'] ?? null)
            ? Carbon::createFromFormat('Y-m-d', $validated['from_date'])->startOfDay()
            : (filled($validated['to_date'] ?? null)
                ? Carbon::createFromFormat('Y-m-d', $validated['to_date'])->startOfMonth()
                : now()->startOfMonth()->startOfDay());
        $toDate = filled($validated['to_date'] ?? null)
            ? Carbon::createFromFormat('Y-m-d', $validated['to_date'])->endOfDay()
            : (filled($validated['from_date'] ?? null)
                ? Carbon::createFromFormat('Y-m-d', $validated['from_date'])->endOfMonth()
                : now()->endOfMonth()->endOfDay());

        return [$fromDate, $toDate, null];
    }

    protected function paymentMethodCollection(
        Request $request,
        Carbon $fromDate,
        Carbon $toDate,
        int $businessId,
    ): Collection {
        $modeExpression = "UPPER(COALESCE(NULLIF(invoice_payments.payment_mode, ''), 'OTHER'))";
        $paymentsQuery = InvoicePayment::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_payments.invoice_id')
            ->where('invoice_payments.business_id', $businessId);
        $this->applyInvoiceFilters($paymentsQuery, $request, $fromDate, $toDate, $businessId);
        if ($request->filled('collection_mode')) {
            $paymentsQuery->whereRaw(
                'UPPER(invoice_payments.payment_mode) = ?',
                [strtoupper(trim((string) $request->collection_mode))],
            );
        }

        $paymentRows = $paymentsQuery
            ->selectRaw("{$modeExpression} as payment_mode")
            ->selectRaw('COUNT(DISTINCT invoice_payments.invoice_id) as invoice_count')
            ->selectRaw('COUNT(invoice_payments.id) as payment_count')
            ->selectRaw('COALESCE(SUM(invoice_payments.amount), 0) as collected_amount')
            ->selectRaw('MAX(invoice_payments.payment_date) as last_payment_date')
            ->groupByRaw($modeExpression)
            ->get();

        // Older invoices can have paid_amount populated without a corresponding
        // invoice_payments row. Include those once, using their saved mode.
        $legacyModeExpression = "CASE WHEN UPPER(COALESCE(invoices.payment_mode, '')) IN ('', 'CREDIT') THEN 'UNSPECIFIED' ELSE UPPER(invoices.payment_mode) END";
        $legacyQuery = Invoice::query();
        $this->applyInvoiceFilters($legacyQuery, $request, $fromDate, $toDate, $businessId);
        $legacyRows = $legacyQuery
            ->where('invoices.paid_amount', '>', 0)
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('invoice_payments as report_payment_rows')
                    ->whereColumn('report_payment_rows.invoice_id', 'invoices.id');
            })
            ->when($request->filled('collection_mode'), function ($query) use ($request): void {
                $query->whereRaw(
                    'UPPER(invoices.payment_mode) = ?',
                    [strtoupper(trim((string) $request->collection_mode))],
                );
            })
            ->selectRaw("{$legacyModeExpression} as payment_mode")
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COUNT(*) as payment_count')
            ->selectRaw('COALESCE(SUM(invoices.paid_amount), 0) as collected_amount')
            ->selectRaw('MAX(invoices.document_date) as last_payment_date')
            ->groupByRaw($legacyModeExpression)
            ->get();

        return $paymentRows
            ->concat($legacyRows)
            ->groupBy('payment_mode')
            ->map(function (Collection $rows, string $mode): object {
                return (object) [
                    'payment_mode' => $mode,
                    'invoice_count' => (int) $rows->sum('invoice_count'),
                    'payment_count' => (int) $rows->sum('payment_count'),
                    'collected_amount' => round((float) $rows->sum('collected_amount'), 2),
                    'last_payment_date' => $rows->max('last_payment_date'),
                ];
            })
            ->sortByDesc('collected_amount')
            ->values();
    }

    protected function monthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "TO_CHAR({$column}, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }

    protected function invoiceBilledChargesTotal(object $invoice): float
    {
        return round(
            (float) ($invoice->courier_charge ?? 0)
            + (float) ($invoice->installation_charge ?? 0)
            + (float) ($invoice->transport_charge ?? 0)
            + (float) ($invoice->freight_charge ?? 0)
            + (float) ($invoice->packing_charge ?? 0)
            + (float) ($invoice->wooden_packing_charge ?? 0),
            2
        );
    }

    protected function applyInvoiceFilters($query, Request $request, Carbon $fromDate, Carbon $toDate, int $businessId, string $table = 'invoices'): void
    {
        $query
            ->where("{$table}.business_id", $businessId)
            ->whereNull("{$table}.deleted_at")
            ->whereBetween("{$table}.document_date", [
                $fromDate->toDateString(),
                $toDate->toDateString(),
            ]);

        $activeBranchId = $this->activeBranchId($request);

        if ($this->branchRestrictedRole() && $activeBranchId) {
            $query->where("{$table}.branch_id", $activeBranchId);
        } elseif ($request->filled('branch_id')) {
            $query->where("{$table}.branch_id", (int) $request->branch_id);
        }

        if ($request->filled('payment_mode')) {
            $query->whereRaw(
                "UPPER({$table}.payment_mode) = ?",
                [strtoupper(trim((string) $request->payment_mode))],
            );
        }

        if ($request->filled('collection_mode')) {
            $collectionMode = strtoupper(trim((string) $request->collection_mode));
            $query->where(function ($collectionQuery) use ($table, $collectionMode): void {
                $collectionQuery->whereExists(function ($paymentQuery) use ($table, $collectionMode): void {
                    $paymentQuery->selectRaw('1')
                        ->from('invoice_payments as sales_report_payments')
                        ->whereColumn('sales_report_payments.invoice_id', "{$table}.id")
                        ->whereRaw('UPPER(sales_report_payments.payment_mode) = ?', [$collectionMode]);
                })->orWhere(function ($legacyQuery) use ($table, $collectionMode): void {
                    $legacyQuery->where("{$table}.paid_amount", '>', 0)
                        ->whereRaw("UPPER({$table}.payment_mode) = ?", [$collectionMode])
                        ->whereNotExists(function ($paymentQuery) use ($table): void {
                            $paymentQuery->selectRaw('1')
                                ->from('invoice_payments as sales_report_existing_payments')
                                ->whereColumn('sales_report_existing_payments.invoice_id', "{$table}.id");
                        });
                });
            });
        }

        if ($request->filled('state')) {
            $query->where("{$table}.customer_state", $request->state);
        }

        if ($request->filled('payment_status')) {
            $query->whereRaw("LOWER({$table}.payment_status) = ?", [strtolower((string) $request->payment_status)]);
        }

        if ($request->filled('status')) {
            $query->whereRaw("LOWER({$table}.status) = ?", [strtolower((string) $request->status)]);
        }

        if ($request->filled('marketer_id')) {
            $query->where("{$table}.marketer_id", $request->marketer_id);
        }

        if ($request->filled('customer')) {
            $query->where("{$table}.customer_name", 'like', '%'.trim((string) $request->customer).'%');
        }

        if ($request->filled('invoice_type')) {
            $query->whereRaw("LOWER({$table}.invoice_format) = ?", [strtolower((string) $request->invoice_type)]);
        }

        $itemType = strtolower((string) $request->input('item_type', $request->input('product_type', '')));
        if (in_array($itemType, ['domestic', 'professional'], true)) {
            $query->whereExists(function ($itemQuery) use ($table, $itemType): void {
                $itemQuery->selectRaw('1')
                    ->from('invoice_items as sales_report_type_items')
                    ->whereColumn('sales_report_type_items.invoice_id', "{$table}.id")
                    ->whereRaw('LOWER(sales_report_type_items.product_type) = ?', [$itemType]);
            });
        }

        if ($request->filled('customer_type')) {
            $customerType = strtolower((string) $request->customer_type);

            if ($customerType === 'customer') {
                $query->whereNull("{$table}.dealer_id");
            } else {
                $query->whereExists(function ($dealerQuery) use ($table, $customerType) {
                    $dealerQuery->selectRaw('1')
                        ->from('dealers as sales_report_dealers')
                        ->whereColumn('sales_report_dealers.id', "{$table}.dealer_id")
                        ->where('sales_report_dealers.party_type', $customerType);
                });
            }
        }

        if ($request->filled('product_id')) {
            $query->whereExists(function ($itemQuery) use ($request, $table) {
                $itemQuery->selectRaw('1')
                    ->from('invoice_items as sales_report_items')
                    ->whereColumn('sales_report_items.invoice_id', "{$table}.id")
                    ->where('sales_report_items.product_id', (int) $request->product_id);
            });
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($nested) use ($search, $table) {
                $nested->where("{$table}.document_no", 'like', "%{$search}%")
                    ->orWhere("{$table}.customer_name", 'like', "%{$search}%")
                    ->orWhere("{$table}.customer_phone", 'like', "%{$search}%")
                    ->orWhere("{$table}.customer_email", 'like', "%{$search}%")
                    ->orWhere("{$table}.marketer_id", 'like', "%{$search}%")
                    ->orWhere("{$table}.lead_source", 'like', "%{$search}%")
                    ->orWhereExists(function ($itemQuery) use ($search, $table): void {
                        $itemQuery->selectRaw('1')
                            ->from('invoice_items as sales_report_search_items')
                            ->whereColumn('sales_report_search_items.invoice_id', "{$table}.id")
                            ->where(function ($searchQuery) use ($search): void {
                                $searchQuery->where('sales_report_search_items.item_name', 'like', "%{$search}%")
                                    ->orWhere('sales_report_search_items.model_number', 'like', "%{$search}%")
                                    ->orWhere('sales_report_search_items.hsn_code', 'like', "%{$search}%");
                            });
                    });
            });
        }
    }

    protected function applyItemFilters($query, Request $request): void
    {
        if ($request->filled('product_id')) {
            $query->where('invoice_items.product_id', (int) $request->product_id);
        }

        $itemType = strtolower((string) $request->input('item_type', $request->input('product_type', '')));
        if (in_array($itemType, ['domestic', 'professional'], true)) {
            $query->whereRaw('LOWER(invoice_items.product_type) = ?', [$itemType]);
        }
    }

    protected function getBusinessId(Request $request): int
    {
        if ($request->session()->has('business_id')) {
            return (int) $request->session()->get('business_id');
        }

        if (auth()->check() && ! empty(auth()->user()->business_id)) {
            return (int) auth()->user()->business_id;
        }

        abort(403, 'Business context not found.');
    }
}
