<?php

namespace App\Http\Controllers\Admin;

use App\Exports\MarketingSalesReportExport;
use App\Http\Controllers\Controller;
use App\Models\Dealer;
use App\Models\Invoice;
use App\Models\MarketingPerson;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class MarketingSalesReportController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.reports.marketing-sales', $this->data($request, true));
    }

    public function exportExcel(Request $request)
    {
        $data = $this->data($request, false);

        return Excel::download(
            new MarketingSalesReportExport($data['rows']),
            'marketing-sales-report-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    public function exportCsv(Request $request)
    {
        $data = $this->data($request, false);

        return Excel::download(
            new MarketingSalesReportExport($data['rows']),
            'marketing-sales-report-'.now()->format('Y-m-d').'.csv',
            ExcelWriter::CSV,
        );
    }

    public function exportPdf(Request $request)
    {
        $data = $this->data($request, false);

        return Pdf::loadView('admin.reports.marketing-sales-print', $data)
            ->setPaper('a4', 'landscape')
            ->download('marketing-sales-report-'.now()->format('Y-m-d').'.pdf');
    }

    public function print(Request $request)
    {
        return view('admin.reports.marketing-sales-print', $this->data($request, false));
    }

    private function data(Request $request, bool $paginate): array
    {
        [$from, $to] = $this->dateRange($request);
        $filtered = $this->filteredInvoices($request, $from, $to);
        $cancelledSql = "LOWER(COALESCE(invoices.status, '')) IN ('cancelled', 'canceled', 'returned')";

        $summary = (clone $filtered)
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw("COUNT(DISTINCT COALESCE(CAST(invoices.customer_id AS CHAR), NULLIF(invoices.customer_name, ''))) as customer_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN 0 ELSE invoices.grand_total END), 0) as total_sales")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN 0 ELSE invoices.paid_amount END), 0) as total_collection")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN 0 ELSE invoices.pending_amount END), 0) as outstanding_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} OR LOWER(COALESCE(invoices.invoice_format, 'professional')) <> 'domestic' THEN 0 ELSE invoices.grand_total END), 0) as domestic_sales")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} OR LOWER(COALESCE(invoices.invoice_format, 'professional')) <> 'professional' THEN 0 ELSE invoices.grand_total END), 0) as professional_sales")
            ->first();

        $nameExpression = "COALESCE(NULLIF(marketing_people.name, ''), NULLIF(invoices.marketing_person_name, ''), NULLIF(invoices.marketer_id, ''), 'Unassigned')";
        $reportQuery = (clone $filtered)
            ->leftJoin('marketing_people', 'marketing_people.id', '=', 'invoices.marketing_person_id')
            ->selectRaw("{$nameExpression} as marketing_person_name")
            ->selectRaw("COALESCE(NULLIF(marketing_people.employee_id, ''), NULLIF(invoices.marketer_id, ''), '') as employee_id")
            ->selectRaw("COALESCE(marketing_people.team, '') as team")
            ->selectRaw('COUNT(invoices.id) as invoice_count')
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN 0 ELSE invoices.grand_total END), 0) as total_sales")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN 0 ELSE CASE WHEN invoices.subtotal - invoices.discount_total > 0 THEN invoices.subtotal - invoices.discount_total ELSE 0 END END), 0) as taxable_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN 0 ELSE invoices.tax_total END), 0) as tax_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN 0 ELSE invoices.discount_total END), 0) as discount_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN 0 ELSE invoices.paid_amount END), 0) as paid_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN 0 ELSE invoices.pending_amount END), 0) as balance_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} THEN invoices.grand_total ELSE 0 END), 0) as cancelled_returned_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} OR LOWER(COALESCE(invoices.invoice_format, 'professional')) <> 'domestic' THEN 0 ELSE invoices.grand_total END), 0) as domestic_sales")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelledSql} OR LOWER(COALESCE(invoices.invoice_format, 'professional')) <> 'professional' THEN 0 ELSE invoices.grand_total END), 0) as professional_sales")
            ->groupBy([
                'marketing_people.id',
                'marketing_people.name',
                'marketing_people.employee_id',
                'marketing_people.team',
                'invoices.marketing_person_name',
                'invoices.marketer_id',
            ])
            ->orderByDesc('total_sales');

        $rows = $paginate
            ? $reportQuery->paginate(20)->withQueryString()
            : $reportQuery->get();

        $people = MarketingPerson::query()
            ->where('business_id', $this->businessId())
            ->orderByDesc('status')
            ->orderBy('name')
            ->get(['id', 'name', 'employee_id', 'team', 'status']);
        $teams = MarketingPerson::query()
            ->where('business_id', $this->businessId())
            ->whereNotNull('team')
            ->where('team', '!=', '')
            ->distinct()
            ->orderBy('team')
            ->pluck('team');
        $dealers = Dealer::query()
            ->where('business_id', $this->businessId())
            ->whereIn('party_type', ['dealer', 'reseller'])
            ->orderBy('business_name')
            ->get(['id', 'dealer_code', 'business_name', 'party_type']);

        return compact('rows', 'summary', 'people', 'teams', 'dealers') + [
            'filters' => [
                'from_date' => $from->toDateString(),
                'to_date' => $to->toDateString(),
                'marketing_person_id' => $request->input('marketing_person_id'),
                'team' => $request->input('team'),
                'customer' => $request->input('customer'),
                'invoice_status' => $request->input('invoice_status'),
                'payment_status' => $request->input('payment_status'),
                'dealer_id' => $request->input('dealer_id'),
                'item_type' => $request->input('item_type'),
            ],
        ];
    }

    private function filteredInvoices(Request $request, Carbon $from, Carbon $to): Builder
    {
        return Invoice::query()
            ->where('invoices.business_id', $this->businessId())
            ->whereBetween('invoices.document_date', [$from->toDateString(), $to->toDateString()])
            ->when($request->filled('marketing_person_id'), fn ($query) => $query->where('invoices.marketing_person_id', (int) $request->marketing_person_id))
            ->when($request->filled('team'), fn ($query) => $query->whereExists(function ($personQuery) use ($request) {
                $personQuery->selectRaw('1')
                    ->from('marketing_people as report_person')
                    ->whereColumn('report_person.id', 'invoices.marketing_person_id')
                    ->where('report_person.team', $request->team);
            }))
            ->when($request->filled('customer'), function ($query) use ($request) {
                $search = trim((string) $request->customer);
                $query->where(function ($nested) use ($search) {
                    $nested->where('invoices.customer_name', 'like', "%{$search}%")
                        ->orWhere('invoices.customer_phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('invoice_status'), fn ($query) => $query->where('invoices.status', $request->invoice_status))
            ->when($request->filled('payment_status'), fn ($query) => $query->where('invoices.payment_status', $request->payment_status))
            ->when($request->filled('dealer_id'), fn ($query) => $query->where('invoices.dealer_id', (int) $request->dealer_id))
            ->when(in_array($request->input('item_type'), ['domestic', 'professional'], true), fn ($query) => $query->where('invoices.invoice_format', $request->item_type));
    }

    private function dateRange(Request $request): array
    {
        $from = $request->filled('from_date') ? Carbon::parse($request->from_date)->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to_date') ? Carbon::parse($request->to_date)->endOfDay() : now()->endOfMonth();

        return [$from, $to];
    }

    private function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }
}
