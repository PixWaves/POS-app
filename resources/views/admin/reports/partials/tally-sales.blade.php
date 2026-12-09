@php
  $periodLabel = \Carbon\Carbon::parse($filters['from_date'])->format('d-M-Y') . ' to ' . \Carbon\Carbon::parse($filters['to_date'])->format('d-M-Y');
  $companyName = auth()->user()->business?->name ?: 'Company';
  $salesBase = (float) ($tallyProfitAndLoss['sales_base'] ?? 0);
  $accountPercent = fn ($amount) => $salesBase > 0 ? round(((float) $amount / $salesBase) * 100, 2) : 0;
  $horizontalTotal = max(
      abs((float) ($tallyProfitAndLoss['total_income'] ?? 0)),
      abs((float) ($tallyProfitAndLoss['total_expense'] ?? 0)),
  );
  $monthDrilldownQuery = request()->except(['from_date', 'to_date', 'month', 'page']);
@endphp

<div class="col-12">
  <div class="card border-primary">
    <div class="card-header border-bottom bg-label-primary">
      <div class="d-flex flex-column flex-lg-row justify-content-between gap-2">
        <div>
          <h4 class="card-title mb-1">Sales Register</h4>
          <div class="fw-semibold">{{ $companyName }}</div>
          <div class="small">For {{ $periodLabel }}</div>
        </div>
        <div class="text-lg-end small">
          <div><strong>View:</strong> Monthly Summary with Profitability</div>
          <div>Open a month to drill down to its vouchers.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="col-sm-6 col-xl-3">
  <div class="card h-100">
    <div class="card-body">
      <span class="text-muted d-block mb-1">Transaction Value</span>
      <h4 class="mb-0">{{ $money($tallySalesSummary->transaction_value ?? 0) }}</h4>
      <div class="small text-muted">Including GST and invoice charges</div>
    </div>
  </div>
</div>
<div class="col-sm-6 col-xl-3">
  <div class="card h-100">
    <div class="card-body">
      <span class="text-muted d-block mb-1">Gross Revenue</span>
      <h4 class="mb-0">{{ $money($tallySalesSummary->gross_revenue ?? 0) }}</h4>
      <div class="small text-muted">Transaction value excluding GST</div>
    </div>
  </div>
</div>
<div class="col-sm-6 col-xl-3">
  <div class="card h-100">
    <div class="card-body">
      <span class="text-muted d-block mb-1">Cost of Sales</span>
      <h4 class="mb-0">{{ $money($tallySalesSummary->purchase_cost ?? 0) }}</h4>
      <div class="small text-muted">Saved purchase-cost snapshots</div>
    </div>
  </div>
</div>
<div class="col-sm-6 col-xl-3">
  <div class="card h-100">
    <div class="card-body">
      <span class="text-muted d-block mb-1">Gross Profit</span>
      <h4 @class(['mb-0', 'text-success' => ($tallySalesSummary->gross_profit ?? 0) >= 0, 'text-danger' => ($tallySalesSummary->gross_profit ?? 0) < 0])>
        {{ $money($tallySalesSummary->gross_profit ?? 0) }}
      </h4>
      <div class="small text-muted">{{ number_format((float) ($tallySalesSummary->gross_profit_percent ?? 0), 2) }}% of gross revenue</div>
    </div>
  </div>
</div>

<div class="col-12">
  <div class="card">
    <div class="card-header border-bottom d-flex flex-column flex-lg-row justify-content-between gap-2">
      <div>
        <h5 class="card-title mb-0">Monthly Sales Summary</h5>
        <div class="small text-muted mt-1">Tally-style monthly register. Select a month to open its voucher register.</div>
      </div>
      <div class="small text-muted">Vouchers: {{ number_format((int) ($tallySalesSummary->invoice_count ?? 0)) }}</div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Particulars</th>
            <th class="text-end">Vouchers</th>
            <th class="text-end">Transaction Value</th>
            <th class="text-end">Gross Revenue</th>
            <th class="text-end">Tax</th>
            <th class="text-end">Cost</th>
            <th class="text-end">Gross Profit</th>
            <th class="text-end">GP %</th>
            <th class="text-end">Collected</th>
            <th class="text-end">Outstanding</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($monthWiseCollection as $row)
            @php
              $monthUrl = route(
                  $rolePrefix . '.reports.sales',
                  array_merge($monthDrilldownQuery, ['month' => $row->month_key, 'report_view' => 'tally']),
              );
            @endphp
            <tr>
              <td>
                <a href="{{ $monthUrl }}" class="fw-semibold">
                  {{ \Carbon\Carbon::createFromFormat('Y-m', $row->month_key)->format('F Y') }}
                </a>
              </td>
              <td class="text-end">{{ number_format((int) $row->invoice_count) }}</td>
              <td class="text-end fw-semibold">{{ $money($row->sales_amount) }}</td>
              <td class="text-end">{{ $money($row->gross_revenue_amount) }}</td>
              <td class="text-end">{{ $money($row->tax_amount) }}</td>
              <td class="text-end">{{ $money($row->purchase_cost) }}</td>
              <td @class(['text-end', 'text-success' => $row->profit_amount >= 0, 'text-danger' => $row->profit_amount < 0])>
                {{ $money($row->profit_amount) }}
              </td>
              <td class="text-end">{{ number_format((float) $row->profit_percent, 2) }}%</td>
              <td class="text-end text-success">{{ $money($row->collected_amount) }}</td>
              <td class="text-end text-danger">{{ $money($row->pending_amount) }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="10" class="text-center text-muted">No sales vouchers found for this period.</td>
            </tr>
          @endforelse
        </tbody>
        <tfoot class="table-light fw-semibold">
          <tr>
            <td>Grand Total</td>
            <td class="text-end">{{ number_format((int) ($tallySalesSummary->invoice_count ?? 0)) }}</td>
            <td class="text-end">{{ $money($tallySalesSummary->transaction_value ?? 0) }}</td>
            <td class="text-end">{{ $money($tallySalesSummary->gross_revenue ?? 0) }}</td>
            <td class="text-end">{{ $money($tallySalesSummary->tax_amount ?? 0) }}</td>
            <td class="text-end">{{ $money($tallySalesSummary->purchase_cost ?? 0) }}</td>
            <td class="text-end">{{ $money($tallySalesSummary->gross_profit ?? 0) }}</td>
            <td class="text-end">{{ number_format((float) ($tallySalesSummary->gross_profit_percent ?? 0), 2) }}%</td>
            <td class="text-end">{{ $money($tallySalesSummary->collected_amount ?? 0) }}</td>
            <td class="text-end">{{ $money($tallySalesSummary->pending_amount ?? 0) }}</td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<div class="col-12">
  <div class="card">
    <div class="card-header border-bottom">
      <h5 class="card-title mb-0">Sales Voucher Register</h5>
      <div class="small text-muted mt-1">Transaction Value includes tax; Gross Revenue excludes tax.</div>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Date</th>
            <th>Particulars</th>
            <th>Vch Type</th>
            <th>Vch No.</th>
            <th class="text-end">Gross Revenue</th>
            <th class="text-end">Tax</th>
            <th class="text-end">Transaction Value</th>
            <th class="text-end">Cost</th>
            <th class="text-end">Gross Profit</th>
            <th class="text-end">GP %</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($salesTable as $invoice)
            <tr>
              <td>{{ optional($invoice->document_date)->format('d-M-Y') }}</td>
              <td>
                <div class="fw-semibold">{{ $invoice->customer_name ?: 'Cash Customer' }}</div>
                <div class="small text-muted">{{ optional($invoice->branch)->name ?: 'Unassigned' }} · {{ strtoupper($invoice->payment_mode ?: 'N/A') }}</div>
              </td>
              <td>Sales</td>
              <td>
                <a href="{{ route($rolePrefix . '.invoices.show', ['branch' => $invoice->branch_id ?: ($filters['branch_id'] ?: $activeBranchId), 'invoice' => $invoice->id]) }}"
                  class="fw-semibold">{{ $invoice->document_no }}</a>
              </td>
              <td class="text-end">{{ $money($invoice->taxable_value_total ?? 0) }}</td>
              <td class="text-end">{{ $money($invoice->tax_total ?? 0) }}</td>
              <td class="text-end fw-semibold">{{ $money($invoice->grand_total ?? 0) }}</td>
              <td class="text-end">{{ $money($invoice->purchase_cost_total ?? 0) }}</td>
              <td @class(['text-end', 'text-success' => ($invoice->profit_amount ?? 0) >= 0, 'text-danger' => ($invoice->profit_amount ?? 0) < 0])>
                {{ $money($invoice->profit_amount ?? 0) }}
              </td>
              <td class="text-end">{{ number_format((float) ($invoice->profit_percent ?? 0), 2) }}%</td>
            </tr>
          @empty
            <tr>
              <td colspan="10" class="text-center text-muted">No sales vouchers found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if (method_exists($salesTable, 'links'))
      <div class="card-body border-top">
        {{ $salesTable->links() }}
      </div>
    @endif
  </div>
</div>

<div class="col-12">
  <div class="card">
    <div class="card-header border-bottom d-flex flex-column flex-lg-row justify-content-between gap-2">
      <div>
        <h5 class="card-title mb-0">Profit &amp; Loss A/c</h5>
        <div class="small text-muted mt-1">{{ $companyName }} · For {{ $periodLabel }}</div>
      </div>
      <ul class="nav nav-pills" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tally-horizontal-pnl" type="button" role="tab">Horizontal</button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tally-vertical-pnl" type="button" role="tab">Vertical</button>
        </li>
      </ul>
    </div>
    <div class="card-body">
      <div class="tab-content p-0">
        <div class="tab-pane fade show active" id="tally-horizontal-pnl" role="tabpanel">
          <div class="table-responsive">
            <table class="table table-bordered align-top mb-0">
              <thead>
                <tr>
                  <th style="width: 40%">Particulars</th>
                  <th class="text-end" style="width: 10%">Amount</th>
                  <th style="width: 40%">Particulars</th>
                  <th class="text-end" style="width: 10%">Amount</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td colspan="2" class="p-0">
                    <table class="table table-sm table-borderless mb-0">
                      <tbody>
                        <tr class="table-light"><td colspan="2" class="fw-semibold">Direct Expenses</td></tr>
                        @forelse ($tallyProfitAndLoss['direct_expense_accounts'] as $account)
                          <tr><td class="ps-4">{{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td></tr>
                        @empty
                          <tr><td class="ps-4 text-muted">No direct expense postings</td><td></td></tr>
                        @endforelse
                        <tr class="table-light"><td colspan="2" class="fw-semibold">Indirect Expenses</td></tr>
                        @forelse ($tallyProfitAndLoss['indirect_expense_accounts'] as $account)
                          <tr><td class="ps-4">{{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td></tr>
                        @empty
                          <tr><td class="ps-4 text-muted">No indirect expense postings</td><td></td></tr>
                        @endforelse
                        @if (($tallyProfitAndLoss['net_profit'] ?? 0) >= 0)
                          <tr class="fw-semibold text-success border-top"><td>Nett Profit</td><td class="text-end">{{ $money($tallyProfitAndLoss['net_profit']) }}</td></tr>
                        @endif
                      </tbody>
                    </table>
                  </td>
                  <td colspan="2" class="p-0">
                    <table class="table table-sm table-borderless mb-0">
                      <tbody>
                        <tr class="table-light"><td colspan="2" class="fw-semibold">Direct Incomes</td></tr>
                        @forelse ($tallyProfitAndLoss['direct_income_accounts'] as $account)
                          <tr><td class="ps-4">{{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td></tr>
                        @empty
                          <tr><td class="ps-4 text-muted">No direct income postings</td><td></td></tr>
                        @endforelse
                        <tr class="table-light"><td colspan="2" class="fw-semibold">Indirect Incomes</td></tr>
                        @forelse ($tallyProfitAndLoss['indirect_income_accounts'] as $account)
                          <tr><td class="ps-4">{{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td></tr>
                        @empty
                          <tr><td class="ps-4 text-muted">No indirect income postings</td><td></td></tr>
                        @endforelse
                        @if (($tallyProfitAndLoss['net_profit'] ?? 0) < 0)
                          <tr class="fw-semibold text-danger border-top"><td>Nett Loss</td><td class="text-end">{{ $money(abs($tallyProfitAndLoss['net_profit'])) }}</td></tr>
                        @endif
                      </tbody>
                    </table>
                  </td>
                </tr>
              </tbody>
              <tfoot class="table-light fw-semibold">
                <tr>
                  <td>Total</td><td class="text-end">{{ $money($horizontalTotal) }}</td>
                  <td>Total</td><td class="text-end">{{ $money($horizontalTotal) }}</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>

        <div class="tab-pane fade" id="tally-vertical-pnl" role="tabpanel">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr><th>Particulars</th><th class="text-end">Amount</th><th class="text-end">% of Sales</th></tr>
              </thead>
              <tbody>
                <tr class="table-light"><td colspan="3" class="fw-semibold">Trading Account</td></tr>
                @forelse ($tallyProfitAndLoss['direct_income_accounts'] as $account)
                  <tr><td class="ps-4">{{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($accountPercent($account->balance), 2) }}%</td></tr>
                @empty
                  <tr><td class="ps-4 text-muted">No direct income postings</td><td></td><td></td></tr>
                @endforelse
                <tr class="fw-semibold"><td>Total Direct Income</td><td class="text-end">{{ $money($tallyProfitAndLoss['direct_income']) }}</td><td class="text-end">{{ number_format($accountPercent($tallyProfitAndLoss['direct_income']), 2) }}%</td></tr>
                @foreach ($tallyProfitAndLoss['direct_expense_accounts'] as $account)
                  <tr><td class="ps-4">Less: {{ $account->name }}</td><td class="text-end text-danger">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($accountPercent($account->balance), 2) }}%</td></tr>
                @endforeach
                <tr class="fw-semibold border-top">
                  <td>{{ $tallyProfitAndLoss['gross_result_label'] }}</td>
                  <td @class(['text-end', 'text-success' => $tallyProfitAndLoss['gross_profit'] >= 0, 'text-danger' => $tallyProfitAndLoss['gross_profit'] < 0])>{{ $money(abs($tallyProfitAndLoss['gross_profit'])) }}</td>
                  <td class="text-end">{{ number_format(abs((float) $tallyProfitAndLoss['gross_profit_percent']), 2) }}%</td>
                </tr>
                <tr class="table-light"><td colspan="3" class="fw-semibold">Income Statement</td></tr>
                @foreach ($tallyProfitAndLoss['indirect_income_accounts'] as $account)
                  <tr><td class="ps-4">Add: {{ $account->name }}</td><td class="text-end text-success">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($accountPercent($account->balance), 2) }}%</td></tr>
                @endforeach
                @foreach ($tallyProfitAndLoss['indirect_expense_accounts'] as $account)
                  <tr><td class="ps-4">Less: {{ $account->name }}</td><td class="text-end text-danger">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($accountPercent($account->balance), 2) }}%</td></tr>
                @endforeach
                <tr class="table-primary fw-semibold">
                  <td>{{ $tallyProfitAndLoss['result_label'] }}</td>
                  <td @class(['text-end', 'text-success' => $tallyProfitAndLoss['net_profit'] >= 0, 'text-danger' => $tallyProfitAndLoss['net_profit'] < 0])>{{ $money(abs($tallyProfitAndLoss['net_profit'])) }}</td>
                  <td class="text-end">{{ number_format(abs((float) $tallyProfitAndLoss['net_profit_percent']), 2) }}%</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="alert alert-info mb-0 mt-3 py-2 small">
        The Sales Register applies all selected filters and uses invoice purchase-cost snapshots. Profit &amp; Loss uses posted accounting ledgers for the selected period and branch; historical invoices without accounting postings can create a difference.
      </div>
    </div>
  </div>
</div>
