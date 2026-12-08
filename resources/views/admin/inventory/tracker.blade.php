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
  $canViewPurchaseAmount = $rolePrefix !== 'billing';
@endphp

@section('title', 'Inventory Tracker')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h4 class="mb-1">Inventory Tracker</h4>
          <p class="text-muted mb-0">See stock added, sold, current stock, and time-wise movements.</p>
        </div>
        <a href="{{ route($rolePrefix . '.inventory.items.index', $branchParam) }}" class="btn btn-label-secondary">
          Back to Inventory
        </a>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card border shadow-none">
        <div class="card-body">
          <small class="text-muted">Products</small>
          <h3 class="mb-0">{{ number_format($summary['product_count'] ?? 0) }}</h3>
        </div>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card border shadow-none">
        <div class="card-body">
          <small class="text-muted">Available Items</small>
          <h3 class="mb-0">{{ number_format($summary['available_stock_count'] ?? 0) }}</h3>
        </div>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card border shadow-none">
        <div class="card-body">
          <small class="text-muted">Current Stock</small>
          <h3 class="mb-0">{{ number_format($summary['stock_count'] ?? 0, 2) }}</h3>
        </div>
      </div>
    </div>

    @if ($canViewPurchaseAmount)
      <div class="col-md-3">
        <div class="card border shadow-none">
          <div class="card-body">
            <small class="text-muted">Stock Value</small>
            <h3 class="mb-0">{{ number_format($summary['stock_value'] ?? 0, 2) }}</h3>
          </div>
        </div>
      </div>
    @endif

    <div class="col-md-6">
      <div class="card border shadow-none">
        <div class="card-body">
          <small class="text-muted">Total Stock Added</small>
          <h3 class="mb-0">{{ number_format((float) ($receivedSummary ?? 0), 2) }}</h3>
        </div>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card border shadow-none">
        <div class="card-body">
          <small class="text-muted">Total Stock Sold / Moved Out</small>
          <h3 class="mb-0">{{ number_format((float) ($soldSummary ?? 0), 2) }}</h3>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card border shadow-none h-100">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Branch Summary</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-striped align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Branch</th>
                <th>Code</th>
                <th>Received</th>
                <th>Current</th>
                @if ($canViewPurchaseAmount)
                  <th>Stock Value</th>
                @endif
              </tr>
            </thead>
            <tbody>
              @forelse($branchWise as $row)
                <tr>
                  <td>{{ $row->name }}</td>
                  <td>{{ $row->code ?: '-' }}</td>
                  <td>{{ number_format((float) $row->received_qty, 0) }}</td>
                  <td>{{ number_format((float) $row->current_qty, 0) }}</td>
                  @if ($canViewPurchaseAmount)
                    <td>{{ number_format((float) $row->stock_value, 2) }}</td>
                  @endif
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $canViewPurchaseAmount ? 5 : 4 }}" class="text-center py-4 text-muted">No branch summary found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card border shadow-none h-100">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Recent Stock Activity</h5>
        </div>
        <div class="card-body">
          @forelse($recentMovements as $movement)
            <div class="d-flex justify-content-between align-items-start border rounded p-3 mb-3">
              <div>
                <div class="fw-semibold">{{ $movement->product->name ?? '-' }}</div>
                <small class="text-muted">
                  {{ ucfirst(str_replace('_', ' ', $movement->movement_type)) }}
                  · {{ $movement->branch->name ?? '-' }}
                </small>
              </div>
              <div class="text-end">
                <div class="fw-semibold">{{ number_format((float) $movement->qty, 0) }}</div>
                <small class="text-muted">{{ optional($movement->movement_at)->format('d-m-Y h:i A') }}</small>
              </div>
            </div>
          @empty
            <div class="text-muted">No recent stock activity found.</div>
          @endforelse
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Low Stock Items</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-striped align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Item</th>
                <th>Branch</th>
                <th>Model</th>
                <th>Current Stock</th>
                <th>Reorder Level</th>
              </tr>
            </thead>
            <tbody>
              @forelse($lowStockProducts as $product)
                <tr>
                  <td>{{ $product->name }}</td>
                  <td>{{ optional($product->branch)->name ?? '-' }}</td>
                  <td>{{ $product->model_no ?: '-' }}</td>
                  <td>{{ number_format((float) $product->current_stock, 0) }}</td>
                  <td>{{ number_format((float) $product->reorder_level, 0) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center py-4 text-muted">No low stock items found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
