@extends('layouts.layoutMaster')
@section('title', 'AMC Report')
@section('content')
  @php
    $totals = $totals ?? (object) ['total_subscriptions' => 0, 'active_subscriptions' => 0, 'total_amount' => 0, 'active_amount' => 0];
  @endphp
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
      <h3 class="mb-1">AMC Report</h3>
      <p class="text-muted mb-0">Subscription count and amount for the selected period.</p>
    </div>
    <a href="{{ route('amc-contracts.index') }}" class="btn btn-label-secondary">All Subscriptions</a>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      <form class="row g-3">
        <div class="col-md-3">
          <label class="form-label">From Date</label>
          <input type="date" name="from_date" class="form-control" value="{{ $fromDate }}">
        </div>
        <div class="col-md-3">
          <label class="form-label">To Date</label>
          <input type="date" name="to_date" class="form-control" value="{{ $toDate }}">
        </div>
        <div class="col-md-3">
          <label class="form-label">Branch</label>
          <select name="branch_id" class="form-select">
            <option value="">All Branches</option>
            @foreach ($branches as $branch)
              <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="">All statuses</option>
            @foreach (['active', 'expired', 'cancelled', 'renewed'] as $status)
              <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12">
          <button class="btn btn-primary">Apply Filters</button>
        </div>
      </form>
    </div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-md-3">
      <div class="card h-100"><div class="card-body">
        <span class="text-muted d-block mb-1">Total Subscriptions</span>
        <h4 class="mb-0">{{ number_format((int) $totals->total_subscriptions) }}</h4>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card h-100"><div class="card-body">
        <span class="text-muted d-block mb-1">Active Subscriptions</span>
        <h4 class="mb-0 text-success">{{ number_format((int) $totals->active_subscriptions) }}</h4>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card h-100"><div class="card-body">
        <span class="text-muted d-block mb-1">Total Amount</span>
        <h4 class="mb-0">₹{{ number_format((float) $totals->total_amount, 2) }}</h4>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card h-100"><div class="card-body">
        <span class="text-muted d-block mb-1">Active Amount</span>
        <h4 class="mb-0 text-success">₹{{ number_format((float) $totals->active_amount, 2) }}</h4>
      </div></div>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Contract</th>
            <th>Customer</th>
            <th>Product / Model</th>
            <th>Period</th>
            <th class="text-end">Amount</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($contracts as $contract)
            <tr>
              <td>
                <strong>{{ $contract->contract_no }}</strong>
                <div class="small text-muted">{{ $contract->branch?->name }}</div>
              </td>
              <td>{{ $contract->customer?->name }}</td>
              <td>{{ $contract->product_name }}<div class="small text-muted">{{ $contract->model_number }}</div></td>
              <td>{{ $contract->start_date?->format('d M Y') }} – {{ $contract->end_date?->format('d M Y') }}</td>
              <td class="text-end">₹{{ number_format((float) $contract->amount, 2) }}</td>
              <td><span class="badge bg-label-{{ $contract->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($contract->status) }}</span></td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center py-5 text-muted">No AMC subscriptions found for this period.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="card-footer">{{ $contracts->links() }}</div>
  </div>
@endsection
