@extends('layouts/layoutMaster')
@section('title', 'Inventory Item View')
@section('content')
@php($rolePrefix = auth()->user()->hasRole('Store Manager') ? 'store-manager' : 'admin')
<div class="row g-4">
  <div class="col-12"><div class="card"><div class="card-header d-flex justify-content-between"><h4 class="mb-0">{{ $item->name }}</h4><a href="{{ route($rolePrefix . '.inventory.items.edit', $item) }}" class="btn btn-primary">Edit</a></div>
    <div class="card-body">
      <div class="row g-3 mb-4">
        <div class="col-md-3"><strong>Model No</strong><div>{{ $item->model_no ?: '-' }}</div></div>
        <div class="col-md-3"><strong>HSN/SAC</strong><div>{{ $item->hsn_sac_code ?: '-' }}</div></div>
        <div class="col-md-3"><strong>List Price</strong><div>{{ number_format((float) $item->sales_price, 2) }}</div></div>
        <div class="col-md-3"><strong>Current Stock</strong><div>{{ number_format((float) $item->current_stock, 0) }}</div></div>
      </div>
      <div class="table-responsive">
        <table class="table table-bordered">
          <thead><tr><th>Branch</th><th>Opening Qty</th><th>Opening Value</th><th>Closing Qty</th><th>Closing Value</th><th>Display Qty</th><th>Spares Qty</th></tr></thead>
          <tbody>
            @foreach($branchStocks as $stock)
              <tr>
                <td>{{ $stock->branch->name ?? '-' }}</td>
                <td>{{ number_format((float) $stock->opening_qty, 0) }}</td>
                <td>{{ number_format((float) $stock->opening_value, 2) }}</td>
                <td>{{ number_format((float) $stock->closing_qty, 0) }}</td>
                <td>{{ number_format((float) $stock->closing_value, 2) }}</td>
                <td>{{ number_format((float) $stock->display_qty, 0) }}</td>
                <td>{{ number_format((float) $stock->spares_qty, 0) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div></div>
</div>
@endsection
