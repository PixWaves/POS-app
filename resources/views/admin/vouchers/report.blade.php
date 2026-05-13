@extends('layouts/contentNavbarLayout')

@section('title', 'Voucher Report')

@section('content')
  @php
    $money = fn ($value) => 'Rs. ' . number_format((float) $value, 2);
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
                  <option value="income" @selected($filters['type'] === 'income')>Income</option>
                  <option value="expense" @selected($filters['type'] === 'expense')>Expense</option>
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Payment Mode</label>
                <select name="payment_mode" class="form-select">
                  <option value="">All Modes</option>
                  <option value="cash" @selected($filters['payment_mode'] === 'cash')>Cash</option>
                  <option value="bank" @selected($filters['payment_mode'] === 'bank')>Bank</option>
                  <option value="upi" @selected($filters['payment_mode'] === 'upi')>UPI</option>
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
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Expense</span>
          <h4 class="mb-0 text-danger">{{ $money($summary['expense_total'] ?? 0) }}</h4>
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
          <span class="text-muted d-block mb-1">GST</span>
          <h4 class="mb-0 text-warning">{{ $money($summary['gst_total'] ?? 0) }}</h4>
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
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Current Online</span>
          <h4 class="mb-0">{{ $money($balances['current_online_balance'] ?? 0) }}</h4>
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

    <div class="col-xl-3">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Current Payment Balances</h5>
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
              @forelse (($balances['accounts'] ?? []) as $account)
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
              action="{{ route($rolePrefix . '.vouchers.opening-balances', $rolePrefix === 'admin' ? [] : ['branch' => $filters['branch_id'] ?: ($activeBranchId ?: ($branches->first()->id ?? null))]) }}">
              @csrf
              <div class="row g-2">
                @foreach ($paymentAccounts as $account)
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
                <th>Ledger</th>
                <th>Payment Account</th>
                <th>Party</th>
                <th>Receiver GSTIN</th>
                <th>Mode</th>
                <th>Reference</th>
                <th class="text-end">Taxable</th>
                <th class="text-end">GST %</th>
                <th class="text-end">GST</th>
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
                    <span class="badge bg-{{ $row->type === 'income' ? 'success' : 'danger' }}">
                      {{ ucfirst($row->type) }}
                    </span>
                  </td>
                  <td>{{ $row->ledger_name }}</td>
                  <td>{{ $row->payment_account_name }}</td>
                  <td>{{ $row->party_name }}</td>
                  <td>{{ $row->receiver_gstin }}</td>
                  <td>{{ strtoupper($row->payment_mode ?: '-') }}</td>
                  <td>{{ $row->reference_number }}</td>
                  <td class="text-end">{{ $money($row->effective_taxable_amount) }}</td>
                  <td class="text-end">{{ number_format((float) $row->effective_gst_percent, 2) }}</td>
                  <td class="text-end">{{ $money($row->effective_gst_amount) }}</td>
                  <td class="text-end fw-semibold">{{ $money($row->amount) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="15" class="text-center text-muted">No accounting data found.</td>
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
