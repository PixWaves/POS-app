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

@section('title', 'Stock Movement Audit')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div>
        <h4 class="mb-1">Stock Movement Audit</h4>
        <p class="text-muted mb-0">Complete branch-wise inventory change history.</p>
      </div>
    </div>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-3">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control" value="{{ request('search') }}"
                placeholder="Product / Item Code / Model / Notes">
            </div>
            <div class="col-md-2">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="">All</option>
                @foreach ($branches as $branch)
                  <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>
                    {{ $branch->name }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Product</label>
              <select name="product_id" class="form-select">
                <option value="">All</option>
                @foreach ($products as $product)
                  <option value="{{ $product->id }}" @selected((string) request('product_id') === (string) $product->id)>
                    {{ $product->name }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Movement Type</label>
              <select name="movement_type" class="form-select">
                <option value="">All</option>
                @foreach ($movementTypes as $type)
                  <option value="{{ $type }}" @selected(request('movement_type') === $type)>
                    {{ ucwords(str_replace('_', ' ', $type)) }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-1">
              <label class="form-label">From</label>
              <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-1">
              <label class="form-label">To</label>
              <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-1 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100">Go</button>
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
                <th>Date & Time</th>
                <th>Product</th>
                <th>Branch</th>
                <th>Type</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Balance</th>
                <th>From → To</th>
                <th>Reference</th>
                <th>Performed By</th>
                <th>Notes</th>
              </tr>
            </thead>
            <tbody>
              @forelse($movements as $movement)
                @php
                  $typeClass = match ($movement->movement_type) {
                      'transfer_in', 'purchase', 'opening', 'return' => 'success',
                      'transfer_out', 'sale' => 'danger',
                      'adjustment' => 'warning',
                      default => 'secondary',
                  };
                @endphp
                <tr>
                  <td>{{ optional($movement->movement_at)->format('d-m-Y h:i A') }}</td>
                  <td>
                    <div class="fw-semibold">{{ optional($movement->product)->name ?? '-' }}</div>
                    <small class="text-muted">{{ optional($movement->product)->item_code ?? '-' }} @if (optional($movement->product)->model_no)
                        | {{ $movement->product->model_no }}
                      @endif
                    </small>
                  </td>
                  <td>{{ optional($movement->branch)->name ?? '-' }}</td>
                  <td><span
                      class="badge bg-label-{{ $typeClass }}">{{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}</span>
                  </td>
                  <td class="text-end">{{ number_format((float) $movement->qty, 0) }}</td>
                  <td class="text-end">{{ number_format((float) $movement->balance_qty, 0) }}</td>
                  <td>
                    @if ($movement->from_branch_id || $movement->to_branch_id)
                      <small>{{ optional($movement->fromBranch)->name ?? '-' }} →
                        {{ optional($movement->toBranch)->name ?? '-' }}</small>
                    @else
                      -
                    @endif
                  </td>
                  <td>
                    @if ($movement->reference_type && $movement->reference_id)
                      <small class="text-muted">{{ class_basename($movement->reference_type) }}
                        #{{ $movement->reference_id }}</small>
                    @else
                      -
                    @endif
                  </td>
                  <td>{{ optional($movement->performer)->name ?? (optional($movement->creator)->name ?? '-') }}</td>
                  <td>{{ $movement->notes ?: '-' }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="10" class="text-center py-5 text-muted">No stock movement records found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="card-body border-top">
          {{ $movements->links() }}
        </div>
      </div>
    </div>
  </div>
@endsection
