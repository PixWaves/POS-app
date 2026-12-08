<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DealerSalesReportExport;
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

class DealerSalesReportController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.reports.dealer-sales', $this->data($request, true));
    }

    public function exportExcel(Request $request)
    {
        return Excel::download(
            new DealerSalesReportExport($this->data($request, false)['invoices']),
            'dealer-sales-report-'.now()->format('Y-m-d').'.xlsx',
        );
    }

    public function exportCsv(Request $request)
    {
        return Excel::download(
            new DealerSalesReportExport($this->data($request, false)['invoices']),
            'dealer-sales-report-'.now()->format('Y-m-d').'.csv',
            ExcelWriter::CSV,
        );
    }

    public function exportPdf(Request $request)
    {
        return Pdf::loadView('admin.reports.dealer-sales-print', $this->data($request, false))
            ->setPaper('a4', 'landscape')
            ->download('dealer-sales-report-'.now()->format('Y-m-d').'.pdf');
    }

    public function print(Request $request)
    {
        return view('admin.reports.dealer-sales-print', $this->data($request, false));
    }

    private function data(Request $request, bool $paginate): array
    {
        [$from, $to] = $this->dateRange($request);
        $filtered = $this->filteredQuery($request, $from, $to);
        $cancelled = "LOWER(COALESCE(status, '')) IN ('cancelled', 'canceled', 'returned')";

        $summary = (clone $filtered)
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelled} THEN 0 ELSE grand_total END), 0) as total_sales")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelled} THEN 0 ELSE paid_amount END), 0) as paid_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelled} THEN 0 ELSE pending_amount END), 0) as outstanding_amount")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelled} OR LOWER(COALESCE(invoice_format, 'professional')) <> 'domestic' THEN 0 ELSE grand_total END), 0) as domestic_sales")
            ->selectRaw("COALESCE(SUM(CASE WHEN {$cancelled} OR LOWER(COALESCE(invoice_format, 'professional')) <> 'professional' THEN 0 ELSE grand_total END), 0) as professional_sales")
            ->first();

        $query = (clone $filtered)
            ->with(['dealer:id,dealer_code,business_name,party_type', 'marketingPerson:id,name,employee_id,team'])
            ->withSum('items as taxable_amount', 'taxable_value')
            ->orderByDesc('document_date')
            ->orderByDesc('id');

        $invoices = $paginate ? $query->paginate(25)->withQueryString() : $query->get();
        $dealers = Dealer::query()
            ->where('business_id', $this->businessId())
            ->whereIn('party_type', ['dealer', 'reseller'])
            ->orderBy('business_name')
            ->get(['id', 'dealer_code', 'business_name', 'party_type']);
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

        return compact('invoices', 'summary', 'dealers', 'people', 'teams') + [
            'filters' => [
                'from_date' => $from->toDateString(),
                'to_date' => $to->toDateString(),
                'dealer_id' => $request->input('dealer_id'),
                'customer' => $request->input('customer'),
                'marketing_person_id' => $request->input('marketing_person_id'),
                'team' => $request->input('team'),
                'invoice_status' => $request->input('invoice_status'),
                'payment_status' => $request->input('payment_status'),
                'item_type' => $request->input('item_type'),
            ],
        ];
    }

    private function filteredQuery(Request $request, Carbon $from, Carbon $to): Builder
    {
        return Invoice::query()
            ->where('business_id', $this->businessId())
            ->whereNotNull('dealer_id')
            ->whereBetween('document_date', [$from->toDateString(), $to->toDateString()])
            ->when($request->filled('dealer_id'), fn ($query) => $query->where('dealer_id', (int) $request->dealer_id))
            ->when($request->filled('customer'), function ($query) use ($request) {
                $search = trim((string) $request->customer);
                $query->where(function ($nested) use ($search) {
                    $nested->where('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('marketing_person_id'), fn ($query) => $query->where('marketing_person_id', (int) $request->marketing_person_id))
            ->when($request->filled('team'), fn ($query) => $query->whereHas('marketingPerson', fn ($person) => $person->where('team', $request->team)))
            ->when($request->filled('invoice_status'), fn ($query) => $query->where('status', $request->invoice_status))
            ->when($request->filled('payment_status'), fn ($query) => $query->where('payment_status', $request->payment_status))
            ->when(in_array($request->input('item_type'), ['domestic', 'professional'], true), fn ($query) => $query->where('invoice_format', $request->item_type));
    }

    private function dateRange(Request $request): array
    {
        return [
            $request->filled('from_date') ? Carbon::parse($request->from_date)->startOfDay() : now()->startOfMonth(),
            $request->filled('to_date') ? Carbon::parse($request->to_date)->endOfDay() : now()->endOfMonth(),
        ];
    }

    private function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }
}
