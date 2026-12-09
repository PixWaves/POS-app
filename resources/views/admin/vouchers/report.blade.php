@extends('layouts/contentNavbarLayout')

@section('title', 'Voucher Report')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('content')
  @php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . number_format((float) $value, 2);
    $balanceSheet = $statementSummary['balance_sheet'];
    $profitAndLoss = $statementSummary['profit_and_loss'];
    $tallySalesBase = (float) ($tallyProfitAndLoss['sales_base'] ?? 0);
    $tallyPercent = fn ($amount) => $tallySalesBase > 0 ? round(((float) $amount / $tallySalesBase) * 100, 2) : 0;
    $tallyHorizontalTotal = max(
        abs((float) ($tallyProfitAndLoss['total_income'] ?? 0)),
        abs((float) ($tallyProfitAndLoss['total_expense'] ?? 0)),
    );
    $badgeClass = fn ($type) => match ($type) {
        'asset' => 'info',
        'liability' => 'warning',
        'income' => 'success',
        'expense' => 'danger',
        'equity' => 'primary',
        default => 'secondary',
    };
  @endphp

  <div class="row g-4">
    @if (session('success'))
      <div class="col-12">
        <div class="alert alert-success alert-dismissible" role="alert">
          {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      </div>
    @endif

    @if ($errors->any())
      <div class="col-12">
        <div class="alert alert-danger">
          <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      </div>
    @endif

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
            <div>
              <h4 class="card-title mb-1">Accounting Income & Expense Report</h4>
              <p class="text-muted mb-0">Voucher and invoice based accounting report with GST, branch, ledger, and payment analysis.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <a href="{{ route($rolePrefix . '.reports.vouchers.csv', request()->query()) }}" class="btn btn-outline-success">
                Export CSV
              </a>
              <a href="{{ route($rolePrefix . '.reports.vouchers.excel', request()->query()) }}" class="btn btn-outline-primary">
                Export Excel
              </a>
              <a href="{{ route($rolePrefix . '.reports.vouchers.pdf', request()->query()) }}" class="btn btn-outline-danger">
                Export PDF
              </a>
            </div>
          </div>
        </div>

        <div class="card-body pt-4">
          <form method="GET" action="{{ route($rolePrefix . '.reports.vouchers') }}">
            <div class="row g-3">
              <div class="col-md-2">
                <label class="form-label">From Date</label>
                <input type="date" name="from_date" class="form-control" value="{{ $filters['from_date'] }}">
              </div>

              <div class="col-md-2">
                <label class="form-label">To Date</label>
                <input type="date" name="to_date" class="form-control" value="{{ $filters['to_date'] }}">
              </div>

              <div class="col-md-2">
                <label class="form-label">Voucher Type</label>
                <select name="type" class="form-select">
                  <option value="">All Types</option>
                  <option value="asset" @selected($filters['type'] === 'asset')>Asset</option>
                  <option value="liability" @selected($filters['type'] === 'liability')>Liability</option>
                  <option value="income" @selected($filters['type'] === 'income')>Income</option>
                  <option value="expense" @selected($filters['type'] === 'expense')>Expense</option>
                  <option value="equity" @selected($filters['type'] === 'equity')>Equity</option>
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Payment Mode</label>
                <select name="payment_mode" class="form-select">
                  <option value="">All Modes</option>
                  <option value="cash" @selected($filters['payment_mode'] === 'cash')>Cash</option>
                  <option value="online" @selected($filters['payment_mode'] === 'online')>Online</option>
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Ledger</label>
                <select name="ledger_id" class="form-select">
                  <option value="">All Ledgers</option>
                  @foreach ($ledgers as $ledger)
                    <option value="{{ $ledger->id }}" @selected((string) $filters['ledger_id'] === (string) $ledger->id)>
                      {{ $ledger->name }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Branch</label>
                @if ($isBranchRestricted)
                  <input type="hidden" name="branch_id" value="{{ $filters['branch_id'] }}">
                  <input type="text" class="form-control"
                    value="{{ optional($branches->firstWhere('id', (int) $filters['branch_id']))->name ?: 'Current Branch' }}"
                    readonly>
                @else
                  <select name="branch_id" class="form-select">
                    <option value="">All Branches</option>
                    @foreach ($branches as $branch)
                      <option value="{{ $branch->id }}" @selected((string) $filters['branch_id'] === (string) $branch->id)>
                        {{ $branch->name }}
                      </option>
                    @endforeach
                  </select>
                @endif
              </div>

              <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control"
                  placeholder="Reference no, party, GSTIN, phone, narration" value="{{ $filters['search'] }}">
              </div>

              <div class="col-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="{{ route($rolePrefix . '.reports.vouchers') }}" class="btn btn-label-secondary">Reset</a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Income</span>
          <h4 class="mb-0 text-success">{{ $money($summary['income_total'] ?? 0) }}</h4>
          <div class="small text-muted">Voucher {{ $money($summary['voucher_income_total'] ?? 0) }} | Invoice {{ $money($summary['invoice_income_total'] ?? 0) }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Expense</span>
          <h4 class="mb-0 text-danger">{{ $money($summary['expense_total'] ?? 0) }}</h4>
          <div class="small text-muted">Voucher {{ $money($summary['voucher_expense_total'] ?? 0) }} | Invoice {{ $money($summary['invoice_expense_total'] ?? 0) }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Taxable</span>
          <h4 class="mb-0">{{ $money($summary['taxable_total'] ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">IGST / GST</span>
          <h4 class="mb-0 text-warning">{{ $money($summary['gst_total'] ?? 0) }}</h4>
          <div class="small text-muted">Invoice tax including charges (IGST or CGST/SGST). Voucher {{ $money($summary['voucher_gst_total'] ?? 0) }} | Invoice {{ $money($summary['invoice_gst_total'] ?? 0) }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Current Cash</span>
          <h4 class="mb-0">{{ $money($balances['current_cash_balance'] ?? 0) }}</h4>
        </div>
      </div>
    </div>
    @if ($rolePrefix !== 'billing')
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <span class="text-muted d-block mb-1">Current Online</span>
            <h4 class="mb-0">{{ $money($balances['current_online_balance'] ?? 0) }}</h4>
          </div>
        </div>
      </div>
    @endif

    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Received IGST / GST</span>
          <h4 class="mb-0 text-success">{{ $money($summary['income_gst_total'] ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Paid GST</span>
          <h4 class="mb-0 text-danger">{{ $money($summary['expense_gst_total'] ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Filing GST Amount</span>
          <h4 class="mb-0 {{ ($summary['filing_gst_total'] ?? 0) >= 0 ? 'text-warning' : 'text-success' }}">{{ $money($summary['filing_gst_total'] ?? 0) }}</h4>
          <div class="small text-muted">Income GST minus expense GST, includes vouchers and invoices</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">TDS Held / Deducted</span>
          <h4 class="mb-0 text-warning">{{ $money($summary['tds_total'] ?? 0) }}</h4>
          <div class="small text-muted">{{ number_format((int) ($summary['tds_count'] ?? 0)) }} TDS entries</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Profit & Loss</span>
          <h4 class="mb-0 {{ ($profitAndLoss['net_profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
            {{ $money($profitAndLoss['net_profit'] ?? 0) }}
          </h4>
          <div class="small text-muted">{{ $profitAndLoss['result_label'] }} | Income {{ $money($profitAndLoss['total_income'] ?? 0) }} | Expense {{ $money($profitAndLoss['total_expense'] ?? 0) }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Balance Sheet Check</span>
          <h4 class="mb-0 {{ ($balanceSheet['is_balanced'] ?? false) ? 'text-success' : 'text-danger' }}">
            {{ $money($balanceSheet['balance_sheet_check'] ?? 0) }}
          </h4>
          <div class="small text-muted">Balanced: {{ ($balanceSheet['is_balanced'] ?? false) ? 'Yes' : 'No' }} | As of {{ \Illuminate\Support\Carbon::parse($balanceSheet['as_of_date'])->format('d-m-Y') }}</div>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Branch Wise Income, Expense & GST</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Branch</th>
                <th class="text-end">Income</th>
                <th class="text-end">Expense</th>
                <th class="text-end">GST</th>
                <th class="text-end">Net</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($branchWise as $branch)
                <tr>
                  <td>{{ $branch->branch_name }}</td>
                  <td class="text-end text-success">{{ $money($branch->income_total) }}</td>
                  <td class="text-end text-danger">{{ $money($branch->expense_total) }}</td>
                  <td class="text-end text-warning">{{ $money($branch->gst_total) }}</td>
                  <td class="text-end {{ (float) $branch->net_total >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $money($branch->net_total) }}
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted">No branch totals found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-7">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Party / Vendor Wise Summary</h5>
        </div>
        <div class="table-responsive" style="max-height: 360px;">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Party / Vendor</th>
                <th class="text-end">Income</th>
                <th class="text-end">Expense</th>
                <th class="text-end">GST</th>
                <th class="text-end">TDS</th>
                <th class="text-end">Net</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($partyWise as $party)
                <tr>
                  <td>{{ $party->party_name }}</td>
                  <td class="text-end text-success">{{ $money($party->income_total) }}</td>
                  <td class="text-end text-danger">{{ $money($party->expense_total) }}</td>
                  <td class="text-end text-warning">{{ $money($party->gst_total) }}</td>
                  <td class="text-end">{{ $money($party->tds_total) }}</td>
                  <td class="text-end {{ (float) $party->net_total >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $money($party->net_total) }}
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted">No party or vendor totals found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-3">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">{{ $rolePrefix === 'billing' ? 'Current Cash Balance' : 'Current Payment Balances' }}</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Account</th>
                <th class="text-end">Current</th>
              </tr>
            </thead>
            <tbody>
              @forelse (($rolePrefix === 'billing' ? collect($balances['accounts'] ?? [])->where('type', 'cash') : collect($balances['accounts'] ?? [])) as $account)
                <tr>
                  <td>{{ $account['name'] }}</td>
                  <td class="text-end">{{ $money($account['current_balance']) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="2" class="text-center text-muted">No payment balances found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($canManageVouchers && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.opening-balances'))
          <div class="card-body border-top">
            <form method="POST"
              action="{{ route($rolePrefix . '.vouchers.opening-balances', $rolePrefix === 'admin' ? [] : ['branch' => $filters['branch_id'] ?: ($activeBranchId ?: ($branches->first()->id ?? null))]) }}"
              class="confirm-accounting-submit" data-confirm-title="Update opening balances?"
              data-confirm-text="The selected opening balances will be saved.">
              @csrf
              <div class="row g-2">
                @foreach ($rolePrefix === 'billing' ? $paymentAccounts->where('ledger_type', 'cash') : $paymentAccounts as $account)
                  <div class="col-12">
                    <label class="form-label">{{ $account->name }}</label>
                    <input type="number" step="0.01" name="opening_balances[{{ $account->id }}]" class="form-control"
                      value="{{ number_format((float) $account->opening_balance, 2, '.', '') }}">
                  </div>
                @endforeach
                <div class="col-12">
                  <button type="submit" class="btn btn-outline-primary w-100">Update Opening Balances</button>
                </div>
              </div>
            </form>
          </div>
        @endif
      </div>
    </div>

    <div class="col-12">
      <div class="card h-100">
        <div class="card-header border-bottom d-flex flex-column flex-lg-row justify-content-between gap-2">
          <div>
            <h5 class="card-title mb-0">Profit &amp; Loss A/c — Tally Style</h5>
            <div class="small text-muted mt-1">Trading Account and Income Statement from posted accounting ledgers.</div>
          </div>
          <ul class="nav nav-pills" role="tablist">
            <li class="nav-item" role="presentation">
              <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#accounting-horizontal-pnl" type="button" role="tab">Horizontal</button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link" data-bs-toggle="tab" data-bs-target="#accounting-vertical-pnl" type="button" role="tab">Vertical</button>
            </li>
          </ul>
        </div>
        <div class="card-body">
          <div class="tab-content p-0">
            <div class="tab-pane fade show active" id="accounting-horizontal-pnl" role="tabpanel">
              <div class="table-responsive">
                <table class="table table-bordered align-top mb-0">
                  <thead>
                    <tr>
                      <th style="width: 40%">Particulars</th><th class="text-end" style="width: 10%">Amount</th>
                      <th style="width: 40%">Particulars</th><th class="text-end" style="width: 10%">Amount</th>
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
                            @if ($tallyProfitAndLoss['net_profit'] >= 0)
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
                            @if ($tallyProfitAndLoss['net_profit'] < 0)
                              <tr class="fw-semibold text-danger border-top"><td>Nett Loss</td><td class="text-end">{{ $money(abs($tallyProfitAndLoss['net_profit'])) }}</td></tr>
                            @endif
                          </tbody>
                        </table>
                      </td>
                    </tr>
                  </tbody>
                  <tfoot class="table-light fw-semibold">
                    <tr>
                      <td>Total</td><td class="text-end">{{ $money($tallyHorizontalTotal) }}</td>
                      <td>Total</td><td class="text-end">{{ $money($tallyHorizontalTotal) }}</td>
                    </tr>
                  </tfoot>
                </table>
              </div>
            </div>

            <div class="tab-pane fade" id="accounting-vertical-pnl" role="tabpanel">
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead>
                    <tr><th>Particulars</th><th class="text-end">Amount</th><th class="text-end">% of Sales</th></tr>
                  </thead>
                  <tbody>
                    <tr class="table-light"><td colspan="3" class="fw-semibold">Trading Account</td></tr>
                    @forelse ($tallyProfitAndLoss['direct_income_accounts'] as $account)
                      <tr><td class="ps-4">{{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($tallyPercent($account->balance), 2) }}%</td></tr>
                    @empty
                      <tr><td class="ps-4 text-muted">No direct income postings</td><td></td><td></td></tr>
                    @endforelse
                    @foreach ($tallyProfitAndLoss['direct_expense_accounts'] as $account)
                      <tr><td class="ps-4">Less: {{ $account->name }}</td><td class="text-end text-danger">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($tallyPercent($account->balance), 2) }}%</td></tr>
                    @endforeach
                    <tr class="fw-semibold border-top"><td>{{ $tallyProfitAndLoss['gross_result_label'] }}</td><td class="text-end">{{ $money(abs($tallyProfitAndLoss['gross_profit'])) }}</td><td class="text-end">{{ number_format(abs((float) $tallyProfitAndLoss['gross_profit_percent']), 2) }}%</td></tr>
                    <tr class="table-light"><td colspan="3" class="fw-semibold">Income Statement</td></tr>
                    @foreach ($tallyProfitAndLoss['indirect_income_accounts'] as $account)
                      <tr><td class="ps-4">Add: {{ $account->name }}</td><td class="text-end text-success">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($tallyPercent($account->balance), 2) }}%</td></tr>
                    @endforeach
                    @foreach ($tallyProfitAndLoss['indirect_expense_accounts'] as $account)
                      <tr><td class="ps-4">Less: {{ $account->name }}</td><td class="text-end text-danger">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($tallyPercent($account->balance), 2) }}%</td></tr>
                    @endforeach
                    <tr class="table-primary fw-semibold"><td>{{ $tallyProfitAndLoss['result_label'] }}</td><td class="text-end">{{ $money(abs($tallyProfitAndLoss['net_profit'])) }}</td><td class="text-end">{{ number_format(abs((float) $tallyProfitAndLoss['net_profit_percent']), 2) }}%</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Balance Sheet</h5>
          <div class="small text-muted mt-1">GST liability is posted as IGST Output Payable, CGST Output Payable, or SGST Output Payable.</div>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <div class="small text-muted">As of {{ \Illuminate\Support\Carbon::parse($balanceSheet['as_of_date'])->format('d-m-Y') }}</div>
            </div>
            <div class="col-md-4">
              <h6 class="mb-2 text-info">Assets</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <tbody>
                    @forelse ($balanceSheet['asset_accounts'] as $account)
                      <tr>
                        <td>{{ $account->name }}</td>
                        <td class="text-end">{{ $money($account->balance) }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="2" class="text-center text-muted">No assets found.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
            <div class="col-md-4">
              <h6 class="mb-2 text-warning">Liabilities</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <tbody>
                    @forelse ($balanceSheet['liability_accounts'] as $account)
                      @php
                        $isTaxOutput = str_contains((string) $account->name, 'Output Payable') && (float) $account->balance != 0.0;
                      @endphp
                      <tr @class(['table-warning' => $isTaxOutput])>
                        <td>
                          {{ $account->name }}
                          @if ($isTaxOutput)
                            <span class="badge bg-label-warning ms-1">GST</span>
                          @endif
                        </td>
                        <td class="text-end {{ $isTaxOutput ? 'fw-semibold' : '' }}">{{ $money($account->balance) }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="2" class="text-center text-muted">No liabilities found.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
            <div class="col-md-4">
              <h6 class="mb-2 text-primary">Equity</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <tbody>
                    @forelse ($balanceSheet['equity_accounts'] as $account)
                      <tr>
                        <td>{{ $account->name }}</td>
                        <td class="text-end">{{ $money($account->balance) }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="2" class="text-center text-muted">No equity accounts found.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
            <div class="col-12 border-top pt-3">
              <div class="d-flex justify-content-between">
                <span class="fw-semibold">Total Assets</span>
                <span>{{ $money($balanceSheet['total_assets']) }}</span>
              </div>
              <div class="d-flex justify-content-between mt-1">
                <span class="fw-semibold">Total Liabilities</span>
                <span>{{ $money($balanceSheet['total_liabilities']) }}</span>
              </div>
              <div class="d-flex justify-content-between mt-1">
                <span class="fw-semibold">Owner Equity</span>
                <span>{{ $money($balanceSheet['owner_equity']) }}</span>
              </div>
              <div class="d-flex justify-content-between mt-2">
                <span class="fw-semibold">Balance Sheet Check</span>
                <span class="{{ $balanceSheet['is_balanced'] ? 'text-success' : 'text-danger' }}">{{ $money($balanceSheet['balance_sheet_check']) }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Chart of Accounts by Module</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            @foreach (['asset' => 'Assets', 'liability' => 'Liabilities', 'income' => 'Income', 'expense' => 'Expenses', 'equity' => 'Equity'] as $type => $label)
              <div class="col-lg-4 col-xl-3">
                <h6 class="mb-2">{{ $label }}</h6>
                <div class="table-responsive" style="max-height: 260px;">
                  <table class="table table-sm align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Code</th>
                        <th>Account</th>
                        <th class="text-end">Balance</th>
                      </tr>
                    </thead>
                    <tbody>
                      @forelse (($chartOfAccounts->get($type, collect())) as $account)
                        <tr>
                          <td>{{ $account->code }}</td>
                          <td>{{ $account->name }}</td>
                          <td class="text-end">{{ $money($account->balance) }}</td>
                        </tr>
                      @empty
                        <tr>
                          <td colspan="3" class="text-center text-muted">No accounts found.</td>
                        </tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Type, Payment & Ledger Summary</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Type</th>
                      <th class="text-end">Amount</th>
                      <th class="text-end">GST</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($typeWise as $row)
                      <tr>
                        <td>{{ ucfirst($row->type) }}</td>
                        <td class="text-end">{{ $money($row->total_amount) }}</td>
                        <td class="text-end">{{ $money($row->gst_amount) }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-center text-muted">No type summary found.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>

            <div class="col-12">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Mode</th>
                      <th class="text-end">Amount</th>
                      <th class="text-end">GST</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($modeWise as $row)
                      <tr>
                        <td>{{ strtoupper($row->payment_mode ?: 'N/A') }}</td>
                        <td class="text-end">{{ $money($row->total_amount) }}</td>
                        <td class="text-end">{{ $money($row->gst_amount) }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-center text-muted">No payment data found.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>

            <div class="col-12">
              <div class="table-responsive" style="max-height: 260px;">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Ledger</th>
                      <th class="text-end">Amount</th>
                      <th class="text-end">GST</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($ledgerWise as $row)
                      <tr>
                        <td>{{ $row->ledger_name }}</td>
                        <td class="text-end">{{ $money($row->total_amount) }}</td>
                        <td class="text-end">{{ $money($row->gst_amount) }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-center text-muted">No ledger summary found.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Accounting Entries</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Date</th>
                <th>Source</th>
                <th>Reference No</th>
                <th>Branch</th>
                <th>Type</th>
                <th>Category</th>
                <th>Ledger</th>
                <th>Payment Account</th>
                <th>Party / Vendor</th>
                <th>Receiver GSTIN</th>
                <th>Mode</th>
                <th>Reference</th>
                <th class="text-end">Taxable</th>
                <th class="text-end">GST %</th>
                <th class="text-end">GST</th>
                <th class="text-end">TDS</th>
                <th class="text-end">Net</th>
                <th class="text-end">Total</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($rows as $row)
                @php
                  $detailParams = $rolePrefix === 'admin'
                      ? [$row->entry_source === 'invoice' ? 'invoice' : 'voucher' => $row->id]
                      : ['branch' => $row->branch_id ?: $activeBranchId, $row->entry_source === 'invoice' ? 'invoice' : 'voucher' => $row->id];
                  $detailRouteName = $row->entry_source === 'invoice' ? $rolePrefix . '.invoices.show' : $rolePrefix . '.vouchers.show';
                  $detailUrl = \Illuminate\Support\Facades\Route::has($detailRouteName)
                      ? route($detailRouteName, $detailParams)
                      : null;
                @endphp
                <tr>
                  <td>{{ optional($row->entry_date)->format('d-m-Y') }}</td>
                  <td>
                    <span class="badge bg-label-{{ $row->entry_source === 'invoice' ? 'success' : 'primary' }}">
                      {{ $row->entry_source_label }}
                    </span>
                  </td>
                  <td>
                    @if ($detailUrl)
                      <a href="{{ $detailUrl }}" class="fw-semibold">
                        {{ $row->voucher_no }}
                      </a>
                    @else
                      {{ $row->voucher_no }}
                    @endif
                  </td>
                  <td>{{ $row->branch_name }}</td>
                  <td>
                    <span class="badge bg-{{ $badgeClass($row->type) }}">
                      {{ ucfirst($row->type) }}
                    </span>
                  </td>
                  <td>{{ $row->category_label }}</td>
                  <td>{{ $row->ledger_name }}</td>
                  <td>{{ $row->payment_account_name }}</td>
                  <td>{{ $row->party_name }}</td>
                  <td>{{ $row->receiver_gstin }}</td>
                  <td>{{ strtoupper($row->payment_mode ?: '-') }}</td>
                  <td>{{ $row->reference_number }}</td>
                  <td class="text-end">{{ $money($row->effective_taxable_amount) }}</td>
                  <td class="text-end">{{ number_format((float) $row->effective_gst_percent, 2) }}</td>
                  <td class="text-end">{{ $money($row->effective_gst_amount) }}</td>
                  <td class="text-end">{{ $money($row->effective_tds_amount ?? 0) }}</td>
                  <td class="text-end">{{ $money(max(0, (float) $row->amount - (float) ($row->effective_tds_amount ?? 0))) }}</td>
                  <td class="text-end fw-semibold">{{ $money($row->amount) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="18" class="text-center text-muted">No accounting data found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if (method_exists($rows, 'links'))
          <div class="card-body border-top">
            {{ $rows->links() }}
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('.confirm-accounting-submit').forEach(form => {
        form.addEventListener('submit', function(event) {
          if (typeof Swal === 'undefined') {
            if (!window.confirm(form.dataset.confirmText || 'Confirm save?')) {
              event.preventDefault();
            }
            return;
          }

          event.preventDefault();

          Swal.fire({
            title: form.dataset.confirmTitle || 'Confirm save',
            text: form.dataset.confirmText || 'The accounting changes will be saved.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, continue',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-primary me-2',
              cancelButton: 'btn btn-label-secondary'
            },
            buttonsStyling: false
          }).then(result => {
            if (result.isConfirmed) {
              HTMLFormElement.prototype.submit.call(form);
            }
          });
        });
      });
    });
  </script>
@endsection
