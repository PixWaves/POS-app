<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AmcContract;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\Product;
use App\Models\ProformaInvoice;
use App\Models\Quotation;
use App\Support\VoucherFinanceSupport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    use VoucherFinanceSupport;

    protected function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }

    public function index(Request $request)
    {
        return $this->admin($request);
    }

    public function superAdmin()
    {
        $dashboard = [
            'businesses_count' => Business::count(),
            'active_businesses_count' => Business::where('status', 1)->count(),
            'inactive_businesses_count' => Business::where('status', 0)->count(),
            'users_count' => \App\Models\User::count(),
            'branches_count' => Branch::count(),
        ];

        $recentBusinesses = Business::latest('id')->limit(10)->get();

        return view('super-admin.dashboard', compact('dashboard', 'recentBusinesses'));
    }

    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Auditor')) {
            return 'auditor';
        }

        if ($user->hasRole('Billing')) {
            return 'billing';
        }

        if ($user->hasRole('Sales')) {
            return 'sales';
        }

        if ($user->hasRole('Store Manager')) {
            return 'store-manager';
        }

        if ($user->hasRole('Directors')) {
            return 'directors';
        }

        if ($user->hasRole('Accounts')) {
            return 'accounts';
        }

        if ($user->hasRole('CRM')) {
            return 'crm';
        }

        if ($user->hasRole('Delivery')) {
            return 'delivery';
        }

        return 'admin';
    }

    protected function dashboardView(): string
    {
        $prefix = $this->rolePrefix();

        return match ($prefix) {
            'auditor' => 'auditor.dashboard',
            'billing' => 'billing.dashboard',
            'sales' => 'sales.dashboard',
            'store-manager' => 'store-manager.dashboard',
            'directors' => 'directors.dashboard',
            'accounts' => 'accounts.dashboard',
            'crm' => 'crm.dashboard',
            'delivery' => 'delivery.dashboard',
            default => 'admin.dashboard',
        };
    }

    protected function activeBranchId(Request $request): ?int
    {
        if ($request->route('branch')) {
            $branch = $request->route('branch');
            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        $user = auth()->user();

        if ($user) {
            return $user->preferredBranchId(session()->has('active_branch_id') ? (int) session('active_branch_id') : null);
        }

        return Branch::where('business_id', auth()->user()?->business_id)
            ->where('status', true)
            ->orderBy('id')
            ->value('id');
    }

    protected function branchRestricted(): bool
    {
        return auth()->user()->hasAnyRole([
            'Store Manager',
            'Billing',
            'Sales',
            'CRM',
            'Delivery',
        ]);
    }

    protected function paymentCollectionSummary(int $businessId, ?int $branchId = null): array
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $paymentsForDate = function (Carbon $date) use ($businessId, $branchId) {
            return InvoicePayment::query()
                ->where('business_id', $businessId)
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->whereDate('payment_date', $date)
                ->get(['amount', 'payment_mode']);
        };

        $sumByType = function ($payments, string $type): float {
            return round((float) $payments
                ->filter(fn ($payment) => $this->invoicePaymentTypeFromMode($payment->payment_mode) === $type)
                ->sum('amount'), 2);
        };

        $todayPayments = $paymentsForDate($today);
        $yesterdayPayments = $paymentsForDate($yesterday);
        $balances = $this->paymentBalanceSnapshot($branchId);

        return [
            'today_cash_collected' => $sumByType($todayPayments, 'cash'),
            'today_online_collected' => round($sumByType($todayPayments, 'bank') + $sumByType($todayPayments, 'upi'), 2),
            'today_total_collected' => round((float) $todayPayments->sum('amount'), 2),
            'yesterday_cash_collected' => $sumByType($yesterdayPayments, 'cash'),
            'yesterday_online_collected' => round($sumByType($yesterdayPayments, 'bank') + $sumByType($yesterdayPayments, 'upi'), 2),
            'current_cash_balance' => $balances['current_cash_balance'] ?? 0,
            'current_online_balance' => $balances['current_online_balance'] ?? 0,
            'current_total_balance' => $balances['current_total_balance'] ?? 0,
        ];
    }

    public function admin(Request $request)
    {
        $businessId = auth()->user()->business_id;
        $rolePrefix = $this->rolePrefix();
        $activeBranchId = $this->activeBranchId($request);

        $todayStart = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        $invoiceBase = Invoice::query()->where('business_id', $businessId);
        $quotationBase = Quotation::query()->where('business_id', $businessId);
        $proformaBase = ProformaInvoice::query()->where('business_id', $businessId);
        $customerBase = Customer::query()->where('business_id', $businessId);
        $productBase = Product::query()->where('business_id', $businessId);
        $stockBase = Product::query()->where('business_id', $businessId);

        if ($this->branchRestricted() && $activeBranchId) {
            $invoiceBase->where('branch_id', $activeBranchId);
            $quotationBase->where('branch_id', $activeBranchId);
            $proformaBase->where('branch_id', $activeBranchId);

            if (Schema::hasColumn('customers', 'branch_id')) {
                $customerBase->where('branch_id', $activeBranchId);
            }

            $stockBase->where('branch_id', $activeBranchId);
        }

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

            'total_quotations' => (clone $quotationBase)->count(),
            'total_proforma' => (clone $proformaBase)->count(),

            'products_count' => (clone $productBase)->count(),
            'customers_count' => (clone $customerBase)->count(),

            'low_stock_count' => Product::query()
                ->where('business_id', $businessId)
                ->when(
                    $this->branchRestricted() && $activeBranchId,
                    fn ($q) => $q->where('branch_id', $activeBranchId)
                )
                ->where('current_stock', '>', 0)
                ->where(function ($q) {
                    $q->whereColumn('current_stock', '<=', 'reorder_level')
                        ->orWhere('current_stock', '<=', 3);
                })
                ->count(),

            'out_of_stock_count' => Product::query()
                ->where('business_id', $businessId)
                ->when(
                    $this->branchRestricted() && $activeBranchId,
                    fn ($q) => $q->where('branch_id', $activeBranchId)
                )
                ->where('current_stock', '<=', 0)
                ->count(),

            'stock_value' => (clone $stockBase)
                ->selectRaw('COALESCE(SUM(current_stock * purchase_price), 0) as total')
                ->value('total'),

            'pending_amount' => (clone $invoiceBase)
                ->selectRaw('COALESCE(SUM(grand_total - paid_amount), 0) as total')
                ->value('total'),

            'collected_amount' => (clone $invoiceBase)->sum('paid_amount'),

            'avg_order_value' => round((clone $invoiceBase)->avg('grand_total') ?? 0, 2),
        ];

        $amcBase = AmcContract::query()->where('business_id', $businessId);
        if ($this->branchRestricted() && $activeBranchId) {
            $amcBase->where('branch_id', $activeBranchId);
        }
        $dashboard['amc_total_count'] = (clone $amcBase)->count();
        $dashboard['amc_active_count'] = (clone $amcBase)->where('status', 'active')->count();
        $dashboard['amc_amount_total'] = (float) (clone $amcBase)->sum('amount');
        $dashboard['amc_active_amount'] = (float) (clone $amcBase)->where('status', 'active')->sum('amount');
        $dashboard['amc_due_soon_count'] = (clone $amcBase)
            ->where('status', 'active')
            ->whereBetween('end_date', [Carbon::today(), Carbon::today()->addDays(30)])
            ->count();

        $dashboard = array_merge(
            $dashboard,
            $this->paymentCollectionSummary(
                $businessId,
                $this->branchRestricted() && $activeBranchId ? (int) $activeBranchId : null,
            ),
        );

        if ($rolePrefix === 'billing') {
            $dashboard['collected_amount'] = $dashboard['today_cash_collected'] ?? 0;
        }

        $monthlySales = (clone $invoiceBase)
            ->selectRaw("DATE_FORMAT(document_date, '%Y-%m') as month_key, COALESCE(SUM(grand_total), 0) as amount")
            ->whereDate('document_date', '>=', Carbon::now()->subMonths(11)->startOfMonth())
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->get()
            ->map(fn ($row) => [
                'month' => $row->month_key,
                'amount' => (float) $row->amount,
            ]);

        $paymentModeSummary = (clone $invoiceBase)
            ->selectRaw('COALESCE(payment_mode, "UNKNOWN") as payment_mode, COUNT(*) as count, COALESCE(SUM(paid_amount), 0) as amount')
            ->groupBy('payment_mode')
            ->orderByDesc('amount')
            ->get()
            ->when($rolePrefix === 'billing', fn ($rows) => $rows->filter(
                fn ($row) => strtoupper((string) $row->payment_mode) === 'CASH'
            )->values())
            ->map(fn ($row) => [
                'payment_mode' => $row->payment_mode,
                'count' => (int) $row->count,
                'amount' => (float) $row->amount,
            ]);

        $topProducts = InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('products', 'products.id', '=', 'invoice_items.product_id')
            ->where('invoices.business_id', $businessId)
            ->when($this->branchRestricted() && $activeBranchId, function ($q) use ($activeBranchId) {
                $q->where('invoices.branch_id', $activeBranchId);
            })
            ->selectRaw("
                COALESCE(invoice_items.product_id, 0) as grouped_product_id,
                MAX(COALESCE(products.name, invoice_items.item_name)) as name,
                MAX(COALESCE(products.model_no, invoice_items.model_number)) as model_no,
                SUM(invoice_items.qty) as qty_sold,
                SUM(invoice_items.line_total) as sales_amount
            ")
            ->groupByRaw("COALESCE(invoice_items.product_id, 0)")
            ->orderByDesc('qty_sold')
            ->limit(10)
            ->get();

        $lowStockProducts = Product::query()
            ->leftJoin('branches', 'branches.id', '=', 'products.branch_id')
            ->where('products.business_id', $businessId)
            ->when(
                $this->branchRestricted() && $activeBranchId,
                fn ($q) => $q->where('products.branch_id', $activeBranchId)
            )
            ->where(function ($q) {
                $q->where('products.current_stock', '<=', 0)
                    ->orWhere(function ($nested) {
                        $nested->where('products.current_stock', '>', 0)
                            ->where(function ($lowStock) {
                                $lowStock->whereColumn('products.current_stock', '<=', 'products.reorder_level')
                                    ->orWhere('products.current_stock', '<=', 3);
                            });
                    });
            })
            ->orderBy('products.current_stock')
            ->limit(10)
            ->get([
                'products.id',
                'products.name',
                'products.model_no',
                DB::raw("COALESCE(branches.name, '-') as branch_name"),
                'products.current_stock',
                'products.reorder_level as reorder_level',
            ]);

        $recentInvoices = (clone $invoiceBase)
            ->latest('document_date')
            ->limit(10)
            ->get([
                'id',
                'branch_id',
                'document_no',
                'document_date',
                'customer_name',
                'payment_mode',
                'payment_status',
                'grand_total',
                'paid_amount',
                'created_at',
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

        $repeatMonthlyCustomers = Invoice::query()
            ->where('invoices.business_id', $businessId)
            ->when($this->branchRestricted() && $activeBranchId, fn ($q) => $q->where('invoices.branch_id', $activeBranchId))
            ->leftJoin('customers', 'customers.id', '=', 'invoices.customer_id')
            ->whereDate('invoices.document_date', '>=', $monthStart)
            ->whereNotNull('invoices.customer_id')
            ->selectRaw('
                invoices.customer_id,
                COALESCE(customers.name, MAX(invoices.customer_name)) as name,
                COUNT(*) as invoice_count,
                COALESCE(SUM(invoices.grand_total), 0) as purchase_amount,
                MAX(invoices.document_date) as last_purchase_date
            ')
            ->groupBy('invoices.customer_id', 'customers.name')
            ->having('invoice_count', '>=', 2)
            ->orderByDesc('invoice_count')
            ->orderByDesc('purchase_amount')
            ->limit(5)
            ->get();

        $repeatMonthlyDealers = Invoice::query()
            ->where('invoices.business_id', $businessId)
            ->when($this->branchRestricted() && $activeBranchId, fn ($q) => $q->where('invoices.branch_id', $activeBranchId))
            ->leftJoin('dealers', 'dealers.id', '=', 'invoices.dealer_id')
            ->whereDate('invoices.document_date', '>=', $monthStart)
            ->whereNotNull('invoices.dealer_id')
            ->selectRaw('
                invoices.dealer_id,
                COALESCE(dealers.business_name, MAX(invoices.customer_name)) as name,
                COUNT(*) as invoice_count,
                COALESCE(SUM(invoices.grand_total), 0) as purchase_amount,
                MAX(invoices.document_date) as last_purchase_date
            ')
            ->groupBy('invoices.dealer_id', 'dealers.business_name')
            ->having('invoice_count', '>=', 2)
            ->orderByDesc('invoice_count')
            ->orderByDesc('purchase_amount')
            ->limit(5)
            ->get();

        $branches = Branch::where('business_id', $businessId)
            ->where('status', true)
            ->orderBy('city')
            ->orderBy('branch_type')
            ->get();

        return view($this->dashboardView(), compact(
            'dashboard',
            'monthlySales',
            'paymentModeSummary',
            'topProducts',
            'lowStockProducts',
            'recentInvoices',
            'stateCollections',
            'repeatMonthlyCustomers',
            'repeatMonthlyDealers',
            'rolePrefix',
            'branches',
            'activeBranchId'
        ));
    }
}
