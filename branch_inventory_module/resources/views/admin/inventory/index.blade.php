@extends('layouts/layoutMaster')
@section('title', 'Inventory Items')
@section('content')
@php
  $rolePrefix = auth()->user()->hasRole('Billing') ? 'billing' : (auth()->user()->hasRole('Sales') ? 'sales' : (auth()->user()->hasRole('Store Manager') ? 'store-manager' : 'admin'));
@endphp
<div class="row g-4">
  <div class="col-12">@include('components.app-alerts')</div>

  <div class="col-md-3"><div class="card"><div class="card-body"><small>Total Closing Qty</small><h4>{{ number_format($summary['total_stock'] ?? 0, 0) }}</h4></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><small>Total Stock Value</small><h4>{{ number_format($summary['total_stock_value'] ?? 0, 2) }}</h4></div></div></div>
  <div class="col-md-2"><div class="card"><div class="card-body"><small>Showroom</small><h4>{{ number_format($summary['showroom_stock'] ?? 0, 0) }}</h4></div></div></div>
  <div class="col-md-2"><div class="card"><div class="card-body"><small>Warehouse</small><h4>{{ number_format($summary['warehouse_stock'] ?? 0, 0) }}</h4></div></div></div>
  <div class="col-md-2"><div class="card"><div class="card-body"><small>Spares</small><h4>{{ number_format($summary['spares_stock'] ?? 0, 0) }}</h4></div></div></div>

  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <h4 class="mb-1">Branch Wise Inventory</h4>
          <small class="text-muted">Maintain Chennai and Coimbatore showroom, warehouse and spares separately.</small>
        </div>
        <div class="d-flex gap-2">
          <a href="{{ route($rolePrefix . '.inventory.import.create') }}" class="btn btn-label-info">Import</a>
          <a href="{{ route($rolePrefix . '.inventory.items.export-excel', request()->query()) }}" class="btn btn-label-success">Excel Export</a>
          <a href="{{ route($rolePrefix . '.inventory.items.create') }}" class="btn btn-primary">Add Item</a>
        </div>
      </div>
      <div class="card-body">
        <form method="GET" class="row g-3 mb-4">
          <div class="col-md-5"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search item name, model no, HSN, barcode"></div>
          <div class="col-md-3">
            <select name="branch_id" class="form-select">
              <option value="">All Branches</option>
              @foreach($branches as $branch)
                <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-2">
            <select name="status" class="form-select">
              <option value="">All Status</option>
              <option value="1" @selected(request('status') === '1')>Active</option>
              <option value="0" @selected(request('status') === '0')>Inactive</option>
            </select>
          </div>
          <div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div>
        </form>

        <div class="table-responsive">
          <table class="table table-bordered align-middle">
            <thead>
              <tr>
                <th>Item</th>
                <th>Model</th>
                <th>List Price</th>
                <th>Total Stock</th>
                <th>Branch Details</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($items as $item)
                @php($stocks = $branchStockRows[$item->id] ?? collect())
                <tr>
                  <td>
                    <strong>{{ $item->name }}</strong><br>
                    <small class="text-muted">HSN: {{ $item->hsn_sac_code ?: '-' }}</small>
                  </td>
                  <td>{{ $item->model_no ?: '-' }}</td>
                  <td>{{ number_format((float) $item->sales_price, 2) }}</td>
                  <td>{{ number_format((float) $item->current_stock, 0) }}</td>
                  <td style="min-width: 420px;">
                    @forelse($stocks as $stock)
                      <div class="border rounded p-2 mb-2">
                        <div class="fw-semibold">{{ $stock->branch_name }}</div>
                        <div class="small text-muted">Open: {{ number_format((float) $stock->opening_qty, 0) }} | Close: {{ number_format((float) $stock->closing_qty, 0) }} | Value: {{ number_format((float) $stock->closing_value, 2) }}</div>
                        <div class="small text-muted">Display: {{ number_format((float) $stock->display_qty, 0) }} | Spares: {{ number_format((float) $stock->spares_qty, 0) }}</div>
                      </div>
                    @empty
                      <span class="text-muted">No branch stock added.</span>
                    @endforelse
                  </td>
                  <td>
                    <span class="badge {{ $item->status ? 'bg-label-success' : 'bg-label-danger' }}">{{ $item->status ? 'Active' : 'Inactive' }}</span>
                  </td>
                  <td>
                    <div class="d-flex flex-column gap-2">
                      <a href="{{ route($rolePrefix . '.inventory.items.show', $item) }}" class="btn btn-sm btn-label-primary">View</a>
                      <a href="{{ route($rolePrefix . '.inventory.items.edit', $item) }}" class="btn btn-sm btn-label-warning">Edit</a>
                      <form method="POST" action="{{ route($rolePrefix . '.inventory.items.toggle-status', $item) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-label-info w-100">{{ $item->status ? 'Deactivate' : 'Activate' }}</button></form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted">No inventory items found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="mt-3">{{ $items->links() }}</div>
      </div>
    </div>
  </div>
</div>
@endsection
