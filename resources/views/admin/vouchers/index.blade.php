@extends('layouts/layoutMaster')

@section('title', 'Vouchers')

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
    $badgeClass = fn ($type) => match ($type) {
        'asset' => 'info',
        'liability' => 'warning',
        'income' => 'success',
        'expense' => 'danger',
        'equity' => 'primary',
        default => 'secondary',
    };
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
      @if ($rolePrefix !== 'billing')
        <div class="col-md-6 col-xl-2">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted">Current Online</div>
              <h4 class="mb-0">{{ $money($balances['current_online_balance'] ?? 0) }}</h4>
            </div>
          </div>
        </div>
      @endif
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-6 col-xl-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Received GST</div>
            <h4 class="mb-0 text-success">{{ $money($totals['income_gst'] ?? 0) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Paid GST</div>
            <h4 class="mb-0 text-danger">{{ $money($totals['expense_gst'] ?? 0) }}</h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Filing GST Amount</div>
            <h4 class="mb-0 {{ ($totals['filing_gst'] ?? 0) >= 0 ? 'text-warning' : 'text-success' }}">{{ $money($totals['filing_gst'] ?? 0) }}</h4>
            <div class="small text-muted">Voucher entries only</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">TDS Held / Deducted</div>
            <h4 class="mb-0 text-warning">{{ $money($totals['tds'] ?? 0) }}</h4>
            <div class="small text-muted">{{ number_format((int) ($totals['tds_count'] ?? 0)) }} TDS entries</div>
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
                    <option value="asset" @selected(request('type') === 'asset')>Asset</option>
                    <option value="liability" @selected(request('type') === 'liability')>Liability</option>
                    <option value="income" @selected(request('type') === 'income')>Income</option>
                    <option value="expense" @selected(request('type') === 'expense')>Expense</option>
                    <option value="equity" @selected(request('type') === 'equity')>Equity</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Payment Mode</label>
                  <select name="payment_mode" class="form-select">
                    <option value="">All Modes</option>
                    <option value="cash" @selected(request('payment_mode') === 'cash')>Cash</option>
                    <option value="online" @selected(request('payment_mode') === 'online')>Online</option>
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
                @if ($isBranchRestricted)
                  <input type="hidden" name="branch_id" value="{{ $activeBranchId }}">
                @else
                  <div class="col-md-2">
                    <label class="form-label">Branch</label>
                    <select name="branch_id" class="form-select">
                      <option value="">All Branches</option>
                      @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>
                          {{ $branch->name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                @endif
                <div class="col-md-6">
                  <label class="form-label">Search</label>
                  <input type="text" name="search" class="form-control"
                    placeholder="Voucher no, party, reference, narration" value="{{ request('search') }}">
                </div>
                <div class="col-12 d-flex gap-2 flex-wrap">
                  <button class="btn btn-primary">Filter</button>
                  <a href="{{ route($rolePrefix . '.vouchers.index', $routeParams) }}" class="btn btn-light">Reset</a>
                  @if ($canManageVouchers)
                    <a href="{{ route($rolePrefix . '.vouchers.create', $routeParams) }}"
                      class="btn btn-primary ms-auto">+ Accounting Voucher</a>
                    <a href="{{ route($rolePrefix . '.vouchers.create', array_merge($routeParams, ['type' => 'expense'])) }}"
                      class="btn btn-danger">+ Expense Voucher</a>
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
            <h5 class="card-title mb-0">{{ $rolePrefix === 'billing' ? 'Current Cash Balance' : 'Current Account Balances' }}</h5>
            @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.reports.vouchers'))
              <a href="{{ route($rolePrefix . '.reports.vouchers') }}" class="btn btn-outline-primary btn-sm">View Report</a>
            @endif
          </div>
          <div class="card-body">
            <div class="row g-3">
              @foreach (($rolePrefix === 'billing' ? collect($balances['accounts'] ?? [])->where('type', 'cash') : collect($balances['accounts'] ?? [])) as $account)
                <div class="col-md-4">
                  <div class="border rounded p-3 h-100">
                    <div class="fw-semibold">{{ $account['name'] }}</div>
                    <div class="small text-muted">Opening: {{ $money($account['opening_balance']) }}</div>
                    <div class="small text-muted">Journal Activity: {{ $money($account['journal_balance']) }}</div>
                    <div class="mt-2 fw-bold">{{ $money($account['current_balance']) }}</div>
                  </div>
                </div>
              @endforeach
            </div>

            @if ($canManageVouchers && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.opening-balances'))
              <form method="POST" action="{{ route($rolePrefix . '.vouchers.opening-balances', $routeParams) }}"
                class="mt-4 confirm-accounting-submit" data-confirm-title="Update opening balances?"
                data-confirm-text="The selected cash, bank, and UPI opening balances will be saved.">
                @csrf
                <div class="row g-3">
                  @foreach ($rolePrefix === 'billing' ? $paymentAccounts->where('ledger_type', 'cash') : $paymentAccounts as $account)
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
              <th>Category</th>
              <th>Ledger</th>
              <th>Payment Account</th>
              <th class="text-end">Taxable</th>
              <th class="text-end">GST %</th>
              <th class="text-end">GST</th>
              <th class="text-end">TDS</th>
              <th class="text-end">Net</th>
              <th class="text-end">Total</th>
              <th>Mode</th>
              <th>Party / Vendor</th>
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
                  <span class="badge bg-{{ $badgeClass($voucher->type) }}">
                    {{ ucfirst($voucher->type) }}
                  </span>
                </td>
                <td>{{ $voucher->category_label }}</td>
                <td>{{ optional($voucher->ledger)->name }}</td>
                <td>{{ optional($voucher->paymentAccount)->name ?: strtoupper($voucher->payment_mode) }}</td>
                <td class="text-end">{{ number_format((float) $voucher->effective_taxable_amount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $voucher->effective_gst_percent, 2) }}</td>
                <td class="text-end">{{ number_format((float) $voucher->effective_gst_amount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $voucher->effective_tds_amount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $voucher->net_amount_after_tds, 2) }}</td>
                <td class="text-end fw-semibold">{{ number_format((float) $voucher->amount, 2) }}</td>
                <td>{{ strtoupper($voucher->payment_mode) }}</td>
                <td>{{ $voucher->display_party_name }}</td>
                <td>{{ $voucher->receiver_gstin ?: '-' }}</td>
                <td>{{ $voucher->reference_number ?: '-' }}</td>
                <td>
                  @if ($voucher->attachment_path)
                    <a href="{{ \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.attachment') ? route($rolePrefix . '.vouchers.attachment', array_merge($routeParams, ['voucher' => $voucher->id])) : asset('storage/' . $voucher->attachment_path) }}" target="_blank">View</a>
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
                    @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.print'))
                      <a href="{{ route($rolePrefix . '.vouchers.print', array_merge($routeParams, ['voucher' => $voucher])) }}"
                        class="btn btn-sm btn-outline-dark" target="_blank">Print</a>
                    @endif
                    @if ($canManageVouchers && !$voucher->is_system_generated)
                      <a href="{{ route($rolePrefix . '.vouchers.edit', array_merge($routeParams, ['voucher' => $voucher])) }}"
                        class="btn btn-sm btn-outline-primary">Edit</a>
                      <form action="{{ route($rolePrefix . '.vouchers.destroy', array_merge($routeParams, ['voucher' => $voucher])) }}"
                        method="POST" class="confirm-delete-voucher">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                      </form>
                    @elseif ($voucher->is_system_generated)
                      <span class="badge bg-label-info">Invoice Linked</span>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="19" class="text-center">No vouchers found.</td>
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

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const withSweetAlert = typeof Swal !== 'undefined';

      document.querySelectorAll('.confirm-delete-voucher').forEach(form => {
        form.addEventListener('submit', function(event) {
          if (!withSweetAlert) {
            if (!window.confirm('Delete this voucher?')) {
              event.preventDefault();
            }
            return;
          }

          event.preventDefault();
          Swal.fire({
            title: 'Delete voucher?',
            text: 'This will remove the voucher and its journal lines.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-danger me-2',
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

      document.querySelectorAll('.confirm-accounting-submit').forEach(form => {
        form.addEventListener('submit', function(event) {
          if (!withSweetAlert) {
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
