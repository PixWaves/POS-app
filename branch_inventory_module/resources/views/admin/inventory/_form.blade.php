@php
  $rolePrefix = auth()->user()->hasRole('Billing')
      ? 'billing'
      : (auth()->user()->hasRole('Sales')
          ? 'sales'
          : (auth()->user()->hasRole('Store Manager') ? 'store-manager' : 'admin'));
@endphp

<div class="row g-4">
  <div class="col-12">
    @include('components.app-alerts')
  </div>

  <div class="col-lg-8">
    <div class="card mb-4">
      <div class="card-header"><h5 class="mb-0">Item Details</h5></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Item Name *</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $item->name ?? '') }}" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Model No *</label>
            <input type="text" name="model_no" class="form-control text-uppercase" value="{{ old('model_no', $item->model_no ?? '') }}" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">HSN/SAC</label>
            <input type="text" name="hsn_sac_code" class="form-control text-uppercase" value="{{ old('hsn_sac_code', $item->hsn_sac_code ?? '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Type</label>
            <select name="type" class="form-select">
              <option value="goods" @selected(old('type', $item->type ?? 'goods') === 'goods')>Goods</option>
              <option value="service" @selected(old('type', $item->type ?? '') === 'service')>Service</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Item Type</label>
            <select name="item_type" class="form-select">
              <option value="single" @selected(old('item_type', $item->item_type ?? 'single') === 'single')>Single</option>
              <option value="variants" @selected(old('item_type', $item->item_type ?? '') === 'variants')>Variants</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Item Code</label>
            <input type="text" name="item_code" class="form-control text-uppercase" value="{{ old('item_code', $item->item_code ?? '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">SKU</label>
            <input type="text" name="sku" class="form-control text-uppercase" value="{{ old('sku', $item->sku ?? '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Serial No</label>
            <input type="text" name="serial_no" class="form-control text-uppercase" value="{{ old('serial_no', $item->serial_no ?? '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Part No</label>
            <input type="text" name="part_no" class="form-control text-uppercase" value="{{ old('part_no', $item->part_no ?? '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Barcode</label>
            <input type="text" name="barcode" class="form-control text-uppercase" value="{{ old('barcode', $item->barcode ?? '') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select">
              <option value="">Select</option>
              @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $item->category_id ?? '') === (string) $category->id)>{{ $category->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Brand</label>
            <select name="brand_id" class="form-select">
              <option value="">Select</option>
              @foreach($brands as $brand)
                <option value="{{ $brand->id }}" @selected((string) old('brand_id', $item->brand_id ?? '') === (string) $brand->id)>{{ $brand->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Manufacturer</label>
            <select name="manufacturer_id" class="form-select">
              <option value="">Select</option>
              @foreach($manufacturers as $manufacturer)
                <option value="{{ $manufacturer->id }}" @selected((string) old('manufacturer_id', $item->manufacturer_id ?? '') === (string) $manufacturer->id)>{{ $manufacturer->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Unit</label>
            <select name="unit_id" class="form-select">
              <option value="">Select</option>
              @foreach($units as $unit)
                <option value="{{ $unit->id }}" @selected((string) old('unit_id', $item->unit_id ?? '') === (string) $unit->id)>{{ $unit->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">List Price</label>
            <input type="number" step="0.01" min="0" name="sales_price" class="form-control" value="{{ old('sales_price', $item->sales_price ?? 0) }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">MRP</label>
            <input type="number" step="0.01" min="0" name="mrp" class="form-control" value="{{ old('mrp', $item->mrp ?? 0) }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Cost Price</label>
            <input type="number" step="0.01" min="0" name="purchase_price" class="form-control" value="{{ old('purchase_price', $item->purchase_price ?? 0) }}">
          </div>
          <div class="col-md-3">
            <label class="form-label">Reorder Level</label>
            <input type="number" step="0.01" min="0" name="reorder_level" class="form-control" value="{{ old('reorder_level', $item->reorder_level ?? 0) }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">Preferred Vendor</label>
            <input type="text" name="preferred_vendor" class="form-control" value="{{ old('preferred_vendor', $item->preferred_vendor ?? '') }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">Tax Preference</label>
            <input type="text" name="tax_preference" class="form-control" value="{{ old('tax_preference', $item->tax_preference ?? 'Taxable') }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">Tax %</label>
            <input type="number" step="0.01" min="0" max="100" name="tax_percent" class="form-control" value="{{ old('tax_percent', $item->tax_percent ?? 0) }}">
          </div>
          <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3">{{ old('description', $item->description ?? '') }}</textarea>
          </div>
          <div class="col-12">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" value="1" name="status" id="status" @checked(old('status', $item->status ?? true))>
              <label class="form-check-label" for="status">Active</label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <div>
          <h5 class="mb-1">Branch Wise Stock</h5>
          <small class="text-muted">Maintain Chennai and Coimbatore showroom, warehouse and spares separately.</small>
        </div>
      </div>
      <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
          <thead>
            <tr>
              <th>Location</th>
              <th>Opening Qty</th>
              <th>Opening Value</th>
              <th>Inward Qty</th>
              <th>Outward Qty</th>
              <th>Closing Qty</th>
              <th>Closing Value</th>
              <th>Display Qty</th>
              <th>Spares Qty</th>
            </tr>
          </thead>
          <tbody>
            @foreach($branches as $index => $branch)
              @php
                $branchStock = $branchStocksById[$branch->id] ?? null;
              @endphp
              <tr>
                <td>
                  <strong>{{ $branch->name }}</strong><br>
                  <small class="text-muted">{{ ucfirst($branch->branch_type) }} - {{ $branch->city }}</small>
                  <input type="hidden" name="branch_stocks[{{ $index }}][branch_id]" value="{{ $branch->id }}">
                </td>
                <td><input type="number" step="0.01" min="0" class="form-control" name="branch_stocks[{{ $index }}][opening_qty]" value="{{ old("branch_stocks.$index.opening_qty", $branchStock->opening_qty ?? 0) }}"></td>
                <td><input type="number" step="0.01" min="0" class="form-control" name="branch_stocks[{{ $index }}][opening_value]" value="{{ old("branch_stocks.$index.opening_value", $branchStock->opening_value ?? 0) }}"></td>
                <td><input type="number" step="0.01" min="0" class="form-control" name="branch_stocks[{{ $index }}][inward_qty]" value="{{ old("branch_stocks.$index.inward_qty", $branchStock->inward_qty ?? 0) }}"></td>
                <td><input type="number" step="0.01" min="0" class="form-control" name="branch_stocks[{{ $index }}][outward_qty]" value="{{ old("branch_stocks.$index.outward_qty", $branchStock->outward_qty ?? 0) }}"></td>
                <td><input type="number" step="0.01" min="0" class="form-control" name="branch_stocks[{{ $index }}][closing_qty]" value="{{ old("branch_stocks.$index.closing_qty", $branchStock->closing_qty ?? 0) }}"></td>
                <td><input type="number" step="0.01" min="0" class="form-control" name="branch_stocks[{{ $index }}][closing_value]" value="{{ old("branch_stocks.$index.closing_value", $branchStock->closing_value ?? 0) }}"></td>
                <td><input type="number" step="0.01" min="0" class="form-control" name="branch_stocks[{{ $index }}][display_qty]" value="{{ old("branch_stocks.$index.display_qty", $branchStock->display_qty ?? 0) }}"></td>
                <td><input type="number" step="0.01" min="0" class="form-control" name="branch_stocks[{{ $index }}][spares_qty]" value="{{ old("branch_stocks.$index.spares_qty", $branchStock->spares_qty ?? 0) }}"></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card mb-4">
      <div class="card-header"><h5 class="mb-0">Inventory Options</h5></div>
      <div class="card-body">
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" value="1" name="track_inventory" id="track_inventory" @checked(old('track_inventory', $item->track_inventory ?? true))>
          <label class="form-check-label" for="track_inventory">Track Inventory</label>
        </div>
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" value="1" name="returnable_item" id="returnable_item" @checked(old('returnable_item', $item->returnable_item ?? false))>
          <label class="form-check-label" for="returnable_item">Returnable Item</label>
        </div>
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" value="1" name="is_serialized" id="is_serialized" @checked(old('is_serialized', $item->is_serialized ?? false))>
          <label class="form-check-label" for="is_serialized">Serialized Item</label>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body d-grid gap-2">
        <button type="submit" class="btn btn-primary">{{ isset($item) ? 'Update Item' : 'Save Item' }}</button>
        <a href="{{ route($rolePrefix . '.inventory.items.index') }}" class="btn btn-label-secondary">Back</a>
      </div>
    </div>
  </div>
</div>
