@extends('layouts/contentNavbarLayout')

@section('title', 'Sales Report')

@section('content')
  @php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . \App\Support\MoneyFormat::display($value);
    $profitAndLoss = $statementSummary['profit_and_loss'];
    $balanceSheet = $statementSummary['balance_sheet'];
    $advanceAdjustedTotal = $salesTable instanceof \Illuminate\Support\Collection
        ? $salesTable->sum('advance_applied_amount')
        : $salesTable->getCollection()->sum('advance_applied_amount');
    $amcSummary = $amcSummary ?? (object) ['total_subscriptions' => 0, 'active_subscriptions' => 0, 'total_amount' => 0];
  @endphp

  <div class="row g-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
            <div>
              <h4 class="card-title mb-1">Sales Report</h4>
              <p class="text-muted mb-0">Branch-wise, state-wise, payment-wise, and invoice-wise sales summary.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <a href="{{ route($rolePrefix . '.reports.sales.csv', request()->query()) }}" class="btn btn-outline-success">
                Export CSV
              </a>
              <a href="{{ route($rolePrefix . '.reports.sales.excel', request()->query()) }}" class="btn btn-outline-primary">
                Export Excel
              </a>
              <a href="{{ route($rolePrefix . '.reports.sales.pdf', request()->query()) }}" class="btn btn-outline-danger">
                Export PDF
              </a>
            </div>
          </div>
        </div>

        <div class="card-body pt-4">
          <form method="GET" action="{{ route($rolePrefix . '.reports.sales') }}">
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

              <div class="col-md-2">
                <label class="form-label">Payment Mode</label>
                <select name="payment_mode" class="form-select">
                  <option value="">All</option>
                  @foreach ($paymentModes as $mode)
                    <option value="{{ $mode }}" @selected((string) $filters['payment_mode'] === (string) $mode)>
                      {{ strtoupper($mode) }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">State</label>
                <select name="state" class="form-select">
                  <option value="">All</option>
                  @foreach ($states as $state)
                    <option value="{{ $state }}" @selected((string) $filters['state'] === (string) $state)>
                      {{ $state }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Payment Status</label>
                <select name="payment_status" class="form-select">
                  <option value="">All</option>
                  <option value="paid" @selected(strtolower((string) $filters['payment_status']) === 'paid')>Paid</option>
                  <option value="partial" @selected(strtolower((string) $filters['payment_status']) === 'partial')>Partial</option>
                  <option value="unpaid" @selected(strtolower((string) $filters['payment_status']) === 'unpaid')>Unpaid</option>
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Invoice Status</label>
                <select name="status" class="form-select">
                  <option value="">All</option>
                  <option value="draft" @selected(strtolower((string) $filters['status']) === 'draft')>Draft</option>
                  <option value="paid" @selected(strtolower((string) $filters['status']) === 'paid')>Paid</option>
                  <option value="sent" @selected(strtolower((string) $filters['status']) === 'sent')>Sent</option>
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Marketer ID</label>
                <select name="marketer_id" class="form-select">
                  <option value="">All</option>
                  @foreach ($marketers as $marketerId)
                    <option value="{{ $marketerId }}" @selected((string) ($filters['marketer_id'] ?? '') === (string) $marketerId)>
                      {{ $marketerId }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Customer Type</label>
                <select name="customer_type" class="form-select">
                  <option value="">All</option>
                  <option value="customer" @selected(($filters['customer_type'] ?? '') === 'customer')>Normal / Retail</option>
                  <option value="dealer" @selected(($filters['customer_type'] ?? '') === 'dealer')>Dealer</option>
                  <option value="reseller" @selected(($filters['customer_type'] ?? '') === 'reseller')>Reseller</option>
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Invoice Type</label>
                <select name="invoice_type" class="form-select">
                  <option value="">All</option>
                  <option value="domestic" @selected(($filters['invoice_type'] ?? '') === 'domestic')>Domestic</option>
                  <option value="professional" @selected(($filters['invoice_type'] ?? '') === 'professional')>Professional</option>
                </select>
              </div>

              <div class="col-md-3">
                <label class="form-label">Product</label>
                <select name="product_id" class="form-select">
                  <option value="">All Products</option>
                  @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected((string) ($filters['product_id'] ?? '') === (string) $product->id)>
                      {{ $product->name }}{{ $product->model_no ? ' · '.$product->model_no : '' }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Item Type</label>
                <select name="item_type" class="form-select">
                  <option value="">All</option>
                  <option value="domestic" @selected(($filters['item_type'] ?? '') === 'domestic')>Domestic</option>
                  <option value="professional" @selected(($filters['item_type'] ?? '') === 'professional')>Professional</option>
                </select>
              </div>

              <div class="col-md-3">
                <label class="form-label">Customer</label>
                <input type="text" name="customer" class="form-control" placeholder="Customer name"
                  value="{{ $filters['customer'] ?? '' }}">
              </div>

              <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Invoice no, customer, phone, email, marketer"
                  value="{{ $filters['search'] }}">
              </div>

              <div class="col-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="{{ route($rolePrefix . '.reports.sales') }}" class="btn btn-label-secondary">Reset</a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Total Invoices</span>
          <h4 class="mb-0">{{ number_format((int) ($summary->total_invoices ?? 0)) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Domestic MRP</span>
          <h4 class="mb-0">{{ $money($itemSummary->total_mrp_amount ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Total Selling Price</span>
          <h4 class="mb-0">{{ $money($itemSummary->total_selling_amount ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Total Discount</span>
          <h4 class="mb-0 text-danger">{{ $money($itemSummary->total_discount_amount ?? 0) }}</h4>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Total Taxable Amount</span>
          <h4 class="mb-0">{{ $money($itemSummary->total_taxable_amount ?? 0) }}</h4>
          <div class="small text-muted">Items plus billed charges, excluding tax</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Total Tax Amount</span>
          <h4 class="mb-0">{{ $money($itemSummary->total_tax_amount ?? $summary->tax_amount ?? 0) }}</h4>
          <div class="small text-muted">Invoice tax including charges (IGST or CGST/SGST)</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Purchase Cost</span>
          <h4 class="mb-0">{{ $money($itemSummary->total_purchase_cost ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Profit</span>
          <h4 class="mb-0 text-success">{{ $money($itemSummary->total_profit_amount ?? 0) }}</h4>
          <div class="small text-muted">{{ number_format((float) ($itemSummary->total_profit_percent ?? 0), 2) }}%</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Cash Collect</span>
          <h4 class="mb-0 text-success">{{ $money($summary->cash_collected_amount ?? 0) }}</h4>
          <div class="small text-muted">Paid cash received, including GST/courier in paid invoices</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Online Payment</span>
          <h4 class="mb-0 text-primary">{{ $money($summary->online_collected_amount ?? 0) }}</h4>
          <div class="small text-muted">Bank/UPI received, including GST/courier in paid invoices</div>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">IGST</span>
          <h4 class="mb-0 text-warning">{{ $money($itemSummary->total_igst_amount ?? $summary->igst_amount ?? 0) }}</h4>
          <div class="small text-muted">Interstate invoices</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">CGST / SGST</span>
          <h4 class="mb-0">{{ $money($itemSummary->total_cgst_amount ?? 0) }} / {{ $money($itemSummary->total_sgst_amount ?? 0) }}</h4>
          <div class="small text-muted">Intrastate invoices</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Courier Charges</span>
          <h4 class="mb-0 text-info">{{ $money($summary->courier_amount ?? 0) }}</h4>
          <div class="small text-muted">Added separately on invoices</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Freight / Packing</span>
          <h4 class="mb-0 text-info">{{ $money(($summary->freight_amount ?? 0) + ($summary->packing_amount ?? 0)) }}</h4>
          <div class="small text-muted">Freight {{ $money($summary->freight_amount ?? 0) }} | Packing {{ $money($summary->packing_amount ?? 0) }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">AMC Subscriptions</span>
          <h4 class="mb-0">{{ number_format((int) ($amcSummary->total_subscriptions ?? 0)) }}</h4>
          <div class="small text-muted">Active {{ number_format((int) ($amcSummary->active_subscriptions ?? 0)) }} | Amount {{ $money($amcSummary->total_amount ?? 0) }}</div>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Total Sales</span>
          <h4 class="mb-0">{{ $money($summary->grand_total_amount ?? 0) }}</h4>
          <div class="small text-muted">Grand total including GST, courier, round off</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Cash Sales</span>
          <h4 class="mb-0 text-success">{{ $money($summary->cash_sales_amount ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Credit Sales</span>
          <h4 class="mb-0 text-warning">{{ $money($summary->credit_sales_amount ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Collected Amount</span>
          <h4 class="mb-0 text-success">{{ $money($summary->collected_amount ?? 0) }}</h4>
          <div class="small text-muted">Clear amount received against invoices</div>
        </div>
      </div>
    </div>
    <div class="col-md-12 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Pending Amount</span>
          <h4 class="mb-0 text-danger">{{ $money($summary->pending_amount ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Advance Adjusted</span>
          <h4 class="mb-0 text-info">{{ $money($advanceAdjustedTotal) }}</h4>
          <div class="small text-muted">Customer advances adjusted against invoice totals</div>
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
          <div class="small text-muted">Assets {{ $money($balanceSheet['total_assets'] ?? 0) }} | Liabilities {{ $money($balanceSheet['total_liabilities'] ?? 0) }} | Equity {{ $money($balanceSheet['owner_equity'] ?? 0) }}</div>
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Profit & Loss Statement</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <h6 class="mb-2 text-success">Income Accounts</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Account</th>
                      <th class="text-end">Balance</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($profitAndLoss['income_accounts'] as $account)
                      <tr>
                        <td>{{ $account->name }}</td>
                        <td class="text-end">{{ $money($account->balance) }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="2" class="text-center text-muted">No income balances found.</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
            <div class="col-md-6">
              <h6 class="mb-2 text-danger">Expense Accounts</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Account</th>
                      <th class="text-end">Balance</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($profitAndLoss['expense_accounts'] as $account)
                      <tr>
                        <td>{{ $account->name }}</td>
                        <td class="text-end">{{ $money($account->balance) }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="2" class="text-center text-muted">No expense balances found.</td>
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

    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Balance Sheet Snapshot</h5>
          <div class="small text-muted mt-1">GST liability is posted as IGST Output Payable, CGST Output Payable, or SGST Output Payable.</div>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <div class="text-muted small">Assets</div>
              <div class="fw-semibold">{{ $money($balanceSheet['total_assets'] ?? 0) }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted small">Liabilities</div>
              <div class="fw-semibold">{{ $money($balanceSheet['total_liabilities'] ?? 0) }}</div>
            </div>
            <div class="col-md-4">
              <div class="text-muted small">Owner Equity</div>
              <div class="fw-semibold">{{ $money($balanceSheet['owner_equity'] ?? 0) }}</div>
            </div>
            <div class="col-12">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Account</th>
                      <th>Type</th>
                      <th class="text-end">Balance</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse (collect($balanceSheet['asset_accounts'])->concat($balanceSheet['liability_accounts'])->concat($balanceSheet['equity_accounts']) as $account)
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
                        <td>{{ ucfirst($account->type) }}</td>
                        <td class="text-end {{ $isTaxOutput ? 'fw-semibold' : '' }}">{{ $money($account->balance) }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="3" class="text-center text-muted">No balance sheet accounts found.</td>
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

    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Branch Wise Sales</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Branch</th>
                <th class="text-end">Invoices</th>
                <th class="text-end">Sales</th>
                <th class="text-end">Collected</th>
                <th class="text-end">Pending</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($branchWiseCollection as $row)
                <tr>
                  <td>{{ $row->branch_name }}</td>
                  <td class="text-end">{{ number_format((int) $row->invoice_count) }}</td>
                  <td class="text-end">{{ $money($row->sales_amount) }}</td>
                  <td class="text-end text-success">{{ $money($row->collected_amount) }}</td>
                  <td class="text-end text-danger">{{ $money($row->pending_amount) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted">No branch sales found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">State Wise Total Sales</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>State</th>
                <th class="text-end">Invoices</th>
                <th class="text-end">Sales</th>
                <th class="text-end">Collected</th>
                <th class="text-end">Pending</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($stateWiseCollection as $row)
                <tr>
                  <td>{{ $row->customer_state }}</td>
                  <td class="text-end">{{ number_format((int) $row->invoice_count) }}</td>
                  <td class="text-end">{{ $money($row->sales_amount) }}</td>
                  <td class="text-end text-success">{{ $money($row->collected_amount) }}</td>
                  <td class="text-end text-danger">{{ $money($row->pending_amount) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted">No state sales found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Payment Mode Summary</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Payment Mode</th>
                <th class="text-end">Invoices</th>
                <th class="text-end">Sales</th>
                <th class="text-end">Collected</th>
                <th class="text-end">Pending</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($paymentModeCollection as $row)
                <tr>
                  <td>{{ strtoupper($row->payment_mode) }}</td>
                  <td class="text-end">{{ number_format((int) $row->invoice_count) }}</td>
                  <td class="text-end">{{ $money($row->sales_amount) }}</td>
                  <td class="text-end text-success">{{ $money($row->collected_amount) }}</td>
                  <td class="text-end text-danger">{{ $money($row->pending_amount) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted">No payment summary found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Marketing Sales Summary</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Marketer ID</th>
                <th>Lead Source</th>
                <th class="text-end">Invoices</th>
                <th class="text-end">Sales</th>
                <th class="text-end">Collected</th>
                <th class="text-end">Pending</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($marketerWiseCollection as $row)
                <tr>
                  <td class="fw-semibold">{{ $row->marketer_id }}</td>
                  <td>{{ $row->lead_source }}</td>
                  <td class="text-end">{{ number_format((int) $row->invoice_count) }}</td>
                  <td class="text-end">{{ $money($row->sales_amount) }}</td>
                  <td class="text-end text-success">{{ $money($row->collected_amount) }}</td>
                  <td class="text-end text-danger">{{ $money($row->pending_amount) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted">No marketing sales found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Dealer Credit Summary</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Dealer</th>
                <th class="text-end">Invoices</th>
                <th class="text-end">Sales</th>
                <th class="text-end">Collected</th>
                <th class="text-end">Pending</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($dealerWiseCollection as $row)
                <tr>
                  <td>{{ $row->dealer_code }} - {{ $row->business_name }}</td>
                  <td class="text-end">{{ number_format((int) $row->invoice_count) }}</td>
                  <td class="text-end">{{ $money($row->sales_amount) }}</td>
                  <td class="text-end text-success">{{ $money($row->collected_amount) }}</td>
                  <td class="text-end text-danger">{{ $money($row->pending_amount) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center text-muted">No dealer credit sales found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Invoice Wise Sales Report</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Date</th>
                <th>Invoice No</th>
                <th>Branch</th>
                <th>Customer</th>
                <th>Customer Type</th>
                <th>Invoice Type</th>
                <th>Items / Pricing</th>
                <th>State</th>
                <th>Mode</th>
                <th>Credit Days</th>
                <th class="text-end">Gross Selling</th>
                <th class="text-end">Discount</th>
                <th class="text-end">Cash Discount</th>
                <th class="text-end">Taxable</th>
                <th>Tax Type</th>
                <th class="text-end">Tax Collected</th>
                <th class="text-end">Courier</th>
                <th class="text-end">Installation</th>
                <th class="text-end">Freight</th>
                <th class="text-end">Packing</th>
                <th class="text-end">Advance</th>
                <th class="text-end">Grand Total</th>
                <th class="text-end">Purchase Cost</th>
                <th class="text-end">Profit</th>
                <th class="text-end">Profit %</th>
                <th class="text-end">Collected</th>
                <th class="text-end">Pending</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($salesTable as $invoice)
                <tr>
                  <td>{{ optional($invoice->document_date)->format('d-m-Y') }}</td>
                  <td>
                    <a href="{{ route($rolePrefix . '.invoices.show', ['branch' => $invoice->branch_id ?: ($filters['branch_id'] ?: $activeBranchId), 'invoice' => $invoice->id]) }}"
                      class="fw-semibold">
                      {{ $invoice->document_no }}
                    </a>
                  </td>
                  <td>{{ optional($invoice->branch)->name ?: 'Unassigned' }}</td>
                  <td>{{ $invoice->customer_name ?: '-' }}</td>
                  <td>{{ ucfirst((string) ($invoice->dealer?->party_type ?: 'customer')) }}</td>
                  <td>{{ ucfirst((string) ($invoice->invoice_format ?: 'professional')) }}</td>
                  <td>
                    @foreach ($invoice->items as $item)
                      <div class="small text-nowrap">
                        {{ $item->item_name ?: '-' }} · {{ ucfirst($item->product_type ?: 'professional') }} ·
                        {{ \App\Services\ProductPriceService::TYPES[$item->price_type ?? ''] ?? ($item->price_type ?: '-') }}
                      </div>
                    @endforeach
                  </td>
                  <td>{{ $invoice->customer_state ?: '-' }}</td>
                  <td>{{ strtoupper($invoice->payment_mode ?: '-') }}</td>
                  <td>{{ strtoupper((string) $invoice->payment_mode) === 'CREDIT' ? (int) $invoice->credit_period_days : '-' }}</td>
                  <td class="text-end">{{ $money($invoice->item_selling_total ?? $invoice->subtotal ?? 0) }}</td>
                  <td class="text-end text-danger">{{ $money($invoice->item_discount_total ?? $invoice->discount_total ?? 0) }}</td>
                  <td class="text-end text-danger">{{ $money($invoice->cash_discount ?? 0) }}</td>
                  <td class="text-end">{{ $money($invoice->taxable_value_total ?? 0) }}</td>
                  <td>{{ $invoice->tax_split['label'] ?? ($invoice->tax_label ?: 'IGST') }}</td>
                  <td class="text-end">{{ $money($invoice->tax_total ?? $invoice->item_tax_collected_total ?? 0) }}</td>
                  <td class="text-end">{{ $money($invoice->courier_charge ?? 0) }}</td>
                  <td class="text-end">{{ $money($invoice->installation_charge ?? 0) }}</td>
                  <td class="text-end">{{ $money($invoice->freight_charge ?? 0) }}</td>
                  <td class="text-end">{{ $money((float) ($invoice->packing_charge ?? 0) + (float) ($invoice->wooden_packing_charge ?? 0)) }}</td>
                  <td class="text-end text-info">{{ $money($invoice->advance_applied_amount ?? 0) }}</td>
                  <td class="text-end fw-semibold">{{ $money($invoice->grand_total ?? 0) }}</td>
                  <td class="text-end">{{ $money($invoice->purchase_cost_total ?? 0) }}</td>
                  <td class="text-end text-success">{{ $money($invoice->profit_amount ?? 0) }}</td>
                  <td class="text-end">{{ number_format((float) ($invoice->profit_percent ?? 0), 2) }}%</td>
                  <td class="text-end text-success">{{ $money($invoice->paid_amount ?? 0) }}</td>
                  <td class="text-end text-danger">{{ $money($invoice->pending_amount ?? 0) }}</td>
                  <td>
                    <span class="badge bg-label-secondary text-uppercase">{{ $invoice->status ?: '-' }}</span>
                    <div class="small text-muted mt-1">{{ strtoupper($invoice->payment_status ?: '-') }}</div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="28" class="text-center text-muted">No sales report data found.</td>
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
  </div>
@endsection
