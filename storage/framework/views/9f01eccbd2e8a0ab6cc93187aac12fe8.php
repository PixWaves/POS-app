<?php
  $rolePrefix = 'admin';

  if (auth()->user()->hasRole('Directors')) {
      $rolePrefix = 'directors';
  } elseif (auth()->user()->hasRole('Accounts')) {
      $rolePrefix = 'accounts';
  } elseif (auth()->user()->hasRole('Store Manager')) {
      $rolePrefix = 'store-manager';
  } elseif (auth()->user()->hasRole('Billing')) {
      $rolePrefix = 'billing';
  } elseif (auth()->user()->hasRole('Sales')) {
      $rolePrefix = 'sales';
  } elseif (auth()->user()->hasRole('CRM')) {
      $rolePrefix = 'crm';
  } elseif (auth()->user()->hasRole('Delivery')) {
      $rolePrefix = 'delivery';
  }

  $routeBranch = request()->route('branch');
  $activeBranchId = $routeBranch
      ? (is_object($routeBranch) ? (int) $routeBranch->id : (int) $routeBranch)
      : (auth()->user()->preferredBranchId(session()->has('active_branch_id') ? (int) session('active_branch_id') : null)
          ?? ($branches->first()->id ?? null));

  $isRestrictedBranchRole = !in_array($rolePrefix, ['admin', 'directors', 'accounts'], true);
  $visibleBranches = $isRestrictedBranchRole ? $branches->where('id', $activeBranchId)->values() : $branches;

  $isEdit = isset($item) && $item;
  $receivedStockValue = old('received_stock', $item->opening_stock ?? 0);
  $currentStockValue = old('current_stock', $item->current_stock ?? $receivedStockValue);
?>

<div class="row g-4">
  <div class="col-12">
    <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>

  <div class="col-xl-8">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4 p-md-5">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
          <div>
            <h5 class="mb-1">Item Details</h5>
            <p class="text-muted mb-0">Add the main product information used for inventory and billing.</p>
          </div>
          <span class="badge bg-label-primary rounded-pill px-3 py-2">Product Master</span>
        </div>

        <div class="row g-3">
          <div class="col-md-8">
            <label class="form-label">Item Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control form-control-lg text-uppercase"
              value="<?php echo e(old('name', $item->name ?? '')); ?>" placeholder="Enter item name" required>
          </div>

          <div class="col-md-3">
            <label class="form-label">Model No <span class="text-danger">*</span></label>
            <input type="text" name="model_no" class="form-control form-control-lg text-uppercase"
              value="<?php echo e(old('model_no', $item->model_no ?? '')); ?>" placeholder="Model No" required>
          </div>

          <div class="col-md-3">
            <label class="form-label">HSN/SAC</label>
            <input type="text" name="hsn_sac_code" class="form-control form-control-lg text-uppercase"
              value="<?php echo e(old('hsn_sac_code', $item->hsn_sac_code ?? '')); ?>" placeholder="HSN/SAC">
          </div>

          <div class="col-md-3">
            <label class="form-label">Item Code</label>
            <input type="text" class="form-control bg-light"
              value="<?php echo e($item->item_code ?? 'Generated automatically after save'); ?>" readonly>
            <small class="text-muted">Generated automatically; SKU and barcode are not used.</small>
          </div>

          <div class="col-md-3">
            <label class="form-label">Part No</label>
            <input type="text" name="part_no" class="form-control" value="<?php echo e(old('part_no', $item->part_no ?? '')); ?>"
              placeholder="Part No">
          </div>

          <div class="col-md-3">
            <label class="form-label">Category <span class="text-danger">*</span></label>
            <select name="category_id" id="category_id" class="form-select" required>
              <option value="">Select Category</option>
              <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($category->id); ?>"
                  data-enable-purchase-price="<?php echo e($category->isPriceEnabled('purchase_price') ? 1 : 0); ?>"
                  data-enable-mrp="<?php echo e($category->isPriceEnabled('mrp') ? 1 : 0); ?>"
                  data-enable-listing-price="<?php echo e($category->isPriceEnabled('listing_price') ? 1 : 0); ?>"
                  data-enable-dealer-price="<?php echo e($category->isPriceEnabled('dealer_price') ? 1 : 0); ?>"
                  data-enable-reseller-price="<?php echo e($category->isPriceEnabled('reseller_price') ? 1 : 0); ?>"
                  data-enable-price15="<?php echo e($category->isPriceEnabled('price_15') ? 1 : 0); ?>"
                  data-enable-price20="<?php echo e($category->isPriceEnabled('price_20') ? 1 : 0); ?>"
                  data-enable-price25="<?php echo e($category->isPriceEnabled('price_25') ? 1 : 0); ?>"
                  data-enable-price30="<?php echo e($category->isPriceEnabled('price_30') ? 1 : 0); ?>"
                  data-enable-price40="<?php echo e($category->isPriceEnabled('price_40') ? 1 : 0); ?>"
                  data-enable-price50="<?php echo e($category->isPriceEnabled('price_50') ? 1 : 0); ?>"
                  data-enable-price55="<?php echo e($category->isPriceEnabled('price_55') ? 1 : 0); ?>"
                  <?php if((string) old('category_id', $item->category_id ?? '') === (string) $category->id): echo 'selected'; endif; ?>>
                  <?php echo e($category->name); ?>

                </option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label">Invoice Product Group <span class="text-danger">*</span></label>
            <select name="invoice_group" class="form-select" required>
              <option value="professional" <?php if(old('invoice_group', $item->invoice_group ?? 'professional') === 'professional'): echo 'selected'; endif; ?>>Professional</option>
              <option value="domestic" <?php if(old('invoice_group', $item->invoice_group ?? '') === 'domestic'): echo 'selected'; endif; ?>>Domestic</option>
            </select>
            <small class="text-muted">Domestic and Professional products print on separate invoices.</small>
          </div>

          <div class="col-md-3">
            <label class="form-label">Brand</label>
            <select name="brand_id" class="form-select">
              <option value="">Select Brand</option>
              <?php $__currentLoopData = $brands ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $brand): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($brand->id); ?>" <?php if((string) old('brand_id', $item->brand_id ?? '') === (string) $brand->id): echo 'selected'; endif; ?>>
                  <?php echo e($brand->name); ?>

                </option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label">Manufacturer</label>
            <select name="manufacturer_id" class="form-select">
              <option value="">Select Manufacturer</option>
              <?php $__currentLoopData = $manufacturers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $manufacturer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($manufacturer->id); ?>" <?php if((string) old('manufacturer_id', $item->manufacturer_id ?? '') === (string) $manufacturer->id): echo 'selected'; endif; ?>>
                  <?php echo e($manufacturer->name); ?>

                </option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>

          <div class="col-md-3">
            <label class="form-label">Unit</label>
            <select name="unit_id" class="form-select">
              <option value="">Select Unit</option>
              <?php $__currentLoopData = $units; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $unit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($unit->id); ?>" <?php if((string) old('unit_id', $item->unit_id ?? '') === (string) $unit->id): echo 'selected'; endif; ?>>
                  <?php echo e($unit->name); ?>

                </option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>

          <div class="col-12">
            <label class="form-label">Description</label>
            <textarea name="description" rows="4" class="form-control" placeholder="Add short item description"><?php echo e(old('description', $item->description ?? '')); ?></textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4 p-md-5">
        <div class="mb-4">
          <h5 class="mb-1">Pricing</h5>
          <p class="text-muted mb-0">Keep only the pricing fields you use daily.</p>
        </div>

        <div class="row g-3">
          <div class="col-md-3" data-price-field="purchase-price">
            <label class="form-label">Purchase Price</label>
            <div class="input-group">
              <span class="input-group-text"><i class="icon-base ti tabler-currency-rupee"></i></span>
              <input type="number" step="0.01" min="0" name="purchase_price" class="form-control"
                value="<?php echo e(old('purchase_price', $item->purchase_price ?? 0)); ?>">
            </div>
          </div>

          <div class="col-md-3" data-price-field="mrp">
            <label class="form-label">MRP</label>
            <div class="input-group">
              <span class="input-group-text"><i class="icon-base ti tabler-currency-rupee"></i></span>
              <input type="number" step="0.01" min="0" name="mrp" class="form-control"
                value="<?php echo e(old('mrp', $item->mrp ?? 0)); ?>">
            </div>
          </div>

          <div class="col-md-3" data-price-field="listing-price">
            <label class="form-label">Listing / Selling Price</label>
            <div class="input-group">
              <span class="input-group-text"><i class="icon-base ti tabler-currency-rupee"></i></span>
              <input type="number" step="0.01" min="0" name="listing_price" class="form-control"
                value="<?php echo e(old('listing_price', $item->listing_price ?? $item->sales_price ?? 0)); ?>">
            </div>
          </div>

          <div class="col-md-3" data-price-field="dealer-price">
            <label class="form-label">Dealer Price</label>
            <div class="input-group">
              <span class="input-group-text"><i class="icon-base ti tabler-currency-rupee"></i></span>
              <input type="number" step="0.01" min="0" name="dealer_price" class="form-control"
                value="<?php echo e(old('dealer_price', $item->dealer_price ?? 0)); ?>">
            </div>
          </div>

          <div class="col-md-3" data-price-field="reseller-price">
            <label class="form-label">Reseller Price</label>
            <div class="input-group">
              <span class="input-group-text"><i class="icon-base ti tabler-currency-rupee"></i></span>
              <input type="number" step="0.01" min="0" name="reseller_price" class="form-control"
                value="<?php echo e(old('reseller_price', $item->reseller_price ?? 0)); ?>">
            </div>
          </div>

          <?php $__currentLoopData = [15, 20, 25, 30, 40, 50, 55]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ratePercent): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
              $priceField = 'price_'.$ratePercent;
            ?>
            <div class="col-md-3" data-price-field="price-<?php echo e($ratePercent); ?>">
              <label class="form-label"><?php echo e($ratePercent); ?>% Rate</label>
              <div class="input-group">
                <span class="input-group-text"><i class="icon-base ti tabler-currency-rupee"></i></span>
                <input type="number" step="0.01" min="0" name="<?php echo e($priceField); ?>" class="form-control"
                  value="<?php echo e(old($priceField, data_get($item ?? null, $priceField, 0))); ?>">
              </div>
            </div>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

          <div class="col-md-4">
            <label class="form-label">Preferred Vendor</label>
            <input type="text" name="preferred_vendor" class="form-control"
              value="<?php echo e(old('preferred_vendor', $item->preferred_vendor ?? '')); ?>" placeholder="Vendor name">
          </div>

          <div class="col-md-4">
            <label class="form-label">Tax %</label>
            <input type="number" step="0.01" min="0" max="100" name="tax_percent"
              class="form-control" value="<?php echo e(old('tax_percent', $item->tax_percent ?? 0)); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">Reorder Level</label>
            <input type="number" step="1" min="0" name="reorder_level" class="form-control"
              value="<?php echo e(old('reorder_level', $item->reorder_level ?? 0)); ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-md-5">
        <div class="mb-4">
          <h5 class="mb-1">Stock</h5>
          <p class="text-muted mb-0">Enter received stock. Current stock is auto-set when creating a new item.</p>
        </div>

        <div class="row g-3">
          <?php if(in_array($rolePrefix, ['admin', 'directors', 'accounts'], true)): ?>
            <div class="col-md-4">
              <label class="form-label">Branch <span class="text-danger">*</span></label>
              <select name="branch_id" class="form-select" required>
                <option value="">Select Branch</option>
                <?php $__currentLoopData = $visibleBranches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($branch->id); ?>" <?php if((string) old('branch_id', $item->branch_id ?? $activeBranchId) === (string) $branch->id): echo 'selected'; endif; ?>>
                    <?php echo e($branch->name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
          <?php else: ?>
            <div class="col-md-4">
              <label class="form-label">Branch</label>
              <input type="text" class="form-control" value="<?php echo e(optional($visibleBranches->first())->name); ?>"
                readonly>
              <input type="hidden" name="branch_id" value="<?php echo e($activeBranchId); ?>">
            </div>
          <?php endif; ?>

          <div class="col-md-4">
            <label class="form-label">Received Stock</label>
            <input type="number" step="1" min="0" name="received_stock" id="received_stock"
              class="form-control" value="<?php echo e($receivedStockValue); ?>" placeholder="Enter received stock">
          </div>

          <div class="col-md-4">
            <label class="form-label">Current Stock</label>
            <input type="number" step="1" min="0" name="current_stock" id="current_stock"
              class="form-control bg-label-secondary" value="<?php echo e($currentStockValue); ?>"
              <?php echo e($isEdit ? '' : 'readonly'); ?>>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4">
        <div class="mb-3">
          <h5 class="mb-1">Inventory Options</h5>
          <p class="text-muted mb-0">Simple controls for stock tracking.</p>
        </div>

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" value="1" name="track_inventory"
            id="track_inventory" <?php if(old('track_inventory', $item->track_inventory ?? true)): echo 'checked'; endif; ?>>
          <label class="form-check-label" for="track_inventory">Track Inventory</label>
        </div>

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" value="1" name="returnable_item"
            id="returnable_item" <?php if(old('returnable_item', $item->returnable_item ?? false)): echo 'checked'; endif; ?>>
          <label class="form-check-label" for="returnable_item">Returnable Item</label>
        </div>

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" value="1" name="is_serialized" id="is_serialized"
            <?php if(old('is_serialized', $item->is_serialized ?? false)): echo 'checked'; endif; ?>>
          <label class="form-check-label" for="is_serialized">Serialized Item</label>
        </div>

        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" value="1" name="status" id="status"
            <?php if(old('status', $item->status ?? true)): echo 'checked'; endif; ?>>
          <label class="form-check-label" for="status">Active</label>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4">
        <div class="mb-3">
          <h5 class="mb-1">Product Photo</h5>
          <p class="text-muted mb-0">Add one clear image for POS display and future ecommerce listing.</p>
        </div>

        <div class="mb-3">
          <label class="form-label">Upload Photo</label>
          <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        </div>

        <?php if(!empty($item?->image)): ?>
          <div class="mb-3">
            <img src="<?php echo e(asset('storage/' . $item->image)); ?>" alt="<?php echo e($item->name); ?>"
              class="img-fluid rounded border" style="max-height: 220px;">
          </div>

          <div class="form-check">
            <input class="form-check-input" type="checkbox" value="1" name="remove_image" id="remove_image">
            <label class="form-check-label" for="remove_image">Remove current photo</label>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 d-grid gap-2">
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="icon-base ti tabler-device-floppy me-1"></i>
          <?php echo e($isEdit ? 'Update Item' : 'Save Item'); ?>

        </button>

        <a href="<?php echo e(route($rolePrefix . '.inventory.items.index', request()->route('branch') ? ['branch' => request()->route('branch')] : [])); ?>"
          class="btn btn-label-secondary">
          Cancel
        </a>
      </div>
    </div>
  </div>
</div>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const received = document.getElementById('received_stock');
      const current = document.getElementById('current_stock');
      const category = document.getElementById('category_id');

      const updatePriceFields = function() {
        if (!category) return;

        const option = category.selectedOptions[0];

        document.querySelectorAll('[data-price-field]').forEach(function(wrapper) {
          const input = wrapper.querySelector('input');
          const priceField = wrapper.dataset.priceField || '';
          const datasetKey = 'enable' + priceField.split('-').map(part => part.charAt(0).toUpperCase() + part.slice(1)).join('');
          const enabled = Boolean(option?.value) && option.dataset[datasetKey] === '1';
          wrapper.classList.toggle('d-none', !enabled);
          if (input) input.disabled = !enabled;
        });
      };

      if (category) {
        category.addEventListener('change', updatePriceFields);
        updatePriceFields();
      }

      if (!received || !current) return;

      let manualCurrentEdit = false;

      current.addEventListener('input', function() {
        manualCurrentEdit = true;
      });

      received.addEventListener('input', function() {
        if (!manualCurrentEdit || current.value === '' || Number(current.value) === Number(
            <?php echo json_encode($item->current_stock ?? 0, 15, 512) ?>)) {
          current.value = received.value || 0;
        }
      });
    });
  </script>
<?php $__env->stopSection(); ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/_form.blade.php ENDPATH**/ ?>