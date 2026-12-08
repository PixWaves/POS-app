@extends('layouts/layoutMaster')

@section('title', ($partyLabel ?? 'Dealer') . ' Details')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">{{ $dealer->business_name }}</h4>
          <p class="text-muted mb-0">{{ $dealer->dealer_code }}</p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
          <a href="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.index', $routeParams) }}" class="btn btn-label-secondary">Back</a>
          @if (($partyType ?? 'dealer') === 'dealer' && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.create'))
            <a href="{{ route($rolePrefix . '.invoice-payments.create', $routeParams + ['dealer_id' => $dealer->id]) }}"
              class="btn btn-label-info">Add Collection</a>
          @endif
          @if ($canManageDealers)
            <a href="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.edit', $routeParams + ['dealer' => $dealer->id]) }}"
              class="btn btn-primary">Edit</a>
            <form method="POST" action="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.destroy', $routeParams + ['dealer' => $dealer->id]) }}"
              onsubmit="return confirm('Delete this {{ strtolower($partyLabel ?? 'dealer') }}?')">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-label-danger">Delete</button>
            </form>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header"><h5 class="mb-0">{{ $partyLabel ?? 'Dealer' }} Info</h5></div>
        <div class="card-body">
          <div class="mb-2"><strong>Branch:</strong> {{ $dealer->branch?->name ?: 'Shared' }}</div>
          <div class="mb-2"><strong>Contact:</strong> {{ $dealer->contact_person ?: '-' }}</div>
          <div class="mb-2"><strong>Phone:</strong> {{ $dealer->phone ?: '-' }}</div>
          <div class="mb-2"><strong>Email:</strong> {{ $dealer->email ?: '-' }}</div>
          <div class="mb-2"><strong>GSTIN:</strong> {{ $dealer->gstin ?: '-' }}</div>
          <div class="mb-2"><strong>PAN:</strong> {{ $dealer->pan_no ?: '-' }}</div>
          <div class="mb-2"><strong>State:</strong> {{ $dealer->state ?: '-' }}</div>
          <div class="mb-2"><strong>City:</strong> {{ $dealer->city ?: '-' }}</div>
          <div class="mb-2"><strong>Status:</strong>
            <span class="badge bg-label-{{ $dealer->status ? 'success' : 'danger' }}">
              {{ $dealer->status ? 'Active' : 'Inactive' }}
            </span>
          </div>
          @if ($dealer->application_path)
            <div class="mt-3">
              <a href="{{ asset('storage/' . $dealer->application_path) }}" target="_blank" class="btn btn-sm btn-label-primary">
                View {{ $partyLabel ?? 'Dealer' }} Application
              </a>
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header"><h5 class="mb-0">Credit Details</h5></div>
        <div class="card-body">
          <div class="mb-2"><strong>Opening Balance:</strong> {{ number_format((float) $creditDetails['opening_balance'], 2) }}</div>
          <div class="mb-2"><strong>Credit Limit:</strong> {{ number_format((float) $creditDetails['credit_limit'], 2) }}</div>
          <div class="mb-2"><strong>Pending Invoices:</strong> {{ number_format((float) $creditDetails['invoice_pending'], 2) }}</div>
          <div class="mb-2"><strong>Current Outstanding:</strong> {{ number_format((float) $creditDetails['current_outstanding'], 2) }}</div>
          <div class="mb-2"><strong>Available Credit:</strong> {{ number_format((float) $creditDetails['available_credit'], 2) }}</div>
          <div class="mb-2"><strong>Terms (Days):</strong> {{ $dealer->payment_terms_days ?? 0 }}</div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header"><h5 class="mb-0">{{ ($partyType ?? 'dealer') === 'vendor' ? 'Purchase Summary' : 'Sales Summary' }}</h5></div>
        <div class="card-body">
          <div class="mb-2"><strong>Total Invoices:</strong> {{ (int) ($salesSummary->invoice_count ?? 0) }}</div>
          <div class="mb-2"><strong>Total Sales:</strong> {{ number_format((float) ($salesSummary->total_sales ?? 0), 2) }}</div>
          <div class="mb-2"><strong>Total Paid:</strong> {{ number_format((float) ($salesSummary->total_paid ?? 0), 2) }}</div>
          <div class="mb-2"><strong>Total Pending:</strong> {{ number_format((float) ($salesSummary->total_pending ?? 0), 2) }}</div>
          <div class="mt-3">
            <strong>Billing Address</strong>
            <div class="text-muted">{!! nl2br(e($dealer->billing_address ?: '-')) !!}</div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ ($partyType ?? 'dealer') === 'vendor' ? 'Purchase Details' : 'Sales Details' }}</h5></div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Invoice No</th>
                <th>Date</th>
                <th>Branch</th>
                <th class="text-end">Grand Total</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Pending</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($invoices as $invoice)
                <tr>
                  <td>{{ $invoice->document_no }}</td>
                  <td>{{ optional($invoice->document_date)->format('d-m-Y') }}</td>
                  <td>{{ $invoice->branch?->name ?: '-' }}</td>
                  <td class="text-end">{{ number_format((float) $invoice->grand_total, 2) }}</td>
                  <td class="text-end">{{ number_format((float) $invoice->paid_amount, 2) }}</td>
                  <td class="text-end">{{ number_format((float) $invoice->pending_amount, 2) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">No invoice history found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">
          {{ $invoices->links() }}
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h5 class="mb-0">Stock Details</h5></div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Item</th>
                <th>Model</th>
                <th>HSN</th>
                <th class="text-end">Qty Sold</th>
                <th class="text-end">Taxable</th>
                <th class="text-end">Line Total</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($stockSummary as $row)
                <tr>
                  <td>{{ $row->item_name }}</td>
                  <td>{{ $row->model_number }}</td>
                  <td>{{ $row->hsn_code }}</td>
                  <td class="text-end">{{ number_format((float) $row->total_qty, 2) }}</td>
                  <td class="text-end">{{ number_format((float) $row->taxable_total, 2) }}</td>
                  <td class="text-end">{{ number_format((float) $row->line_total, 2) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">No dealer stock movement from invoices yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h5 class="mb-0">Payment History</h5></div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Date</th>
                <th>Invoice</th>
                <th>Branch</th>
                <th>Mode</th>
                <th class="text-end">Amount</th>
                <th>Reference</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($paymentHistory as $payment)
                <tr>
                  <td>{{ optional($payment->payment_date)->format('d-m-Y') }}</td>
                  <td>{{ $payment->invoice?->document_no ?: '-' }}</td>
                  <td>{{ $payment->branch?->name ?: '-' }}</td>
                  <td>{{ strtoupper($payment->payment_mode ?: '-') }}</td>
                  <td class="text-end">{{ number_format((float) $payment->amount, 2) }}</td>
                  <td>{{ $payment->reference_number ?: '-' }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">No dealer payment history found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">
          {{ $paymentHistory->links() }}
        </div>
      </div>
    </div>
  </div>
@endsection
