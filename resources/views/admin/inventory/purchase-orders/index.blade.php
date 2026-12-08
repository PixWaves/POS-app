@extends('layouts/layoutMaster')

@section('title', 'Purchase Orders')

@section('content')
  @php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . number_format((float) $value, 2);
  @endphp

  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h4 class="mb-1">Purchase Orders</h4>
          <p class="text-muted mb-0">Create and track branch-wise purchase orders.</p>
        </div>
        <a href="{{ route('admin.inventory.purchase-orders.create') }}" class="btn btn-primary">New Purchase Order</a>
      </div>
    </div>

    @if ($setupRequired)
      <div class="col-12">
        <div class="alert alert-warning mb-0">
          Purchase order storage is not migrated yet. Run <code>php artisan migrate</code> to save purchase orders.
        </div>
      </div>
    @endif

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control"
                value="{{ $filters['search'] }}" placeholder="PO number or vendor">
            </div>
            <div class="col-md-3">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="">All Branches</option>
                @foreach ($branches as $branch)
                  <option value="{{ $branch->id }}" @selected((string) $filters['branch_id'] === (string) $branch->id)>
                    {{ $branch->name }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="">All Status</option>
                @foreach (['draft', 'ordered', 'received', 'cancelled'] as $status)
                  <option value="{{ $status }}" @selected((string) $filters['status'] === $status)>{{ ucfirst($status) }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="{{ route('admin.inventory.purchase-orders.index') }}" class="btn btn-label-secondary">Reset</a>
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
                <th>PO Number</th>
                <th>Date</th>
                <th>Branch</th>
                <th>Vendor</th>
                <th>Status</th>
                <th>Items</th>
                <th class="text-end">Total Qty</th>
                <th class="text-end">Subtotal</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($orders as $order)
                <tr>
                  <td class="fw-semibold">{{ $order->po_number }}</td>
                  <td>{{ optional($order->po_date)->format('d-m-Y') }}</td>
                  <td>{{ optional($order->branch)->name ?: '-' }}</td>
                  <td>{{ $order->vendor_name ?: '-' }}</td>
                  <td>
                    <span
                      class="badge bg-label-{{ $order->status === 'received' ? 'success' : ($order->status === 'cancelled' ? 'danger' : ($order->status === 'draft' ? 'warning' : 'primary')) }}">
                      {{ ucfirst($order->status) }}
                    </span>
                  </td>
                  <td>{{ $order->items_count ?? optional($order->items)->count() }}</td>
                  <td class="text-end">{{ number_format((float) $order->total_qty, 0) }}</td>
                  <td class="text-end">{{ $money($order->subtotal) }}</td>
                  <td class="text-end">
                    <a href="{{ route('admin.inventory.purchase-orders.show', $order->id) }}"
                      class="btn btn-sm btn-label-info">View</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="text-center text-muted py-5">
                    {{ $setupRequired ? 'Purchase order setup is pending migration.' : 'No purchase orders found.' }}
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if (method_exists($orders, 'links'))
          <div class="card-body border-top">
            {{ $orders->links() }}
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection
