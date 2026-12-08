<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyLoan;
use App\Models\Shareholder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OwnershipFinanceController extends Controller
{
    public function index(): View
    {
        $businessId = (int) auth()->user()->business_id;

        $shareholders = Shareholder::query()
            ->where('business_id', $businessId)
            ->latest('id')
            ->paginate(20, ['*'], 'shareholders_page');

        $loans = CompanyLoan::query()
            ->where('business_id', $businessId)
            ->latest('id')
            ->paginate(20, ['*'], 'loans_page');

        $profitSummary = $this->profitSummary($businessId);
        $profitSummary['allocated_profit'] = (float) Shareholder::query()
            ->where('business_id', $businessId)
            ->sum('profit_allotted_amount');
        $profitSummary['remaining_profit'] = round($profitSummary['total_profit'] - $profitSummary['allocated_profit'], 2);

        return view('admin.ownership-finance.index', compact('shareholders', 'loans', 'profitSummary'));
    }

    public function storeShareholder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'share_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'share_amount' => ['nullable', 'numeric', 'min:0'],
            'profit_allotted_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        Shareholder::create($data + [
            'business_id' => auth()->user()->business_id,
            'status' => true,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Shareholder saved successfully.');
    }

    public function updateShareholder(Request $request, Shareholder $shareholder): RedirectResponse
    {
        $this->authorizeBusiness($shareholder->business_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'share_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'share_amount' => ['nullable', 'numeric', 'min:0'],
            'profit_allotted_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ]);

        $shareholder->update($data + ['status' => $request->boolean('status')]);

        return back()->with('success', 'Shareholder updated successfully.');
    }

    public function storeLoan(Request $request): RedirectResponse
    {
        $data = $this->loanData($request);

        CompanyLoan::create($data + [
            'business_id' => auth()->user()->business_id,
            'status' => true,
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Loan saved successfully.');
    }

    public function updateLoan(Request $request, CompanyLoan $loan): RedirectResponse
    {
        $this->authorizeBusiness($loan->business_id);
        $loan->update($this->loanData($request) + ['status' => $request->boolean('status')]);

        return back()->with('success', 'Loan updated successfully.');
    }

    protected function loanData(Request $request): array
    {
        $data = $request->validate([
            'lender_name' => ['required', 'string', 'max:255'],
            'loan_amount' => ['required', 'numeric', 'min:0'],
            'interest_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'monthly_interest_amount' => ['nullable', 'numeric', 'min:0'],
            'total_interest_paid' => ['nullable', 'numeric', 'min:0'],
            'start_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        if ((float) ($data['monthly_interest_amount'] ?? 0) <= 0 && (float) ($data['interest_percent'] ?? 0) > 0) {
            $data['monthly_interest_amount'] = round(((float) $data['loan_amount'] * (float) $data['interest_percent']) / 100, 2);
        }

        return $data;
    }

    protected function authorizeBusiness(int $businessId): void
    {
        abort_unless($businessId === (int) auth()->user()->business_id, 403);
    }

    protected function profitSummary(int $businessId): array
    {
        $row = DB::table('invoice_items')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->leftJoin('products', 'products.id', '=', 'invoice_items.product_id')
            ->where('invoices.business_id', $businessId)
            ->selectRaw('
                COALESCE(SUM((invoice_items.qty * COALESCE(invoice_items.unit_price, invoice_items.rate, 0)) - (invoice_items.qty * COALESCE(invoice_items.discount_amount, 0))), 0) as taxable_sales,
                COALESCE(SUM(invoice_items.qty * COALESCE(products.purchase_price, 0)), 0) as purchase_cost,
                COALESCE(SUM(((invoice_items.qty * COALESCE(invoice_items.unit_price, invoice_items.rate, 0)) - (invoice_items.qty * COALESCE(invoice_items.discount_amount, 0))) - (invoice_items.qty * COALESCE(products.purchase_price, 0))), 0) as total_profit
            ')
            ->first();

        return [
            'taxable_sales' => round((float) ($row->taxable_sales ?? 0), 2),
            'purchase_cost' => round((float) ($row->purchase_cost ?? 0), 2),
            'total_profit' => round((float) ($row->total_profit ?? 0), 2),
        ];
    }
}
