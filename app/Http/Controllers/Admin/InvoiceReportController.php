<?php

namespace App\Http\Controllers\Admin;

use App\Exports\InvoiceReportExport;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\MarketingPerson;
use App\Models\ProductCategory;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class InvoiceReportController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.reports.invoices', $this->data($request, true));
    }

    public function exportExcel(Request $request)
    {
        return Excel::download(
            new InvoiceReportExport($this->data($request, false)['invoices']),
            'invoice-report-'.now()->format('Y-m-d').'.xlsx'
        );
    }

    public function exportCsv(Request $request)
    {
        return Excel::download(
            new InvoiceReportExport($this->data($request, false)['invoices']),
            'invoice-report-'.now()->format('Y-m-d').'.csv',
            ExcelWriter::CSV
        );
    }

    public function exportPdf(Request $request)
    {
        $data = $this->data($request, false);

        return Pdf::loadView('admin.reports.invoices-print', $data)
            ->setPaper('a4', 'landscape')
            ->download('invoice-report-'.now()->format('Y-m-d').'.pdf');
    }

    public function print(Request $request)
    {
        return view('admin.reports.invoices-print', $this->data($request, false));
    }

    private function data(Request $request, bool $paginate): array
    {
        [$from, $to] = $this->dateRange($request);
        $query = $this->filteredQuery($request, $from, $to)
            ->with(['marketingPerson:id,name,employee_id', 'branch:id,name'])
            ->withSum('items as taxable_amount', 'taxable_value')
            ->orderByDesc('document_date')
            ->orderByDesc('id');

        $invoices = $paginate
            ? $query->paginate(25)->withQueryString()
            : $query->get();

        $people = MarketingPerson::query()
            ->where('business_id', $this->businessId())
            ->orderByDesc('status')
            ->orderBy('name')
            ->get(['id', 'name', 'employee_id', 'status']);
        $categories = ProductCategory::query()
            ->where('business_id', $this->businessId())
            ->orderBy('name')
            ->get(['id', 'name']);

        return compact('invoices', 'people', 'categories') + [
            'filters' => [
                'from_date' => $from->toDateString(),
                'to_date' => $to->toDateString(),
                'invoice_number' => $request->input('invoice_number'),
                'customer' => $request->input('customer'),
                'marketing_person_id' => $request->input('marketing_person_id'),
                'payment_method' => $request->input('payment_method'),
                'invoice_status' => $request->input('invoice_status'),
                'payment_status' => $request->input('payment_status'),
                'category_id' => $request->input('category_id'),
                'product' => $request->input('product'),
                'item_type' => $request->input('item_type'),
            ],
        ];
    }

    private function filteredQuery(Request $request, Carbon $from, Carbon $to): Builder
    {
        return Invoice::query()
            ->where('business_id', $this->businessId())
            ->whereBetween('document_date', [$from->toDateString(), $to->toDateString()])
            ->when(in_array($request->input('item_type'), ['domestic', 'professional'], true), fn ($query) => $query->where('invoice_format', $request->item_type))
            ->when($request->filled('invoice_number'), fn ($query) => $query->where('document_no', 'like', '%'.trim((string) $request->invoice_number).'%'))
            ->when($request->filled('customer'), function ($query) use ($request) {
                $search = trim((string) $request->customer);
                $query->where(function ($nested) use ($search) {
                    $nested->where('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_phone', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('marketing_person_id'), fn ($query) => $query->where('marketing_person_id', (int) $request->marketing_person_id))
            ->when($request->filled('payment_method'), fn ($query) => $query->where('payment_mode', $request->payment_method))
            ->when($request->filled('invoice_status'), fn ($query) => $query->where('status', $request->invoice_status))
            ->when($request->filled('payment_status'), fn ($query) => $query->where('payment_status', $request->payment_status))
            ->when($request->filled('category_id') || $request->filled('product'), function ($query) use ($request) {
                $query->whereHas('items', function ($itemQuery) use ($request) {
                    $itemQuery
                        ->when($request->filled('product'), function ($nested) use ($request) {
                            $search = trim((string) $request->product);
                            $nested->where(function ($productFilter) use ($search) {
                                $productFilter->where('item_name', 'like', "%{$search}%")
                                    ->orWhere('model_number', 'like', "%{$search}%")
                                    ->orWhereHas('product', function ($productQuery) use ($search) {
                                        $productQuery->where('name', 'like', "%{$search}%")
                                            ->orWhere('model_no', 'like', "%{$search}%");
                                    });
                            });
                        })
                        ->when($request->filled('category_id'), fn ($nested) => $nested->whereHas('product', fn ($productQuery) => $productQuery->where('category_id', (int) $request->category_id)));
                });
            });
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
