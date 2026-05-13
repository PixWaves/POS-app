@extends('layouts/contentNavbarLayout')

@section('title', 'Sales Report')

@section('content')
  @php
    $money = fn ($value) => 'Rs. ' . number_format((float) $value, 2);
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

              <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Invoice no, customer, phone, email"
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
          <span class="text-muted d-block mb-1">Total MRP</span>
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
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Total Tax Amount</span>
          <h4 class="mb-0">{{ $money($itemSummary->total_tax_amount ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Cash Collect</span>
          <h4 class="mb-0 text-success">{{ $money($summary->cash_collected_amount ?? 0) }}</h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Online Payment</span>
          <h4 class="mb-0 text-primary">{{ $money($summary->online_collected_amount ?? 0) }}</h4>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Total Sales</span>
          <h4 class="mb-0">{{ $money($summary->grand_total_amount ?? 0) }}</h4>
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
                <th>State</th>
                <th>Mode</th>
                <th class="text-end">Selling</th>
                <th class="text-end">Discount</th>
                <th class="text-end">Taxable</th>
                <th class="text-end">Tax</th>
                <th class="text-end">Total</th>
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
                  <td>{{ $invoice->customer_state ?: '-' }}</td>
                  <td>{{ strtoupper($invoice->payment_mode ?: '-') }}</td>
                  <td class="text-end">{{ $money($invoice->item_selling_total ?? $invoice->subtotal ?? 0) }}</td>
                  <td class="text-end text-danger">{{ $money($invoice->item_discount_total ?? $invoice->discount_total ?? 0) }}</td>
                  <td class="text-end">{{ $money($invoice->taxable_value_total ?? 0) }}</td>
                  <td class="text-end">{{ $money($invoice->tax_total ?? 0) }}</td>
                  <td class="text-end fw-semibold">{{ $money($invoice->grand_total ?? 0) }}</td>
                  <td class="text-end text-success">{{ $money($invoice->paid_amount ?? 0) }}</td>
                  <td class="text-end text-danger">{{ $money($invoice->pending_amount ?? 0) }}</td>
                  <td>
                    <span class="badge bg-label-secondary text-uppercase">{{ $invoice->status ?: '-' }}</span>
                    <div class="small text-muted mt-1">{{ strtoupper($invoice->payment_status ?: '-') }}</div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="14" class="text-center text-muted">No sales report data found.</td>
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
