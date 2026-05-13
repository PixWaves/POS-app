@extends('layouts/layoutMaster')

@section('title', 'Vouchers')

@section('content')
  @php
    $money = fn ($value) => 'Rs. ' . number_format((float) $value, 2);
  @endphp

  <div class="container-fluid">
    @if (session('success'))
      <div class="alert alert-success alert-dismissible mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    @if ($errors->any())
      <div class="alert alert-danger mb-3">
        <ul class="mb-0 ps-3">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <div class="row g-3 mb-3">
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Income</div>
            <h4 class="mb-0 text-success">{{ $money($totals['income']) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Expense</div>
            <h4 class="mb-0 text-danger">{{ $money($totals['expense']) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Taxable</div>
            <h4 class="mb-0">{{ $money($totals['taxable']) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">GST</div>
            <h4 class="mb-0 text-warning">{{ $money($totals['gst']) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Current Cash</div>
            <h4 class="mb-0">{{ $money($balances['current_cash_balance'] ?? 0) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Current Online</div>
            <h4 class="mb-0">{{ $money($balances['current_online_balance'] ?? 0) }}</h4>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-xl-7">
        <div class="card h-100">
          <div class="card-body">
            <form method="GET" action="{{ route($rolePrefix . '.vouchers.index', $routeParams) }}">
              <div class="row g-3">
                <div class="col-md-2">
                  <label class="form-label">From Date</label>
                  <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
                </div>
                <div class="col-md-2">
                  <label class="form-label">To Date</label>
                  <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
                </div>
                <div class="col-md-2">
                  <label class="form-label">Type</label>
                  <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="income" @selected(request('type') === 'income')>Income</option>
                    <option value="expense" @selected(request('type') === 'expense')>Expense</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Payment Mode</label>
                  <select name="payment_mode" class="form-select">
                    <option value="">All Modes</option>
                    <option value="cash" @selected(request('payment_mode') === 'cash')>Cash</option>
                    <option value="bank" @selected(request('payment_mode') === 'bank')>Bank</option>
                    <option value="upi" @selected(request('payment_mode') === 'upi')>UPI</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Ledger</label>
                  <select name="ledger_id" class="form-select">
                    <option value="">All Ledgers</option>
                    @foreach ($ledgers as $ledger)
                      <option value="{{ $ledger->id }}" @selected((string) request('ledger_id') === (string) $ledger->id)>
                        {{ $ledger->name }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Branch</label>
                  @if ($isBranchRestricted)
                    <input type="hidden" name="branch_id" value="{{ $activeBranchId }}">
                    <input type="text" class="form-control"
                      value="{{ optional($branches->firstWhere('id', (int) $activeBranchId))->name ?: 'Current Branch' }}"
                      readonly>
                  @else
                    <select name="branch_id" class="form-select">
                      <option value="">All Branches</option>
                      @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>
                          {{ $branch->name }}
                        </option>
                      @endforeach
                    </select>
                  @endif
                </div>
                <div class="col-md-6">
                  <label class="form-label">Search</label>
                  <input type="text" name="search" class="form-control"
                    placeholder="Voucher no, party, reference, narration" value="{{ request('search') }}">
                </div>
                <div class="col-12 d-flex gap-2 flex-wrap">
                  <button class="btn btn-primary">Filter</button>
                  <a href="{{ route($rolePrefix . '.vouchers.index', $routeParams) }}" class="btn btn-light">Reset</a>
                  @if ($canManageVouchers)
                    <a href="{{ route($rolePrefix . '.vouchers.create', array_merge($routeParams, ['type' => 'expense'])) }}"
                      class="btn btn-danger ms-auto">+ Expense Voucher</a>
                    <a href="{{ route($rolePrefix . '.vouchers.create', array_merge($routeParams, ['type' => 'income'])) }}"
                      class="btn btn-success">+ Income Voucher</a>
                  @endif
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-xl-5">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Current Account Balances</h5>
            @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.reports.vouchers'))
              <a href="{{ route($rolePrefix . '.reports.vouchers') }}" class="btn btn-outline-primary btn-sm">View Report</a>
            @endif
          </div>
          <div class="card-body">
            <div class="row g-3">
              @foreach ($balances['accounts'] ?? [] as $account)
                <div class="col-md-4">
                  <div class="border rounded p-3 h-100">
                    <div class="fw-semibold">{{ $account['name'] }}</div>
                    <div class="small text-muted">Opening: {{ $money($account['opening_balance']) }}</div>
                    <div class="small text-muted">Voucher Impact: {{ $money($account['voucher_balance']) }}</div>
                    <div class="small text-muted">Invoice Collection: {{ $money($account['invoice_collection_balance']) }}</div>
                    <div class="mt-2 fw-bold">{{ $money($account['current_balance']) }}</div>
                  </div>
                </div>
              @endforeach
            </div>

            @if ($canManageVouchers && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.opening-balances'))
              <form method="POST" action="{{ route($rolePrefix . '.vouchers.opening-balances', $routeParams) }}" class="mt-4">
                @csrf
                <div class="row g-3">
                  @foreach ($paymentAccounts as $account)
                    <div class="col-md-4">
                      <label class="form-label">{{ $account->name }}</label>
                      <input type="number" step="0.01" name="opening_balances[{{ $account->id }}]" class="form-control"
                        value="{{ number_format((float) $account->opening_balance, 2, '.', '') }}">
                    </div>
                  @endforeach
                  <div class="col-12">
                    <button type="submit" class="btn btn-outline-primary">Update Opening Balances</button>
                  </div>
                </div>
              </form>
            @endif
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h4 class="card-title mb-0">Voucher List</h4>
      </div>
      <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle mb-0">
          <thead>
            <tr>
              <th>Date</th>
              <th>Voucher No</th>
              <th>Branch</th>
              <th>Type</th>
              <th>Ledger</th>
              <th>Payment Account</th>
              <th class="text-end">Taxable</th>
              <th class="text-end">GST %</th>
              <th class="text-end">GST</th>
              <th class="text-end">Total</th>
              <th>Mode</th>
              <th>Party</th>
              <th>Receiver GSTIN</th>
              <th>Reference</th>
              <th>Attachment</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($vouchers as $voucher)
              <tr>
                <td>{{ optional($voucher->voucher_date)->format('d-m-Y') }}</td>
                <td>{{ $voucher->voucher_no }}</td>
                <td>{{ optional($voucher->branch)->name ?: 'Unassigned' }}</td>
                <td>
                  <span class="badge bg-{{ $voucher->type === 'income' ? 'success' : 'danger' }}">
                    {{ ucfirst($voucher->type) }}
                  </span>
                </td>
                <td>{{ optional($voucher->ledger)->name }}</td>
                <td>{{ optional($voucher->paymentAccount)->name ?: strtoupper($voucher->payment_mode) }}</td>
                <td class="text-end">{{ number_format((float) $voucher->effective_taxable_amount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $voucher->effective_gst_percent, 2) }}</td>
                <td class="text-end">{{ number_format((float) $voucher->effective_gst_amount, 2) }}</td>
                <td class="text-end fw-semibold">{{ number_format((float) $voucher->amount, 2) }}</td>
                <td>{{ strtoupper($voucher->payment_mode) }}</td>
                <td>{{ $voucher->party_name ?: '-' }}</td>
                <td>{{ $voucher->receiver_gstin ?: '-' }}</td>
                <td>{{ $voucher->reference_number ?: '-' }}</td>
                <td>
                  @if ($voucher->attachment_path)
                    <a href="{{ asset('storage/' . $voucher->attachment_path) }}" target="_blank">View</a>
                  @else
                    -
                  @endif
                </td>
                <td>
                  <div class="d-flex gap-1 flex-wrap">
                    <a href="{{ route($rolePrefix . '.vouchers.show', array_merge($routeParams, ['voucher' => $voucher])) }}"
                      class="btn btn-sm btn-outline-info">View</a>
                    <a href="{{ route($rolePrefix . '.vouchers.pdf', array_merge($routeParams, ['voucher' => $voucher])) }}"
                      class="btn btn-sm btn-outline-secondary">PDF</a>
                    @if ($canManageVouchers)
                      <a href="{{ route($rolePrefix . '.vouchers.edit', array_merge($routeParams, ['voucher' => $voucher])) }}"
                        class="btn btn-sm btn-outline-primary">Edit</a>
                      <form action="{{ route($rolePrefix . '.vouchers.destroy', array_merge($routeParams, ['voucher' => $voucher])) }}"
                        method="POST" onsubmit="return confirm('Delete this voucher?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                      </form>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="16" class="text-center">No vouchers found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="card-footer">
        {{ $vouchers->links() }}
      </div>
    </div>
  </div>
@endsection
