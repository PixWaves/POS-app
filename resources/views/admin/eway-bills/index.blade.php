@extends('layouts/layoutMaster')

@section('title', 'E-Way Bills')

@section('content')
  <div class="row g-4">
    <div class="col-12">@include('components.app-alerts')</div>

    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-3">
      <div>
        <h4 class="mb-1">E-Way Bills</h4>
        <p class="text-muted mb-0">Prepare, submit, track, print, and filter E-Way Bills linked to tax invoices.</p>
      </div>
      @if ($canManage)
        <a href="{{ route('eway-bills.create') }}" class="btn btn-primary">Create E-Way Bill</a>
      @endif
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="mb-1">Working Process</h5>
          <p class="text-muted mb-0">1. Save and test the API under Company Setup. 2. Select an invoice. 3. Verify destination, HSN, value, and transport details. 4. Generate through the API or record the portal-generated 12/14-digit number. 5. Print or download the final document.</p>
        </div>
        <div class="card-body border-bottom">
          <form class="row g-3" method="GET" action="{{ route('eway-bills.index') }}">
            <div class="col-lg-4">
              <label class="form-label">Search</label>
              <input name="search" value="{{ request('search') }}" class="form-control"
                placeholder="Document, invoice, customer, or E-Way Bill no.">
            </div>
            <div class="col-md-3 col-lg-2">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach (\App\Models\EwayBill::STATUSES as $value => $label)
                  <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3 col-lg-2">
              <label class="form-label">Branch</label>
              @if ($isBranchRestricted)
                <input type="hidden" name="branch_id" value="{{ $activeBranchId }}">
                <input class="form-control" value="{{ $branches->first()?->name ?: 'Current Branch' }}" readonly>
              @else
                <select name="branch_id" class="form-select">
                  <option value="">All branches</option>
                  @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                  @endforeach
                </select>
              @endif
            </div>
            <div class="col-md-3 col-lg-2">
              <label class="form-label">From Date</label>
              <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control">
            </div>
            <div class="col-md-3 col-lg-2">
              <label class="form-label">To Date</label>
              <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control">
            </div>
            <div class="col-12 d-flex gap-2">
              <button class="btn btn-label-primary">Apply Filters</button>
              <a href="{{ route('eway-bills.index') }}" class="btn btn-label-secondary">Reset</a>
            </div>
          </form>
        </div>

        <div class="table-responsive">
          <table class="table align-middle">
            <thead>
              <tr>
                <th>Document</th>
                <th>Invoice</th>
                <th>Branch</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Items</th>
                <th>Status</th>
                <th>E-Way Bill No.</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              @forelse ($ewayBills as $bill)
                <tr>
                  <td class="fw-semibold">{{ $bill->document_no }}</td>
                  <td>{{ $bill->invoice?->document_no ?: '-' }}</td>
                  <td>{{ $bill->branch?->name ?: 'Unassigned' }}</td>
                  <td>{{ $bill->customer_name }}</td>
                  <td>{{ $bill->document_date->format('d-m-Y') }}</td>
                  <td>{{ $bill->items_count }}</td>
                  <td>
                    <span class="badge bg-label-{{ $bill->status === 'generated' ? 'success' : ($bill->status === 'failed' ? 'danger' : 'primary') }}">
                      {{ \App\Models\EwayBill::STATUSES[$bill->status] ?? ucfirst($bill->status) }}
                    </span>
                  </td>
                  <td>{{ $bill->eway_bill_no ?: '-' }}</td>
                  <td class="text-nowrap">
                    <a href="{{ route('eway-bills.show', $bill) }}" class="btn btn-sm btn-label-info">View</a>
                    @if ($canManage && ! in_array($bill->status, ['generated', 'cancelled'], true))
                      <a href="{{ route('eway-bills.edit', $bill) }}" class="btn btn-sm btn-primary">Edit</a>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="9" class="text-center text-muted py-5">No E-Way Bills found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-footer">{{ $ewayBills->links() }}</div>
      </div>
    </div>
  </div>
@endsection
