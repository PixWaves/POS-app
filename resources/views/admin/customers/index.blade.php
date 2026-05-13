{{-- resources/views/admin/customers/index.blade.php --}}
@extends('layouts/layoutMaster')

@section('title', 'Customers')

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
  @endphp

  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <div>
        <h4 class="mb-1">Customers</h4>
        <p class="mb-0 text-muted">Customer master and purchase history</p>
      </div>
    </div>

    <div class="card-body border-bottom">
      <form method="GET">
        <div class="row g-3">
          <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control"
              placeholder="Search by name / phone / email / GSTIN">
          </div>
          <div class="col-md-2">
            <button class="btn btn-primary">Search</button>
          </div>
        </div>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-bordered align-middle mb-0">
        <thead>
          <tr>
            <th>Customer</th>
            <th>Phone</th>
            <th>Tax Details</th>
            <th>Total Purchase</th>
            <th>Pending</th>
            <th>Invoices</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse($customers as $customer)
            <tr>
              <td>
                <div class="fw-semibold">{{ $customer->name }}</div>
                <small class="text-muted">{{ $customer->email }}</small>
              </td>
              <td>{{ $customer->phone }}</td>
              <td>
                <div>GSTIN: {{ $customer->gstin ?: '-' }}</div>
                <div>PAN: {{ $customer->pan ?: '-' }}</div>
              </td>
              <td>₹ {{ number_format((float) ($customer->total_purchase ?? 0), 2) }}</td>
              <td class="text-danger">₹ {{ number_format((float) ($customer->total_pending ?? 0), 2) }}</td>
              <td>{{ $customer->invoices_count }}</td>
              <td>
                @if ($customer->status)
                  <span class="badge bg-label-success">Active</span>
                @else
                  <span class="badge bg-label-secondary">Inactive</span>
                @endif
              </td>
              <td>
                <a href="{{ route($rolePrefix . '.customers.show', $customer->id) }}" class="btn btn-sm btn-primary">
                  View
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center py-4">No customers found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="card-footer">
      {{ $customers->links() }}
    </div>
  </div>
@endsection
