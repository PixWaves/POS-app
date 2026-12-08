<?php

namespace App\Http\Controllers\Admin;

use App\Exports\SalesReportExport;
use App\Http\Controllers\Controller;
use App\Models\AmcContract;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Services\AccountingService;
use App\Services\ProductPriceService;
use App\Support\InvoiceTaxSplit;
use App\Support\RoleBranchSupport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                'Final Collected',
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
                    number_format((float) ($invoice->grand_total ?? 0), 2, '.', ''),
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
        $fromDate = $request->filled('from_date')
            ? Carbon::parse($request->from_date)->startOfDay()
            : now()->startOfMonth()->startOfDay();
        $toDate = $request->filled('to_date')
            ? Carbon::parse($request->to_date)->endOfDay()
            : now()->endOfMonth()->endOfDay();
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
                COALESCE(SUM(grand_total), 0) as grand_total_amount,
                COALESCE(SUM(CASE WHEN UPPER(COALESCE(payment_mode, "")) = "CASH" THEN grand_total ELSE 0 END), 0) as cash_sales_amount,
                COALESCE(SUM(CASE WHEN UPPER(COALESCE(payment_mode, "")) = "CREDIT" THEN grand_total ELSE 0 END), 0) as credit_sales_amount,
                COALESCE(SUM(paid_amount), 0) as collected_amount,
                COALESCE(SUM(pending_amount), 0) as pending_amount,
                COALESCE(AVG(grand_total), 0) as average_invoice_value,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(payment_mode, "")) = "cash" THEN paid_amount ELSE 0 END), 0) as cash_collected_amount,
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(payment_mode, "")) <> "cash" AND COALESCE(payment_mode, "") <> "" THEN paid_amount ELSE 0 END), 0) as online_collected_amount
            ')
            ->first();

        $itemSummaryQuery = InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('products', 'products.id', '=', 'invoice_items.product_id');
        $this->applyInvoiceFilters($itemSummaryQuery, $request, $fromDate, $toDate, $businessId, 'invoices');

        $itemSummary = $itemSummaryQuery
            ->selectRaw('
                COALESCE(SUM(CASE WHEN LOWER(COALESCE(invoice_items.product_type, products.invoice_group, "")) = "domestic" THEN invoice_items.qty * COALESCE(NULLIF(invoice_items.mrp_snapshot, 0), products.mrp, invoice_items.rate, invoice_items.unit_price, 0) ELSE 0 END), 0) as total_mrp_amount,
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
        $paymentModeCollection = $paymentModeQuery
            ->select(
                DB::raw("COALESCE(NULLIF(payment_mode, ''), 'N/A') as payment_mode"),
                DB::raw('COUNT(*) as invoice_count'),
                DB::raw('COALESCE(SUM(grand_total), 0) as sales_amount'),
                DB::raw('COALESCE(SUM(paid_amount), 0) as collected_amount'),
                DB::raw('COALESCE(SUM(pending_amount), 0) as pending_amount')
            )
            ->groupBy('payment_mode')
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
            ->with(['branch', 'dealer', 'items'])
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
        }
        $paymentModes = $paymentModesQuery
            ->distinct()
            ->orderBy('payment_mode')
            ->pluck('payment_mode');

        $marketersQuery = Invoice::query()
            ->where('business_id', $businessId)
            ->whereNotNull('marketer_id')
            ->where('marketer_id', '!=', '');
        if ($isBranchRestricted && $activeBranchId) {
            $marketersQuery->where('branch_id', $activeBranchId);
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
            'paymentModeCollection' => $paymentModeCollection,
            'stateWiseCollection' => $stateWiseCollection,
            'branchWiseCollection' => $branchWiseCollection,
            'dealerWiseCollection' => $dealerWiseCollection,
            'marketerWiseCollection' => $marketerWiseCollection,
            'salesTable' => $salesTable,
            'states' => $states,
            'paymentModes' => $paymentModes,
            'marketers' => $marketers,
            'products' => $products,
            'branches' => $branches,
            'rolePrefix' => $this->rolePrefix(),
            'activeBranchId' => $activeBranchId,
            'isBranchRestricted' => $isBranchRestricted,
            'filters' => [
                'from_date' => $fromDate->toDateString(),
                'to_date' => $toDate->toDateString(),
                'payment_mode' => $request->input('payment_mode'),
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
            ],
        ];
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
            $query->where("{$table}.payment_mode", $request->payment_mode);
        }

        if ($request->filled('state')) {
            $query->where("{$table}.customer_state", $request->state);
        }

        if ($request->filled('payment_status')) {
            $query->where("{$table}.payment_status", $request->payment_status);
        }

        if ($request->filled('status')) {
            $query->where("{$table}.status", $request->status);
        }

        if ($request->filled('marketer_id')) {
            $query->where("{$table}.marketer_id", $request->marketer_id);
        }

        if ($request->filled('customer')) {
            $query->where("{$table}.customer_name", 'like', '%'.trim((string) $request->customer).'%');
        }

        if ($request->filled('invoice_type')) {
            $query->where("{$table}.invoice_format", $request->invoice_type);
        }

        $itemType = $request->input('item_type', $request->input('product_type'));
        if (in_array($itemType, ['domestic', 'professional'], true)) {
            $query->where("{$table}.invoice_format", $itemType);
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
                    ->orWhere("{$table}.lead_source", 'like', "%{$search}%");
            });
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
