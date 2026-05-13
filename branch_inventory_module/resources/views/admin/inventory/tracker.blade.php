@extends('layouts/layoutMaster')
@section('title', 'Inventory Tracker')
@section('content')
<div class="row g-4">
  <div class="col-12">@include('components.app-alerts')</div>
  <div class="col-md-3"><div class="card"><div class="card-body"><small>Products</small><h4>{{ number_format($summary['product_count'] ?? 0) }}</h4></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><small>Available Stock Items</small><h4>{{ number_format($summary['available_stock_count'] ?? 0) }}</h4></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><small>Total Stock Qty</small><h4>{{ number_format($summary['stock_count'] ?? 0, 0) }}</h4></div></div></div>
  <div class="col-md-3"><div class="card"><div class="card-body"><small>Total Stock Value</small><h4>{{ number_format($summary['stock_value'] ?? 0, 2) }}</h4></div></div></div>

  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Branch Wise Stock Summary</h5></div>
      <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
          <thead><tr><th>Branch</th><th>Type</th><th>Opening Qty</th><th>Closing Qty</th><th>Closing Value</th><th>Display Qty</th><th>Spares Qty</th></tr></thead>
          <tbody>
            @foreach($branchWise as $row)
              <tr>
                <td>{{ $row->name }}</td>
                <td>{{ ucfirst($row->branch_type) }}</td>
                <td>{{ number_format((float) $row->opening_qty, 0) }}</td>
                <td>{{ number_format((float) $row->closing_qty, 0) }}</td>
                <td>{{ number_format((float) $row->closing_value, 2) }}</td>
                <td>{{ number_format((float) $row->display_qty, 0) }}</td>
                <td>{{ number_format((float) $row->spares_qty, 0) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header"><h5 class="mb-0">Location Type Summary</h5></div>
      <div class="card-body">
        @foreach($locationTypeSummary as $row)
          <div class="border rounded p-3 mb-3">
            <div class="fw-semibold">{{ ucfirst($row->branch_type) }}</div>
            <div class="small text-muted">Qty: {{ number_format((float) $row->total_qty, 0) }}</div>
            <div class="small text-muted">Value: {{ number_format((float) $row->total_value, 2) }}</div>
          </div>
        @endforeach
        <hr>
        <div><strong>Sold Qty:</strong> {{ number_format((float) ($salesStats->sold_qty ?? 0), 0) }}</div>
        <div><strong>Sold Product Count:</strong> {{ number_format((float) ($salesStats->sold_product_count ?? 0), 0) }}</div>
        <div><strong>Total Income:</strong> {{ number_format((float) ($salesStats->total_income ?? 0), 2) }}</div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><h5 class="mb-0">High Moving Products</h5></div>
      <div class="card-body table-responsive">
        <table class="table table-sm table-bordered"><thead><tr><th>Item</th><th>Model</th><th>Qty</th><th>Income</th></tr></thead><tbody>
          @foreach($highMovingProducts as $product)
            <tr><td>{{ $product->name }}</td><td>{{ $product->model_no }}</td><td>{{ number_format((float) $product->total_qty, 0) }}</td><td>{{ number_format((float) $product->total_income, 2) }}</td></tr>
          @endforeach
        </tbody></table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header"><h5 class="mb-0">Low Stock Products</h5></div>
      <div class="card-body table-responsive">
        <table class="table table-sm table-bordered"><thead><tr><th>Item</th><th>Model</th><th>Branch</th><th>Stock</th><th>Reorder</th></tr></thead><tbody>
          @foreach($lowStockProducts as $product)
            <tr><td>{{ $product->name }}</td><td>{{ $product->model_no }}</td><td>{{ $product->branch_name }}</td><td>{{ number_format((float) $product->current_stock, 0) }}</td><td>{{ number_format((float) $product->reorder_level, 0) }}</td></tr>
          @endforeach
        </tbody></table>
      </div>
    </div>
  </div>
</div>
@endsection
