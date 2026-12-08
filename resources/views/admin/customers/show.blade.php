{{-- resources/views/admin/customers/show.blade.php --}}
@extends('layouts/layoutMaster')

@section('title', 'Customer Details')

@section('content')
  @php
    if (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } else {
        $rolePrefix = 'admin';
    }

    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
  @endphp

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <h4 class="mb-3">{{ $customer->name }}</h4>
          <div class="mb-2"><strong>Phone:</strong> {{ $customer->phone ?: '-' }}</div>
          <div class="mb-2"><strong>Email:</strong> {{ $customer->email ?: '-' }}</div>
          <div class="mb-2"><strong>GSTIN:</strong> {{ $customer->gstin ?: '-' }}</div>
          <div class="mb-2"><strong>PAN:</strong> {{ $customer->pan ?: '-' }}</div>
          <div class="mb-2"><strong>State:</strong> {{ $customer->state ?: '-' }}</div>
          <div class="mb-2"><strong>Billing Address:</strong><br>{{ $customer->billing_address ?: '-' }}</div>
          <div><strong>Shipping Address:</strong><br>{{ $customer->shipping_address ?: '-' }}</div>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="card">
            <div class="card-body">
              <small>Total Purchase</small>
              <h5 class="mb-0">{{ $currencySymbol }} {{ number_format($summary['total_purchase'], 2) }}</h5>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card">
            <div class="card-body">
              <small>Total Paid</small>
              <h5 class="mb-0">{{ $currencySymbol }} {{ number_format($summary['total_paid'], 2) }}</h5>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card">
            <div class="card-body">
              <small>Pending</small>
              <h5 class="mb-0 text-danger">{{ $currencySymbol }} {{ number_format($summary['total_pending'], 2) }}</h5>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card">
            <div class="card-body">
              <small>Invoices</small>
              <h5 class="mb-0">{{ $summary['invoice_count'] }}</h5>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="mb-0">Invoice History</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered mb-0">
            <thead>
              <tr>
                <th>Invoice No</th>
                <th>Date</th>
                <th>Status</th>
                <th>Payment</th>
                <th>Total</th>
                <th>Pending</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse($customer->invoices as $invoice)
                <tr>
                  <td>{{ $invoice->document_no }}</td>
                  <td>{{ optional($invoice->document_date)->format('d-m-Y') }}</td>
                  <td><span class="badge bg-label-info">{{ ucfirst($invoice->status) }}</span></td>
                  <td>
                    <span
                      class="badge bg-label-{{ $invoice->payment_status === 'paid' ? 'success' : ($invoice->payment_status === 'partial' ? 'warning' : 'danger') }}">
                      {{ ucfirst($invoice->payment_status) }}
                    </span>
                  </td>
                  <td>{{ $currencySymbol }} {{ number_format($invoice->grand_total, 2) }}</td>
                  <td>{{ $currencySymbol }} {{ number_format($invoice->pending_amount, 2) }}</td>
                  <td>
                    <a href="{{ route($rolePrefix . '.invoices.show', $rolePrefix === 'admin' ? ['invoice' => $invoice->id] : ['branch' => $invoice->branch_id ?: request()->route('branch'), 'invoice' => $invoice->id]) }}"
                      class="btn btn-sm btn-outline-primary">
                      View
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="text-center py-4">No invoice history found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
