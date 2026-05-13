<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Support\RoleBranchSupport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    use RoleBranchSupport;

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
                'State',
                'Payment Mode',
                'Payment Status',
                'Invoice Status',
                'Selling Price',
                'Discount',
                'Taxable Amount',
                'Tax Amount',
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
                    $invoice->customer_state,
                    $invoice->payment_mode,
                    $invoice->payment_status,
                    $invoice->status,
                    number_format((float) ($invoice->item_selling_total ?? $invoice->subtotal ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->item_discount_total ?? $invoice->discount_total ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->taxable_value_total ?? 0), 2, '.', ''),
                    number_format((float) ($invoice->tax_total ?? 0), 2, '.', ''),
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
                COALESCE(SUM(tax_total), 0) as tax_amount,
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
                COALESCE(SUM(invoice_items.qty * COALESCE(products.mrp, invoice_items.rate, invoice_items.unit_price, 0)), 0) as total_mrp_amount,
                COALESCE(SUM(COALESCE(invoice_items.amount, invoice_items.qty * COALESCE(invoice_items.rate, invoice_items.unit_price, 0))), 0) as total_selling_amount,
                COALESCE(SUM(invoice_items.discount_amount), 0) as total_discount_amount,
                COALESCE(SUM(COALESCE(invoice_items.taxable_value, COALESCE(invoice_items.amount, invoice_items.qty * COALESCE(invoice_items.rate, invoice_items.unit_price, 0)) - invoice_items.discount_amount)), 0) as total_taxable_amount,
                COALESCE(SUM(invoice_items.tax_amount), 0) as total_tax_amount
            ')
            ->first();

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

        $salesTableQuery = Invoice::query()
            ->with('branch')
            ->withSum('items as taxable_value_total', 'taxable_value')
            ->withSum('items as item_discount_total', 'discount_amount')
            ->withSum('items as item_selling_total', 'amount');
        $this->applyInvoiceFilters($salesTableQuery, $request, $fromDate, $toDate, $businessId);
        $salesTableQuery
            ->orderByDesc('document_date')
            ->orderByDesc('id');

        $salesTable = $paginate
            ? $salesTableQuery->paginate(20)->appends($request->query())
            : $salesTableQuery->get();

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
            'paymentModeCollection' => $paymentModeCollection,
            'stateWiseCollection' => $stateWiseCollection,
            'branchWiseCollection' => $branchWiseCollection,
            'dealerWiseCollection' => $dealerWiseCollection,
            'salesTable' => $salesTable,
            'states' => $states,
            'paymentModes' => $paymentModes,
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
                'branch_id' => $isBranchRestricted ? $activeBranchId : $request->input('branch_id'),
                'search' => $request->input('search'),
            ],
        ];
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

        if ($request->filled('search')) {
            $search = trim((string) $request->search);

            $query->where(function ($nested) use ($search, $table) {
                $nested->where("{$table}.document_no", 'like', "%{$search}%")
                    ->orWhere("{$table}.customer_name", 'like', "%{$search}%")
                    ->orWhere("{$table}.customer_phone", 'like', "%{$search}%")
                    ->orWhere("{$table}.customer_email", 'like', "%{$search}%");
            });
        }
    }

    protected function getBusinessId(Request $request): int
    {
        if ($request->session()->has('business_id')) {
            return (int) $request->session()->get('business_id');
        }

        if (auth()->check() && !empty(auth()->user()->business_id)) {
            return (int) auth()->user()->business_id;
        }

        abort(403, 'Business context not found.');
    }
}
