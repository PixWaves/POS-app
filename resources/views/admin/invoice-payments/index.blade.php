@extends('layouts/layoutMaster')

@section('title', 'Payment Entries')

@section('content')
  @php
    $money = fn ($value) => number_format((float) $value, 2);
  @endphp

  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <h4 class="mb-1">Payment Entries</h4>
          <p class="text-muted mb-0">Customer, dealer, and reseller payment history with pending dues.</p>
        </div>

        @if ($canManagePayments)
          <a href="{{ route($rolePrefix . '.invoice-payments.create', $routeParams) }}" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i>
            Add Payment Entry
          </a>
        @endif
      </div>
    </div>

    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Entries</div>
          <h3 class="mb-0">{{ number_format((int) ($summary->total_entries ?? 0)) }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Total Collection</div>
          <h3 class="mb-0">{{ $money($summary->total_amount ?? 0) }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Pending Invoices</div>
          <h3 class="mb-0">{{ number_format((int) ($pendingInvoiceCount ?? 0)) }}</h3>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form method="GET" class="row g-3">
            @if (!$isBranchRestricted)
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

            <div class="col-md-3">
              <label class="form-label">Dealer / Reseller Filter</label>
              <select name="dealer_id" class="form-select">
                <option value="">All Parties</option>
                @foreach ($dealers as $dealer)
                  <option value="{{ $dealer->id }}" @selected((string) request('dealer_id') === (string) $dealer->id)>
                    {{ $dealer->dealer_code }} - {{ $dealer->business_name }}
                  </option>
                @endforeach
              </select>
            </div>

            <div class="col-md-2">
              <label class="form-label">Mode</label>
              <select name="payment_mode" class="form-select">
                <option value="">All</option>
                @foreach (['CASH', 'UPI', 'BANK', 'ONLINE', 'CARD', 'CHEQUE'] as $mode)
                  <option value="{{ $mode }}" @selected(request('payment_mode') === $mode)>{{ $mode }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-md-2">
              <label class="form-label">From</label>
              <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
            </div>

            <div class="col-md-2">
              <label class="form-label">To</label>
              <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
            </div>

            <div class="col-md-3">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control"
                value="{{ request('search') }}" placeholder="Invoice no / customer / dealer / reference">
            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary w-100">Filter</button>
              <a href="{{ url()->current() }}" class="btn btn-label-secondary">Reset</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h5 class="mb-0">Payment History</h5>
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Date</th>
                <th>Invoice</th>
                <th>Customer / Dealer</th>
                <th>Branch</th>
                <th>Mode</th>
                <th class="text-end">Amount</th>
                <th>Reference</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($payments as $payment)
                <tr>
                  <td>{{ optional($payment->payment_date)->format('d-m-Y') }}</td>
                  <td>{{ $payment->invoice?->document_no ?: '-' }}</td>
                  <td>{{ $payment->dealer?->business_name ?: ($payment->invoice?->customer_name ?: '-') }}</td>
                  <td>{{ $payment->branch?->name ?: '-' }}</td>
                  <td>{{ strtoupper($payment->payment_mode ?: '-') }}</td>
                  <td class="text-end">{{ $money($payment->amount) }}</td>
                  <td>{{ $payment->reference_number ?: '-' }}</td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.show'))
                        <a href="{{ route($rolePrefix . '.invoice-payments.show', $routeParams + ['invoice_payment' => $payment->id]) }}"
                          class="btn btn-sm btn-label-info"><i class="icon-base ti tabler-eye me-1"></i>View</a>
                      @endif
                      @if ($canManagePayments && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.edit'))
                        <a href="{{ route($rolePrefix . '.invoice-payments.edit', $routeParams + ['invoice_payment' => $payment->id]) }}"
                          class="btn btn-sm btn-primary"><i class="icon-base ti tabler-edit me-1"></i>Edit</a>
                      @endif
                      @if ($canManagePayments && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.destroy'))
                        <form method="POST"
                          action="{{ route($rolePrefix . '.invoice-payments.destroy', $routeParams + ['invoice_payment' => $payment->id]) }}"
                          onsubmit="return confirm('Delete this payment entry?')">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-label-danger">
                            <i class="icon-base ti tabler-trash me-1"></i>Delete
                          </button>
                        </form>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">No payment entries found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">
          {{ $payments->links() }}
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h5 class="mb-0">Pending Dues List</h5>
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Invoice</th>
                <th>Date</th>
                <th>Due Date</th>
                <th>Customer / Dealer</th>
                <th>Branch</th>
                <th class="text-end">Grand Total</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Pending</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($pendingInvoices as $invoice)
                <tr>
                  <td>{{ $invoice->document_no }}</td>
                  <td>{{ optional($invoice->document_date)->format('d-m-Y') }}</td>
                  <td class="{{ $invoice->due_date?->isBefore(today()) ? 'text-danger fw-semibold' : '' }}">{{ $invoice->due_date?->format('d-m-Y') ?: '-' }}</td>
                  <td>{{ $invoice->dealer?->business_name ?: ($invoice->customer_name ?: '-') }}</td>
                  <td>{{ $invoice->branch?->name ?: '-' }}</td>
                  <td class="text-end">{{ $money($invoice->grand_total) }}</td>
                  <td class="text-end text-success">{{ $money($invoice->paid_amount) }}</td>
                  <td class="text-end text-danger">{{ $money($invoice->pending_amount) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">No pending invoices found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
