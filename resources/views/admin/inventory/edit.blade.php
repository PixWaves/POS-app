@extends('layouts/layoutMaster')

@section('title', 'Add Inventory Item')

@section('content')
  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')

      <form method="POST" action="{{ route('inventory.items.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">1. Basic Item Information</h4>
          </div>
          <div class="card-body">
            <div class="row g-6">
              <div class="col-md-4">
                <label class="form-label">Name *</label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
              </div>
              <div class="col-md-4">
                <label class="form-label d-block">Type</label>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="type" value="goods"
                    {{ old('type', 'goods') == 'goods' ? 'checked' : '' }}>
                  <label class="form-check-label">Goods</label>
                </div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" name="type" value="service"
                    {{ old('type') == 'service' ? 'checked' : '' }}>
                  <label class="form-check-label">Service</label>
                </div>
              </div>
              <div class="col-md-4">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select">
                  <option value="">Select Category</option>
                  @foreach ($categories as $row)
                    <option value="{{ $row->id }}" {{ old('category_id') == $row->id ? 'selected' : '' }}>
                      {{ $row->name }}</option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-4">
                <label class="form-label">Brand</label>
                <select name="brand_id" class="form-select">
                  <option value="">Select Brand</option>
                  @foreach ($brands as $row)
                    <option value="{{ $row->id }}" {{ old('brand_id') == $row->id ? 'selected' : '' }}>
                      {{ $row->name }}</option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-4">
                <label class="form-label">Manufacturer</label>
                <select name="manufacturer_id" class="form-select">
                  <option value="">Select Manufacturer</option>
                  @foreach ($manufacturers as $row)
                    <option value="{{ $row->id }}" {{ old('manufacturer_id') == $row->id ? 'selected' : '' }}>
                      {{ $row->name }}</option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-4">
                <label class="form-label">HSN Code</label>
                <div class="input-group">
                  <input type="text" name="hsn_sac_code" class="form-control" value="{{ old('hsn_sac_code') }}">
                  <span class="input-group-text"><i class="icon-base ti tabler-search"></i></span>
                </div>
              </div>

              <div class="col-md-4">
                <label class="form-label">Tax Preference *</label>
                <select name="tax_preference" class="form-select" required>
                  <option value="">Select Tax Preference</option>
                  <option value="Taxable" {{ old('tax_preference') == 'Taxable' ? 'selected' : '' }}>Taxable</option>
                  <option value="Non-Taxable" {{ old('tax_preference') == 'Non-Taxable' ? 'selected' : '' }}>Non-Taxable
                  </option>
                  <option value="Out of Scope" {{ old('tax_preference') == 'Out of Scope' ? 'selected' : '' }}>Out of
                    Scope</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">2. Product Images</h4>
          </div>
          <div class="card-body">
            <div class="row g-6">
              <div class="col-md-4">
                <label class="form-label">Front View</label>
                <input type="file" name="front_image" class="form-control">
              </div>
              <div class="col-md-4">
                <label class="form-label">Rear View</label>
                <input type="file" name="rear_image" class="form-control">
              </div>
              <div class="col-md-4">
                <label class="form-label">Other Images</label>
                <input type="file" name="other_images[]" class="form-control" multiple>
                <small class="text-muted">Max 15 images, 5MB each.</small>
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">3. Item Details</h4>
          </div>
          <div class="card-body">
            <div class="row g-6">
              <div class="col-md-4">
                <label class="form-label">Item Type</label>
                <select name="item_type" class="form-select">
                  <option value="single" {{ old('item_type', 'single') == 'single' ? 'selected' : '' }}>Single Item
                  </option>
                  <option value="variants" {{ old('item_type') == 'variants' ? 'selected' : '' }}>Contains Variants
                  </option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Unit *</label>
                <select name="unit_id" class="form-select" required>
                  <option value="">Select Unit</option>
                  @foreach ($units as $row)
                    <option value="{{ $row->id }}" {{ old('unit_id') == $row->id ? 'selected' : '' }}>
                      {{ $row->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">SKU</label>
                <input type="text" name="sku" class="form-control" value="{{ old('sku') }}">
              </div>
              <div class="col-md-6">
                <label class="form-label">Identifier Type</label>
                <input type="text" name="identifier_type" class="form-control"
                  value="{{ old('identifier_type') }}" placeholder="IMEI / Serial No / Batch No">
              </div>
              <div class="col-md-6">
                <label class="form-label">Identifier Value</label>
                <input type="text" name="identifier_value" class="form-control"
                  value="{{ old('identifier_value') }}">
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">4. Sales Information</h4>
          </div>
          <div class="card-body">
            <div class="row g-6">
              <div class="col-md-4">
                <label class="form-label">Selling Price *</label>
                <input type="number" step="0.01" name="sales_price" class="form-control"
                  value="{{ old('sales_price') }}" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">MRP</label>
                <input type="number" step="0.01" name="mrp" class="form-control"
                  value="{{ old('mrp') }}">
              </div>
              <div class="col-md-4">
                <label class="form-label">Account *</label>
                <select name="sales_account_id" class="form-select" required>
                  <option value="">Select Sales Account</option>
                  @foreach ($salesAccounts as $row)
                    <option value="{{ $row->id }}" {{ old('sales_account_id') == $row->id ? 'selected' : '' }}>
                      {{ $row->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="sales_description" class="form-control" rows="3">{{ old('sales_description') }}</textarea>
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">5. Purchase Information</h4>
          </div>
          <div class="card-body">
            <div class="row g-6">
              <div class="col-md-4">
                <label class="form-label">Cost Price *</label>
                <input type="number" step="0.01" name="purchase_price" class="form-control"
                  value="{{ old('purchase_price') }}" required>
              </div>
              <div class="col-md-4">
                <label class="form-label">Account *</label>
                <select name="purchase_account_id" class="form-select" required>
                  <option value="">Select Cost Account</option>
                  @foreach ($purchaseAccounts as $row)
                    <option value="{{ $row->id }}" {{ old('purchase_account_id') == $row->id ? 'selected' : '' }}>
                      {{ $row->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Preferred Vendor</label>
                <input type="text" name="preferred_vendor" class="form-control"
                  value="{{ old('preferred_vendor') }}">
              </div>
              <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="purchase_description" class="form-control" rows="3">{{ old('purchase_description') }}</textarea>
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">6. Default Tax Rates</h4>
          </div>
          <div class="card-body">
            <div class="row g-6">
              <div class="col-md-6">
                <label class="form-label">Intra State Tax Rate</label>
                <select name="intra_tax_rate_id" class="form-select">
                  <option value="">Select Tax Rate</option>
                  @foreach ($taxRates as $row)
                    <option value="{{ $row->id }}" {{ old('intra_tax_rate_id') == $row->id ? 'selected' : '' }}>
                      {{ $row->name }} ({{ $row->rate }}%)</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Inter State Tax Rate</label>
                <select name="inter_tax_rate_id" class="form-select">
                  <option value="">Select Tax Rate</option>
                  @foreach ($taxRates as $row)
                    <option value="{{ $row->id }}" {{ old('inter_tax_rate_id') == $row->id ? 'selected' : '' }}>
                      {{ $row->name }} ({{ $row->rate }}%)</option>
                  @endforeach
                </select>
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">7. Inventory Tracking</h4>
          </div>
          <div class="card-body">
            <div class="row g-6">
              <div class="col-md-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="track_inventory" name="track_inventory"
                    value="1" {{ old('track_inventory') ? 'checked' : '' }}>
                  <label class="form-check-label" for="track_inventory">Track Inventory for this item</label>
                </div>
              </div>

              <div class="col-md-4 inventory-fields">
                <label class="form-label">Inventory Account *</label>
                <select name="inventory_account_id" class="form-select">
                  <option value="">Select Inventory Account</option>
                  @foreach ($inventoryAccounts as $row)
                    <option value="{{ $row->id }}"
                      {{ old('inventory_account_id') == $row->id ? 'selected' : '' }}>{{ $row->name }}</option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-4 inventory-fields">
                <label class="form-label">Inventory Valuation Method *</label>
                <select name="inventory_valuation_method" class="form-select">
                  <option value="">Select Method</option>
                  <option value="FIFO" {{ old('inventory_valuation_method') == 'FIFO' ? 'selected' : '' }}>FIFO
                  </option>
                  <option value="LIFO" {{ old('inventory_valuation_method') == 'LIFO' ? 'selected' : '' }}>LIFO
                  </option>
                  <option value="Weighted Average"
                    {{ old('inventory_valuation_method') == 'Weighted Average' ? 'selected' : '' }}>Weighted Average
                  </option>
                </select>
              </div>

              <div class="col-md-4 inventory-fields">
                <label class="form-label">Reorder Point</label>
                <input type="number" step="0.001" name="reorder_level" class="form-control"
                  value="{{ old('reorder_level') }}">
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">8. Cancellation and Returns</h4>
          </div>
          <div class="card-body">
            <label class="form-label d-block">Returnable Item</label>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="returnable_item" value="1"
                {{ old('returnable_item', '1') == '1' ? 'checked' : '' }}>
              <label class="form-check-label">Yes</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="returnable_item" value="0"
                {{ old('returnable_item') === '0' ? 'checked' : '' }}>
              <label class="form-check-label">No</label>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">9. Fulfillment Details</h4>
          </div>
          <div class="card-body">
            <div class="row g-6">
              <div class="col-md-3">
                <label class="form-label">Length</label>
                <input type="number" step="0.001" name="length" class="form-control"
                  value="{{ old('length') }}">
              </div>
              <div class="col-md-3">
                <label class="form-label">Width</label>
                <input type="number" step="0.001" name="width" class="form-control"
                  value="{{ old('width') }}">
              </div>
              <div class="col-md-3">
                <label class="form-label">Height</label>
                <input type="number" step="0.001" name="height" class="form-control"
                  value="{{ old('height') }}">
              </div>
              <div class="col-md-3">
                <label class="form-label">Dimension Unit</label>
                <select name="dimension_unit" class="form-select">
                  <option value="cm" {{ old('dimension_unit', 'cm') == 'cm' ? 'selected' : '' }}>cm</option>
                  <option value="inch" {{ old('dimension_unit') == 'inch' ? 'selected' : '' }}>inch</option>
                  <option value="m" {{ old('dimension_unit') == 'm' ? 'selected' : '' }}>m</option>
                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label">Weight</label>
                <input type="number" step="0.001" name="weight" class="form-control"
                  value="{{ old('weight') }}">
              </div>
              <div class="col-md-6">
                <label class="form-label">Weight Unit</label>
                <select name="weight_unit" class="form-select">
                  <option value="kg" {{ old('weight_unit', 'kg') == 'kg' ? 'selected' : '' }}>kg</option>
                  <option value="g" {{ old('weight_unit') == 'g' ? 'selected' : '' }}>g</option>
                  <option value="lb" {{ old('weight_unit') == 'lb' ? 'selected' : '' }}>lb</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header">
            <h4 class="mb-0">10. Form Actions</h4>
          </div>
          <div class="card-body d-flex justify-content-end gap-2">
            <a href="{{ route('inventory.items.index') }}" class="btn btn-label-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Save</button>
          </div>
        </div>
      </form>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const trackCheckbox = document.getElementById('track_inventory');
      const inventoryFields = document.querySelectorAll('.inventory-fields');

      function toggleInventoryFields() {
        inventoryFields.forEach(function(el) {
          el.style.display = trackCheckbox.checked ? '' : 'none';
        });
      }

      if (trackCheckbox) {
        toggleInventoryFields();
        trackCheckbox.addEventListener('change', toggleInventoryFields);
      }
    });
  </script>
@endsection
