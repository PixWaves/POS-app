<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\ProformaInvoice;
use App\Models\Quotation;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Default entry
     */
    public function index()
    {
        return $this->admin();
    }

    /**
     * Admin dashboard
     */
    public function admin()
    {
        $businessId = auth()->user()->business_id;

        $rolePrefix = auth()->user()->hasRole('Billing')
            ? 'billing'
            : (auth()->user()->hasRole('Sales')
                ? 'sales'
                : (auth()->user()->hasRole('Store Manager') ? 'store-manager' : 'admin'));

        $todayStart = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        $invoiceBase = Invoice::query()->where('business_id', $businessId);

        $dashboard = [
            'today_sales' => (clone $invoiceBase)
                ->whereDate('document_date', $todayStart)
                ->sum('grand_total'),

            'month_sales' => (clone $invoiceBase)
                ->whereDate('document_date', '>=', $monthStart)
                ->sum('grand_total'),

            'total_invoices' => (clone $invoiceBase)->count(),

            'paid_invoices' => (clone $invoiceBase)
                ->where('payment_status', 'PAID')
                ->count(),

            'partial_invoices' => (clone $invoiceBase)
                ->where('payment_status', 'PARTIAL')
                ->count(),

            'unpaid_invoices' => (clone $invoiceBase)
                ->where('payment_status', 'UNPAID')
                ->count(),

            'total_quotations' => Quotation::where('business_id', $businessId)->count(),
            'total_proforma' => ProformaInvoice::where('business_id', $businessId)->count(),

            'products_count' => Product::where('business_id', $businessId)->count(),
            'customers_count' => Customer::where('business_id', $businessId)->count(),

            'low_stock_count' => Product::where('business_id', $businessId)
                ->whereColumn('current_stock', '<=', 'reorder_level')
                ->where('current_stock', '>', 0)
                ->count(),

            'out_of_stock_count' => Product::where('business_id', $businessId)
                ->where('current_stock', '<=', 0)
                ->count(),

            'stock_value' => Product::where('business_id', $businessId)
                ->selectRaw('COALESCE(SUM(current_stock * purchase_price), 0) as total')
                ->value('total'),

            'pending_amount' => (clone $invoiceBase)
                ->selectRaw('COALESCE(SUM(grand_total - paid_amount), 0) as total')
                ->value('total'),

            'collected_amount' => (clone $invoiceBase)->sum('paid_amount'),

            'avg_order_value' => round((clone $invoiceBase)->avg('grand_total') ?? 0, 2),
        ];

        $monthlySales = (clone $invoiceBase)
            ->selectRaw("
                DATE_FORMAT(document_date, '%b') as label,
                MONTH(document_date) as month_no,
                COALESCE(SUM(grand_total), 0) as amount
            ")
            ->whereDate('document_date', '>=', now()->subMonths(11)->startOfMonth())
            ->groupBy('label', 'month_no')
            ->orderBy('month_no')
            ->get();

        $paymentModeSummaryRaw = (clone $invoiceBase)
            ->selectRaw("
                COALESCE(payment_mode, 'N/A') as payment_mode,
                COALESCE(SUM(paid_amount), 0) as amount
            ")
            ->groupBy('payment_mode')
            ->orderByDesc('amount')
            ->get();

        $paidTotal = max(1, (float) $paymentModeSummaryRaw->sum('amount'));

        $paymentModeSummary = $paymentModeSummaryRaw->map(function ($row) use ($paidTotal) {
            return [
                'payment_mode' => $row->payment_mode,
                'amount' => (float) $row->amount,
                'percentage' => round(((float) $row->amount / $paidTotal) * 100, 2),
            ];
        });

        $topProducts = InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('products', 'products.id', '=', 'invoice_items.product_id')
            ->where('invoices.business_id', $businessId)
            ->selectRaw("
                products.name,
                products.model_no,
                COALESCE(SUM(invoice_items.qty), 0) as qty_sold,
                COALESCE(SUM(invoice_items.line_total), 0) as sales_amount
            ")
            ->groupBy('products.name', 'products.model_no')
            ->orderByDesc('qty_sold')
            ->limit(10)
            ->get();

        $lowStockProducts = Product::query()
            ->where('business_id', $businessId)
            ->where(function ($q) {
                $q->whereColumn('current_stock', '<=', 'reorder_level')
                  ->orWhere('current_stock', '<=', 0);
            })
            ->orderBy('current_stock')
            ->limit(10)
            ->get(['id', 'name', 'model_no', 'current_stock', 'reorder_level']);

        $recentInvoices = (clone $invoiceBase)
            ->latest('document_date')
            ->limit(10)
            ->get([
                'id',
                'invoice_no',
                'document_date',
                'customer_name',
                'payment_mode',
                'payment_status',
                'grand_total',
                'paid_amount',
                'created_at'
            ]);

        $stateCollections = (clone $invoiceBase)
            ->selectRaw("
                COALESCE(customer_state, 'Unknown') as state,
                COUNT(*) as count,
                COALESCE(SUM(grand_total), 0) as amount
            ")
            ->groupBy('state')
            ->orderByDesc('amount')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'state' => $row->state,
                'count' => (int) $row->count,
                'amount' => (float) $row->amount,
            ]);

        return view('admin.dashboard', compact(
            'dashboard',
            'monthlySales',
            'paymentModeSummary',
            'topProducts',
            'lowStockProducts',
            'recentInvoices',
            'stateCollections',
            'rolePrefix'
        ));
    }
}
