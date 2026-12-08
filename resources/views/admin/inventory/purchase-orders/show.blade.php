@extends('layouts/layoutMaster')

@section('title', 'Purchase Order Details')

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
      <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <div>
          <h4 class="mb-1">{{ $purchaseOrder->po_number }}</h4>
          <p class="text-muted mb-0">Branch-wise purchase order details.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <a href="{{ route('admin.inventory.purchase-orders.edit', $purchaseOrder->id) }}"
            class="btn btn-label-primary">Edit</a>
          @if ($purchaseOrder->status !== 'received')
            <form method="POST" action="{{ route('admin.inventory.purchase-orders.receive', $purchaseOrder->id) }}">
              @csrf
              <button type="submit" class="btn btn-success">Mark Received</button>
            </form>
          @endif
          <a href="{{ route('admin.inventory.purchase-orders.index') }}" class="btn btn-label-secondary">Back</a>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card border shadow-none h-100">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Order Details</h5>
        </div>
        <div class="card-body">
          <div class="mb-3"><small class="text-muted d-block">PO Number</small>
            <div class="fw-semibold">{{ $purchaseOrder->po_number }}</div>
          </div>
          <div class="mb-3"><small class="text-muted d-block">PO Date</small>
            <div class="fw-semibold">{{ optional($purchaseOrder->po_date)->format('d-m-Y') }}</div>
          </div>
          <div class="mb-3"><small class="text-muted d-block">Branch</small>
            <div class="fw-semibold">{{ optional($purchaseOrder->branch)->name ?: '-' }}</div>
          </div>
          <div class="mb-3"><small class="text-muted d-block">Vendor</small>
            <div class="fw-semibold">{{ $purchaseOrder->vendor_name ?: '-' }}</div>
          </div>
          <div class="mb-3"><small class="text-muted d-block">Status</small>
            <span
              class="badge bg-label-{{ $purchaseOrder->status === 'received' ? 'success' : ($purchaseOrder->status === 'cancelled' ? 'danger' : ($purchaseOrder->status === 'draft' ? 'warning' : 'primary')) }}">
              {{ ucfirst($purchaseOrder->status) }}
            </span>
          </div>
          <div class="mb-3"><small class="text-muted d-block">Created By</small>
            <div class="fw-semibold">{{ optional($purchaseOrder->creator)->name ?: '-' }}</div>
          </div>
          <div><small class="text-muted d-block">Remarks</small>
            <div>{{ $purchaseOrder->remarks ?: '-' }}</div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card border shadow-none">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Order Items</h5>
        </div>
        <div class="card-body table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Product</th>
                <th>Item Code</th>
                <th>Model</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Unit Cost</th>
                <th class="text-end">Amount</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($purchaseOrder->items as $item)
                <tr>
                  <td>{{ $item->product_name_snapshot }}</td>
                  <td>{{ optional($item->product)->item_code ?: '-' }}</td>
                  <td>{{ $item->model_no_snapshot ?: '-' }}</td>
                  <td class="text-end">{{ number_format((float) $item->qty, 0) }}</td>
                  <td class="text-end">{{ number_format((float) $item->unit_cost, 2) }}</td>
                  <td class="text-end">{{ number_format((float) $item->amount, 2) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center text-muted">No purchase items found.</td>
                </tr>
              @endforelse
            </tbody>
            <tfoot>
              <tr>
                <th colspan="3" class="text-end">Totals</th>
                <th class="text-end">{{ number_format((float) $purchaseOrder->total_qty, 0) }}</th>
                <th></th>
                <th class="text-end">{{ $money($purchaseOrder->subtotal) }}</th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <div class="d-flex justify-content-end mt-3">
        <form method="POST" action="{{ route('admin.inventory.purchase-orders.destroy', $purchaseOrder->id) }}"
          onsubmit="return confirm('Delete this purchase order?');">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-outline-danger">Delete Purchase Order</button>
        </form>
      </div>
    </div>
  </div>
@endsection
