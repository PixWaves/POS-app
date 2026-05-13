@extends('layouts/layoutMaster')
@php
  $rolePrefix = 'admin';

  if (auth()->user()->hasRole('Directors')) {
      $rolePrefix = 'directors';
  } elseif (auth()->user()->hasRole('Accounts')) {
      $rolePrefix = 'accounts';
  } elseif (auth()->user()->hasRole('Store Manager')) {
      $rolePrefix = 'store-manager';
  } elseif (auth()->user()->hasRole('Billing')) {
      $rolePrefix = 'billing';
  } elseif (auth()->user()->hasRole('Sales')) {
      $rolePrefix = 'sales';
  } elseif (auth()->user()->hasRole('CRM')) {
      $rolePrefix = 'crm';
  } elseif (auth()->user()->hasRole('Delivery')) {
      $rolePrefix = 'delivery';
  }

  $branchParam = request()->route('branch') ? ['branch' => request()->route('branch')] : [];

  $canManageInventory = in_array($rolePrefix, ['admin', 'store-manager'], true);
@endphp
@section('title', 'Stock Transfers')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h4 class="mb-1">Stock Transfers</h4>
          <p class="text-muted mb-0">Branch-to-branch stock movement history.</p>
        </div>

        @if ($canManageInventory)
          <a href="{{ route($rolePrefix . '.inventory.transfers.create', $branchParam) }}" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i> New Transfer
          </a>
        @endif
      </div>
    </div>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                placeholder="Transfer No">
            </div>

            <div class="col-md-4">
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

            <div class="col-md-4 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="{{ url()->current() }}" class="btn btn-label-secondary">Reset</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Transfer No</th>
                <th>Date & Time</th>
                <th>From</th>
                <th>To</th>
                <th>Status</th>
                <th>Created By</th>
                <th>Total Items</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($transfers as $transfer)
                <tr>
                  <td class="fw-semibold">{{ $transfer->transfer_no }}</td>
                  <td>{{ optional($transfer->transfer_at)->format('d-m-Y h:i A') }}</td>
                  <td><span class="badge bg-label-danger">{{ optional($transfer->fromBranch)->name ?? '-' }}</span></td>
                  <td><span class="badge bg-label-success">{{ optional($transfer->toBranch)->name ?? '-' }}</span></td>
                  <td>
                    <span
                      class="badge bg-label-{{ $transfer->status === 'completed' ? 'success' : ($transfer->status === 'draft' ? 'warning' : 'danger') }}">
                      {{ ucfirst($transfer->status) }}
                    </span>
                  </td>
                  <td>{{ optional($transfer->creator)->name ?? '-' }}</td>
                  <td>{{ $transfer->items_count ?? 0 }}</td>
                  <td class="text-end">
                    <a href="{{ route($rolePrefix . '.inventory.transfers.show', array_merge($branchParam, ['transfer' => $transfer->id])) }}"
                      class="btn btn-sm btn-label-info">View</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">No stock transfers found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="card-body border-top">
          {{ $transfers->links() }}
        </div>
      </div>
    </div>
  </div>
@endsection
