@extends('layouts/layoutMaster')

@php
  $rolePrefix = 'admin';

  if (auth()->user()->hasRole('Directors')) {
      $rolePrefix = 'directors';
  } elseif (auth()->user()->hasRole('Accounts')) {
      $rolePrefix = 'accounts';
  } elseif (auth()->user()->hasRole('Auditor')) {
      $rolePrefix = 'auditor';
  } elseif (auth()->user()->hasRole('Store Manager')) {
      $rolePrefix = 'store-manager';
  } elseif (auth()->user()->hasRole('Billing')) {
      $rolePrefix = 'billing';
  } elseif (auth()->user()->hasRole('Sales')) {
      $rolePrefix = 'sales';
  }

  $branchParam = request()->route('branch') ? ['branch' => request()->route('branch')] : [];
  $canManageInventory = in_array($rolePrefix, ['admin', 'store-manager'], true);
  $canViewPurchaseAmount = $rolePrefix !== 'billing';
  $canViewCategoryModule = in_array($rolePrefix, ['admin', 'directors', 'accounts', 'auditor', 'store-manager', 'billing', 'sales'], true);
  $exportParams = array_merge(
      $branchParam,
      request()->only(['search', 'branch_id', 'stock_status', 'category_id']),
  );
@endphp

@section('title', 'Inventory')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1 fw-semibold">Inventory</h4>
          <p class="text-muted mb-0 fs-6">Branch-wise stock visibility with simple counts and pricing.</p>
        </div>

        <div class="d-flex flex-wrap gap-2">
          <a href="{{ route($rolePrefix . '.inventory.tracker', $branchParam) }}" class="btn btn-label-info rounded-pill">
            <i class="icon-base ti tabler-chart-bar me-1"></i> Tracker
          </a>

          <a href="{{ route($rolePrefix . '.inventory.movements.index', $branchParam) }}"
            class="btn btn-label-warning rounded-pill">
            <i class="icon-base ti tabler-history me-1"></i> Movements
          </a>

          <a href="{{ route($rolePrefix . '.inventory.transfers.index', $branchParam) }}"
            class="btn btn-label-primary rounded-pill">
            <i class="icon-base ti tabler-arrows-transfer-up me-1"></i> Transfers
          </a>

          @if ($canViewCategoryModule && \Illuminate\Support\Facades\Route::has($rolePrefix . '.inventory.categories.index'))
            <a href="{{ route($rolePrefix . '.inventory.categories.index', $branchParam) }}"
              class="btn btn-label-dark rounded-pill">
              <i class="icon-base ti tabler-category me-1"></i> Categories
            </a>
          @endif

          @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.inventory.items.export-excel'))
            <a href="{{ route($rolePrefix . '.inventory.items.export-excel', $exportParams) }}"
              class="btn btn-label-secondary rounded-pill">
              <i class="icon-base ti tabler-download me-1"></i> Excel
            </a>
          @endif

          @if ($canManageInventory)
            <a href="{{ route($rolePrefix . '.inventory.import.create', array_merge($branchParam, ['invoice_group' => 'professional'])) }}"
              class="btn btn-label-success rounded-pill">
              <i class="icon-base ti tabler-upload me-1"></i> Import Professional Excel
            </a>

            <a href="{{ route($rolePrefix . '.inventory.items.create', $branchParam) }}"
              class="btn btn-primary rounded-pill">
              <i class="icon-base ti tabler-plus me-1"></i> Add Item
            </a>
          @endif
        </div>
      </div>
    </div>

    <!-- Modern Stat Cards -->
    <div class="col-md-3">
      <div class="card border-0 shadow-sm rounded-3xl h-100">
        <div class="card-body p-4">
          <span class="text-muted d-block mb-1 fs-6">Products</span>
          <h3 class="mb-0 fw-semibold">{{ $summary['total_products'] ?? 0 }}</h3>
        </div>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card border-0 shadow-sm rounded-3xl h-100">
        <div class="card-body p-4">
          <span class="text-muted d-block mb-1 fs-6">Current Stock</span>
          <h3 class="mb-0 fw-semibold">{{ number_format((float) ($summary['total_stock'] ?? 0), 2) }}</h3>
        </div>
      </div>
    </div>

    @if ($canViewPurchaseAmount)
      <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3xl h-100">
          <div class="card-body p-4">
            <span class="text-muted d-block mb-1 fs-6">Stock Value</span>
            <h3 class="mb-0 fw-semibold">{{ number_format((float) ($summary['total_value'] ?? 0), 2) }}</h3>
          </div>
        </div>
      </div>
    @endif

    <div class="col-md-3">
      <div class="card border-0 shadow-sm rounded-3xl h-100">
        <div class="card-body p-4">
          <span class="text-muted d-block mb-1 fs-6">Low Stock</span>
          <h3 class="mb-0 fw-semibold">{{ $summary['low_stock_count'] ?? 0 }}</h3>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card border-0 shadow-sm rounded-3xl">
        <div class="card-body p-4">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-medium">Search</label>
              <input type="text" name="search" class="form-control rounded-pill" value="{{ request('search') }}"
                placeholder="Name / Model / Item Code / HSN">
            </div>

            @if (in_array($rolePrefix, ['admin', 'directors', 'accounts'], true))
              <div class="col-md-3">
                <label class="form-label fw-medium">Branch</label>
                <select name="branch_id" class="form-select rounded-pill">
                  <option value="">All Branches</option>
                  @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) request('branch_id', $branchId ?? '') === (string) $branch->id)>
                      {{ $branch->name }}
                    </option>
                  @endforeach
                </select>
              </div>
            @endif

            <div class="col-md-3">
              <label class="form-label fw-medium">Stock Status</label>
              <select name="stock_status" class="form-select rounded-pill">
                <option value="">All</option>
                <option value="available" @selected(request('stock_status') === 'available')>Available</option>
                <option value="low_stock" @selected(request('stock_status') === 'low_stock')>Low Stock</option>
                <option value="out_of_stock" @selected(request('stock_status') === 'out_of_stock')>Out of Stock</option>
              </select>
            </div>

            <div class="col-md-3">
              <label class="form-label fw-medium">Category</label>
              <select name="category_id" class="form-select rounded-pill">
                <option value="">All Categories</option>
                @foreach ($categories as $category)
                  <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                    {{ $category->name }}
                  </option>
                @endforeach
              </select>
            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary rounded-pill w-100">Filter</button>
              <a href="{{ url()->current() }}" class="btn btn-label-secondary rounded-pill">Reset</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card border-0 shadow-sm rounded-3xl">
        <div class="table-responsive">
          <table class="table align-middle mb-0 table-hover">
            <thead class="table-light">
              <tr>
                <th class="ps-4">Item</th>
                <th>Category</th>
                <th>Branch</th>
                <th>Model</th>
                @if ($canViewPurchaseAmount)
                  <th>Purchase</th>
                @endif
                <th>Listing / Selling</th>
                <th>MRP</th>
                <th>Dealer</th>
                <th>Reseller</th>
                <th>Received</th>
                <th>Current</th>
                @if ($canViewPurchaseAmount)
                  <th>Stock Value</th>
                @endif
                <th>Status</th>
                <th class="text-end pe-4">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($items as $item)
                <tr>
                  <td class="ps-4">
                    <div class="fw-semibold">{{ $item->name }}</div>
                    <small class="text-muted">{{ $item->item_code ?: 'Auto code pending' }}</small>
                  </td>
                  <td>{{ optional($item->category)->name ?: '-' }}</td>
                  <td>{{ optional($item->branch)->name ?: '-' }}</td>
                  <td>{{ $item->model_no ?: '-' }}</td>
                  @if ($canViewPurchaseAmount)
                    <td>
                      {{ !$item->category || $item->category->isPriceEnabled('purchase_price') ? number_format((float) $item->purchase_price, 2) : '-' }}
                    </td>
                  @endif
                  <td>{{ number_format((float) ($item->listing_price ?? $item->sales_price), 2) }}</td>
                  <td>{{ !$item->category || $item->category->isPriceEnabled('mrp') ? number_format((float) ($item->mrp ?? 0), 2) : '-' }}</td>
                  <td>{{ !$item->category || $item->category->isPriceEnabled('dealer_price') ? number_format((float) ($item->dealer_price ?? 0), 2) : '-' }}</td>
                  <td>{{ !$item->category || $item->category->isPriceEnabled('reseller_price') ? number_format((float) ($item->reseller_price ?? 0), 2) : '-' }}</td>
                  <td>{{ number_format((float) $item->opening_stock, 0) }}</td>
                  <td class="fw-semibold">{{ number_format((float) $item->current_stock, 0) }}</td>
                  @if ($canViewPurchaseAmount)
                    <td>{{ number_format((float) $item->current_stock * (float) $item->purchase_price, 2) }}</td>
                  @endif
                  <td>
                    @if ($item->status)
                      <span class="badge bg-label-success rounded-pill">Active</span>
                    @else
                      <span class="badge bg-label-danger rounded-pill">Inactive</span>
                    @endif
                  </td>
                  <td class="text-end pe-4">
                    <div class="d-inline-flex gap-1">
                      <a href="{{ route($rolePrefix . '.inventory.items.show', array_merge($branchParam, ['item' => $item->id])) }}"
                        class="btn btn-sm btn-label-info rounded-pill">
                        View
                      </a>

                      @if ($canManageInventory)
                        <a href="{{ route($rolePrefix . '.inventory.items.edit', array_merge($branchParam, ['item' => $item->id])) }}"
                          class="btn btn-sm btn-primary rounded-pill">
                          Edit
                        </a>
                        <form method="POST"
                          action="{{ route($rolePrefix . '.inventory.items.destroy', array_merge($branchParam, ['item' => $item->id])) }}"
                          onsubmit="return confirm('Delete this product?');">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-label-danger rounded-pill">
                            Delete
                          </button>
                        </form>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="14" class="text-center py-5 text-muted">No inventory items found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="card-body border-top pt-3">
          {{ $items->links() }}
        </div>
      </div>
    </div>
  </div>
@endsection
