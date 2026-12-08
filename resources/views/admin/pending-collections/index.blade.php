@extends('layouts/layoutMaster')

@section('title', 'Pending Collections')

@section('content')
  @php
    $money = fn ($value) => number_format((float) $value, 2);
    $invoiceRoute = fn ($invoice) => route(
        $rolePrefix . '.invoices.show',
        $routeParams + ['invoice' => $invoice->id],
    );
  @endphp

  <div class="row g-4">
    <div class="col-12">@include('components.app-alerts')</div>

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <h4 class="mb-1">Pending Collections</h4>
          <p class="text-muted mb-0">Invoices stay here until their full pending amount is collected.</p>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card h-100"><div class="card-body">
        <div class="text-muted">Pending Invoices</div>
        <h3 class="mb-0">{{ number_format((int) ($summary['invoice_count'] ?? 0)) }}</h3>
      </div></div>
    </div>
    <div class="col-md-4">
      <div class="card h-100"><div class="card-body">
        <div class="text-muted">Pending Amount</div>
        <h3 class="mb-0 text-danger">{{ $money($summary['pending_total'] ?? 0) }}</h3>
      </div></div>
    </div>
    <div class="col-md-4">
      <div class="card h-100"><div class="card-body">
        <div class="text-muted">Overdue Invoices</div>
        <h3 class="mb-0 text-warning">{{ number_format((int) ($summary['overdue_count'] ?? 0)) }}</h3>
      </div></div>
    </div>

    <div class="col-12">
      <div class="card"><div class="card-body">
        <form method="GET" class="row g-3">
          @if (! $isBranchRestricted)
            <div class="col-md-3">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="">All Branches</option>
                @foreach ($branches as $branch)
                  <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                @endforeach
              </select>
            </div>
          @endif
          <div class="col-md-5">
            <label class="form-label">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control"
              placeholder="Invoice no, customer, mobile, dealer code or name">
          </div>
          <div class="col-md-3 d-flex align-items-end gap-2">
            <button class="btn btn-primary" type="submit">Filter</button>
            <a href="{{ url()->current() }}" class="btn btn-label-secondary">Reset</a>
          </div>
        </form>
      </div></div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Invoice / Customer</th>
                <th>Due Details</th>
                <th class="text-end">Invoice</th>
                <th class="text-end">Received</th>
                <th class="text-end">Pending</th>
                <th>Latest Feedback</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($invoices as $invoice)
                @php
                  $dueDate = $invoice->due_date;
                  $isOverdue = $dueDate?->isBefore(today()) ?? false;
                  $latest = $invoice->latestCollectionFollowup;
                  $paymentCreateRoute = \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.create')
                    ? route($rolePrefix . '.invoice-payments.create', $routeParams + ['invoice_id' => $invoice->id])
                    : null;
                @endphp
                <tr>
                  <td style="min-width:220px">
                    <a href="{{ $invoiceRoute($invoice) }}" class="fw-semibold">{{ $invoice->document_no }}</a>
                    <div>{{ $invoice->dealer?->business_name ?: $invoice->customer_name }}</div>
                    <small class="text-muted">{{ $invoice->customer_phone ?: '-' }} · {{ $invoice->branch?->name ?: '-' }}</small>
                  </td>
                  <td style="min-width:145px">
                    <div>Invoice: {{ optional($invoice->document_date)->format('d-m-Y') }}</div>
                    @if ($dueDate)
                      <div class="fw-semibold text-{{ $isOverdue ? 'danger' : 'body' }}">Due: {{ $dueDate->format('d-m-Y') }}</div>
                      <span class="badge bg-label-{{ $isOverdue ? 'danger' : 'info' }}">{{ $isOverdue ? 'Overdue' : 'Credit' }}</span>
                    @else
                      <span class="badge bg-label-secondary">No credit due date</span>
                    @endif
                  </td>
                  <td class="text-end">{{ $money($invoice->grand_total) }}</td>
                  <td class="text-end text-success">{{ $money($invoice->paid_amount) }}</td>
                  <td class="text-end text-danger fw-semibold">{{ $money($invoice->pending_amount) }}</td>
                  <td style="min-width:230px">
                    @if ($latest)
                      <div class="fw-semibold">{{ ucwords(str_replace('_', ' ', $latest->contact_status)) }}</div>
                      <div>{{ \Illuminate\Support\Str::limit($latest->feedback, 100) }}</div>
                      <small class="text-muted">
                        {{ optional($latest->contacted_at)->format('d-m-Y h:i A') }} by {{ $latest->creator?->name ?: 'User' }}
                        @if ($latest->next_follow_up_date) · Next: {{ $latest->next_follow_up_date->format('d-m-Y') }} @endif
                      </small>
                    @else
                      <span class="text-muted">No feedback yet</span>
                    @endif
                  </td>
                  <td class="text-end" style="min-width:185px">
                    <div class="d-flex flex-column gap-2 align-items-end">
                      @if ($paymentCreateRoute)
                        <a href="{{ $paymentCreateRoute }}" class="btn btn-sm btn-success">Record Collection</a>
                      @endif
                      <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#feedback-{{ $invoice->id }}">
                        Update Feedback
                      </button>
                      @if ($invoice->collectionFollowups->isNotEmpty())
                        <button class="btn btn-sm btn-label-info" type="button" data-bs-toggle="collapse" data-bs-target="#history-{{ $invoice->id }}">
                          History ({{ $invoice->collectionFollowups->count() }})
                        </button>
                      @endif
                    </div>
                  </td>
                </tr>
                <tr class="collapse" id="feedback-{{ $invoice->id }}">
                  <td colspan="7" class="bg-light-subtle">
                    <form method="POST" action="{{ route($rolePrefix . '.pending-collections.feedback', $routeParams + ['invoice' => $invoice->id]) }}" class="row g-3">
                      @csrf
                      <div class="col-md-3">
                        <label class="form-label">Contact Result</label>
                        <select name="contact_status" class="form-select" required>
                          @foreach (['contacted' => 'Contacted', 'no_answer' => 'No Answer', 'promised' => 'Payment Promised', 'disputed' => 'Invoice Disputed', 'callback' => 'Call Back', 'other' => 'Other'] as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">Feedback</label>
                        <textarea name="feedback" class="form-control" rows="2" maxlength="3000" required placeholder="Contact result, payment promise, or reason for delay"></textarea>
                      </div>
                      <div class="col-md-2">
                        <label class="form-label">Next Follow-up</label>
                        <input type="date" name="next_follow_up_date" class="form-control">
                      </div>
                      <div class="col-md-1 d-flex align-items-end">
                        <button class="btn btn-primary w-100" type="submit">Save</button>
                      </div>
                    </form>
                  </td>
                </tr>
                @if ($invoice->collectionFollowups->isNotEmpty())
                  <tr class="collapse" id="history-{{ $invoice->id }}">
                    <td colspan="7" class="bg-light-subtle">
                      <div class="fw-semibold mb-2">Feedback History</div>
                      @foreach ($invoice->collectionFollowups as $followup)
                        <div class="border-start border-primary ps-3 mb-3">
                          <div class="fw-semibold">{{ ucwords(str_replace('_', ' ', $followup->contact_status)) }} · {{ optional($followup->contacted_at)->format('d-m-Y h:i A') }}</div>
                          <div>{{ $followup->feedback }}</div>
                          <small class="text-muted">By {{ $followup->creator?->name ?: 'User' }}@if($followup->next_follow_up_date) · Next follow-up {{ $followup->next_follow_up_date->format('d-m-Y') }}@endif</small>
                        </div>
                      @endforeach
                    </td>
                  </tr>
                @endif
              @empty
                <tr><td colspan="7" class="text-center py-5 text-muted">No pending invoices. All collections are complete.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">{{ $invoices->links() }}</div>
      </div>
    </div>
  </div>
@endsection
