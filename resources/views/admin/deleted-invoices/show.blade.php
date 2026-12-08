@extends('layouts/layoutMaster')

@section('title', 'Deleted Invoice Details')

@section('content')
  @php
    $snapshot = $deletedInvoice->invoice_snapshot ?? [];
    $products = collect($deletedInvoice->product_details ?? []);
    $movements = collect($deletedInvoice->stock_movement_details ?? []);
    $restored = collect($deletedInvoice->restored_stock_details ?? []);
  @endphp

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h4 class="mb-1">{{ $deletedInvoice->invoice_number }}</h4>
      <p class="text-body-secondary mb-0">
        {{ $deletedInvoice->invoice_type === 'tax_invoice' ? 'Deleted Tax Invoice' : 'Deleted Proforma Invoice' }}
      </p>
    </div>
    <a href="{{ route('admin.deleted-invoices.index') }}" class="btn btn-label-secondary">
      <i class="icon-base ti tabler-arrow-left me-1"></i>Back to deleted invoices
    </a>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-7">
      <div class="card h-100">
        <div class="card-header"><h5 class="mb-0">Deletion audit</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">Invoice Type</dt>
            <dd class="col-sm-8">{{ $deletedInvoice->invoice_type === 'tax_invoice' ? 'Tax Invoice' : 'Proforma Invoice' }}</dd>
            <dt class="col-sm-4">Deleted By</dt>
            <dd class="col-sm-8">{{ $deletedInvoice->deleter?->name ?: 'Deleted user' }}</dd>
            <dt class="col-sm-4">Deleted At</dt>
            <dd class="col-sm-8">{{ $deletedInvoice->deleted_on?->format('d/m/Y h:i:s A') ?: '-' }}</dd>
            <dt class="col-sm-4">Deletion Reason</dt>
            <dd class="col-sm-8 mb-0" style="white-space: pre-wrap">{{ $deletedInvoice->deletion_reason }}</dd>
          </dl>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card h-100">
        <div class="card-header"><h5 class="mb-0">Original invoice snapshot</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-5">Customer</dt>
            <dd class="col-7">{{ data_get($snapshot, 'customer_name', '-') ?: '-' }}</dd>
            <dt class="col-5">Document Date</dt>
            <dd class="col-7">{{ data_get($snapshot, 'document_date', '-') ?: '-' }}</dd>
            <dt class="col-5">GSTIN</dt>
            <dd class="col-7">{{ data_get($snapshot, 'customer_gstin', '-') ?: '-' }}</dd>
            <dt class="col-5">Grand Total</dt>
            <dd class="col-7 fw-semibold">{{ number_format((float) data_get($snapshot, 'grand_total', 0), 2) }}</dd>
            <dt class="col-5">Status</dt>
            <dd class="col-7 mb-0">{{ ucfirst((string) data_get($snapshot, 'status', '-')) }}</dd>
          </dl>
        </div>
      </div>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">Product details</h5></div>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Model Number</th><th>Product</th><th>Price Type</th><th class="text-end">Quantity</th><th class="text-end">Unit Price</th><th class="text-end">Line Total</th></tr></thead>
        <tbody>
          @forelse ($products as $product)
            <tr>
              <td>{{ data_get($product, 'model_no', '-') ?: '-' }}</td>
              <td>{{ data_get($product, 'product_name', '-') ?: '-' }}</td>
              <td>{{ \App\Services\ProductPriceService::TYPES[data_get($product, 'price_type', 'listing_price')] ?? 'Listing Price' }}</td>
              <td class="text-end">{{ number_format((float) data_get($product, 'qty', 0), 2) }}</td>
              <td class="text-end">{{ number_format((float) data_get($product, 'unit_price', 0), 2) }}</td>
              <td class="text-end">{{ number_format((float) data_get($product, 'line_total', 0), 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-body-secondary py-4">No product snapshot was recorded.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Restored stock details</h5>
      <span class="badge bg-label-{{ $restored->isNotEmpty() ? 'success' : 'secondary' }}">
        {{ $restored->isNotEmpty() ? 'Stock restored' : 'No stock restoration required' }}
      </span>
    </div>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Model Number</th><th>Product</th><th class="text-end">Quantity Restored</th><th class="text-end">Before</th><th class="text-end">After</th><th>Reverse Movement</th></tr></thead>
        <tbody>
          @forelse ($restored as $line)
            <tr>
              <td>{{ data_get($line, 'model_number', '-') ?: '-' }}</td>
              <td>{{ data_get($line, 'product_name', '-') ?: '-' }}</td>
              <td class="text-end">{{ number_format((float) data_get($line, 'quantity', 0), 2) }}</td>
              <td class="text-end">{{ number_format((float) data_get($line, 'stock_before', 0), 2) }}</td>
              <td class="text-end">{{ number_format((float) data_get($line, 'stock_after', 0), 2) }}</td>
              <td>#{{ data_get($line, 'reverse_movement_id', '-') }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-body-secondary py-4">This invoice did not reserve or deduct tracked stock.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h5 class="mb-0">Original stock movement snapshot ({{ $movements->count() }})</h5></div>
    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead><tr><th>ID</th><th>Product ID</th><th>Type</th><th class="text-end">Quantity</th><th class="text-end">Balance</th><th>Date/Time</th></tr></thead>
        <tbody>
          @forelse ($movements as $movement)
            <tr>
              <td>#{{ data_get($movement, 'id', '-') }}</td>
              <td>{{ data_get($movement, 'product_id', '-') }}</td>
              <td>{{ data_get($movement, 'movement_type', '-') }}</td>
              <td class="text-end">{{ number_format((float) data_get($movement, 'qty', 0), 2) }}</td>
              <td class="text-end">{{ number_format((float) data_get($movement, 'balance_qty', 0), 2) }}</td>
              <td>{{ data_get($movement, 'movement_at', data_get($movement, 'created_at', '-')) }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-body-secondary py-4">No related stock movements were recorded.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
