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

@section('title', 'Inventory Item View')

@section('content')
<div class="row g-4">
  <div class="col-12">
    @include('components.app-alerts')
  </div>

  <div class="col-12">
    <div class="card border shadow-none">
      <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h4 class="mb-1">{{ $item->name }}</h4>
          <p class="text-muted mb-0">Branch-wise item details and stock history.</p>
        </div>

        <div class="d-flex gap-2">
          @if($canManageInventory)
            <a href="{{ route($rolePrefix . '.inventory.items.edit', array_merge($branchParam, ['item' => $item->id])) }}"
               class="btn btn-primary">
              Edit
            </a>
          @endif
          <a href="{{ route($rolePrefix . '.inventory.items.index', $branchParam) }}"
             class="btn btn-label-secondary">
            Back
          </a>
        </div>
      </div>

      <div class="card-body">
        <div class="row g-4 mb-4">
          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Branch</small>
              <div class="fw-semibold">{{ optional($item->branch)->name ?: '-' }}</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Model No</small>
              <div class="fw-semibold">{{ $item->model_no ?: '-' }}</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Purchase Price</small>
              <div class="fw-semibold">{{ number_format((float)$item->purchase_price, 2) }}</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Selling Price</small>
              <div class="fw-semibold">{{ number_format((float)$item->sales_price, 2) }}</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">MRP</small>
              <div class="fw-semibold">{{ number_format((float)($item->mrp ?? 0), 2) }}</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Received Stock</small>
              <div class="fw-semibold">{{ number_format((float)$item->opening_stock, 0) }}</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Current Stock</small>
              <div class="fw-semibold">{{ number_format((float)$item->current_stock, 0) }}</div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Status</small>
              <div class="fw-semibold">{{ $item->status ? 'Active' : 'Inactive' }}</div>
            </div>
          </div>
        </div>

        <div class="card border shadow-none">
          <div class="card-header border-bottom">
            <h5 class="mb-0">Recent Stock History</h5>
          </div>
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Date & Time</th>
                  <th>Type</th>
                  <th>Qty</th>
                  <th>Balance</th>
                  <th>Notes</th>
                </tr>
              </thead>
              <tbody>
                @forelse($movements as $movement)
                  <tr>
                    <td>{{ optional($movement->movement_at)->format('d-m-Y h:i A') }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $movement->movement_type)) }}</td>
                    <td>{{ number_format((float)$movement->qty, 0) }}</td>
                    <td>{{ number_format((float)$movement->balance_qty, 0) }}</td>
                    <td>{{ $movement->notes ?: '-' }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center py-4 text-muted">No stock history found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
@endsection
