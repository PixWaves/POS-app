@extends('layouts/layoutMaster')

@section('title', 'Purchase Needed')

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
          <h4 class="mb-1">Purchase Needed</h4>
          <p class="text-muted mb-0">Low-stock and out-of-stock products that need replenishment.</p>
        </div>
        <a href="{{ route('admin.inventory.purchase-orders.index') }}" class="btn btn-label-primary">Purchase Orders</a>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card h-100 border shadow-none">
        <div class="card-body">
          <div class="text-muted">Items To Replenish</div>
          <h3 class="mb-0">{{ number_format((int) ($summary->total_items ?? 0)) }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card h-100 border shadow-none">
        <div class="card-body">
          <div class="text-muted">Out Of Stock</div>
          <h3 class="mb-0 text-danger">{{ number_format((int) ($summary->out_of_stock_items ?? 0)) }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card h-100 border shadow-none">
        <div class="card-body">
          <div class="text-muted">Suggested Qty</div>
          <h3 class="mb-0">{{ number_format((float) ($summary->suggested_qty ?? 0), 0) }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card h-100 border shadow-none">
        <div class="card-body">
          <div class="text-muted">Estimated Cost</div>
          <h3 class="mb-0 text-primary">{{ $money($summary->estimated_cost ?? 0) }}</h3>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control"
                value="{{ $filters['search'] }}" placeholder="Product, Item Code, model">
            </div>
            <div class="col-md-4">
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
            <div class="col-md-4 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="{{ route('admin.inventory.purchase-needed.index') }}" class="btn btn-label-secondary">Reset</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card border shadow-none h-100">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Branch Wise Summary</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Branch</th>
                <th class="text-end">Items</th>
                <th class="text-end">Out</th>
                <th class="text-end">Qty</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($branchWise as $branch)
                <tr>
                  <td>{{ $branch->branch_name ?: 'Unassigned' }}</td>
                  <td class="text-end">{{ number_format((int) $branch->total_items) }}</td>
                  <td class="text-end text-danger">{{ number_format((int) $branch->out_of_stock_items) }}</td>
                  <td class="text-end">{{ number_format((float) $branch->suggested_qty, 0) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center text-muted">No low-stock branches found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-8">
      <div class="card border shadow-none">
        <div class="card-header border-bottom">
          <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Low Stock Items</h5>
            <span class="text-muted small">Select items and generate a purchase order draft.</span>
          </div>
        </div>
        <form method="POST" action="{{ route('admin.inventory.purchase-needed.generate-po') }}">
          @csrf
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 40px;"><input type="checkbox" id="selectAllItems"></th>
                  <th>Product</th>
                  <th>Branch</th>
                  <th>Item Code</th>
                  <th>Model</th>
                  <th class="text-end">Stock</th>
                  <th class="text-end">Reorder</th>
                  <th class="text-end">Need Qty</th>
                  <th class="text-end">Unit Cost</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  @php
                    $neededQty = max((int) $item->reorder_level - (int) $item->current_stock, 0);
                  @endphp
                  <tr>
                    <td>
                      <input type="checkbox" name="items[]" value="{{ $item->id }}" class="item-checkbox">
                    </td>
                    <td class="fw-semibold">{{ $item->name }}</td>
                    <td>{{ optional($item->branch)->name ?: 'Unassigned' }}</td>
                    <td>{{ $item->item_code ?: '-' }}</td>
                    <td>{{ $item->model_no ?: '-' }}</td>
                    <td class="text-end {{ (float) $item->current_stock <= 0 ? 'text-danger fw-semibold' : '' }}">
                      {{ number_format((float) $item->current_stock, 0) }}
                    </td>
                    <td class="text-end">{{ number_format((float) $item->reorder_level, 0) }}</td>
                    <td class="text-end">{{ number_format($neededQty > 0 ? $neededQty : 1, 0) }}</td>
                    <td class="text-end">{{ number_format((float) $item->purchase_price, 2) }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="text-center text-muted py-5">No low-stock products found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="card-body border-top d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <div>
              @if (method_exists($items, 'links'))
                {{ $items->links() }}
              @endif
            </div>
            <button type="submit" class="btn btn-primary">Generate Purchase Order</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const selectAll = document.getElementById('selectAllItems');
      if (!selectAll) {
        return;
      }

      selectAll.addEventListener('change', function() {
        document.querySelectorAll('.item-checkbox').forEach(checkbox => {
          checkbox.checked = selectAll.checked;
        });
      });
    });
  </script>
@endsection
