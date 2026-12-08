<?php
  $rolePrefix = 'admin';

  if (auth()->user()->hasRole('Billing')) {
      $rolePrefix = 'billing';
  } elseif (auth()->user()->hasRole('Sales')) {
      $rolePrefix = 'sales';
  } elseif (auth()->user()->hasRole('Store Manager')) {
      $rolePrefix = 'store-manager';
  } elseif (auth()->user()->hasRole('CRM')) {
      $rolePrefix = 'crm';
  }

  $branchParam = request()->route('branch') ? ['branch' => request()->route('branch')] : [];
  $isEdit = isset($customer) && $customer->exists;
?>

<div class="row g-4">
  <div class="col-12">
    <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>

  <div class="col-xl-8">
    <div class="card">
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Customer Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" value="<?php echo e(old('name', $customer->name ?? '')); ?>"
              required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Company Name</label>
            <input type="text" name="company_name" class="form-control"
              value="<?php echo e(old('company_name', $customer->company_name ?? '')); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">Phone <span class="text-danger">*</span></label>
            <input type="text" name="phone" class="form-control" value="<?php echo e(old('phone', $customer->phone ?? '')); ?>" required>
          </div>

          <div class="col-md-4">
            <label class="form-label">Alternate Phone</label>
            <input type="text" name="alternate_phone" class="form-control"
              value="<?php echo e(old('alternate_phone', $customer->alternate_phone ?? '')); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?php echo e(old('email', $customer->email ?? '')); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">GSTIN</label>
            <input type="text" name="gstin" class="form-control text-uppercase"
              value="<?php echo e(old('gstin', $customer->gstin ?? '')); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">PAN</label>
            <input type="text" name="pan" class="form-control text-uppercase"
              value="<?php echo e(old('pan', $customer->pan ?? '')); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">State</label>
            <input type="text" name="state" class="form-control" value="<?php echo e(old('state', $customer->state ?? '')); ?>">
          </div>

          <div class="col-md-4">
            <label class="form-label">Tax Type</label>
            <input type="text" name="tax_type" class="form-control"
              value="<?php echo e(old('tax_type', $customer->tax_type ?? '')); ?>" placeholder="Regular / Composition">
          </div>

          <div class="col-md-4">
            <label class="form-label">Allotted Rate</label>
            <select name="allotted_price_type" class="form-select">
              <option value="">MRP (no allotted rate)</option>
              <?php $__currentLoopData = \App\Services\ProductPriceService::TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $priceType => $priceLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if(in_array($priceType, \App\Services\ProductPriceService::ALLOTTED_TYPES, true) && ! in_array($priceType, ['dealer_price', 'reseller_price'], true)): ?>
                  <option value="<?php echo e($priceType); ?>" <?php if(old('allotted_price_type', $customer->allotted_price_type ?? '') === $priceType): echo 'selected'; endif; ?>><?php echo e($priceLabel); ?></option>
                <?php endif; ?>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <small class="text-muted">Used as a discount from MRP on customer invoices.</small>
          </div>

          <div class="col-md-6">
            <label class="form-label">Sales Person</label>
            <input type="text" name="sales_person_name" class="form-control"
              value="<?php echo e(old('sales_person_name', $customer->sales_person_name ?? '')); ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Marketing Person</label>
            <input type="text" name="marketing_person_name" class="form-control"
              value="<?php echo e(old('marketing_person_name', $customer->marketing_person_name ?? '')); ?>">
          </div>

          <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" value="1" name="status" id="status"
                <?php if(old('status', $customer->status ?? true)): echo 'checked'; endif; ?>>
              <label class="form-check-label" for="status">Active Customer</label>
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label">Billing Address</label>
            <textarea name="billing_address" rows="4" class="form-control"><?php echo e(old('billing_address', $customer->billing_address ?? '')); ?></textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label">Shipping Address</label>
            <textarea name="shipping_address" rows="4" class="form-control"><?php echo e(old('shipping_address', $customer->shipping_address ?? '')); ?></textarea>
          </div>

          <div class="col-12">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="3" class="form-control"><?php echo e(old('notes', $customer->notes ?? '')); ?></textarea>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="card">
      <div class="card-body d-grid gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="icon-base ti tabler-device-floppy me-1"></i>
          <?php echo e($isEdit ? 'Update Customer' : 'Save Customer'); ?>

        </button>
        <a href="<?php echo e(route($rolePrefix . '.customers.index', $branchParam)); ?>" class="btn btn-label-secondary">
          Cancel
        </a>
      </div>
    </div>
  </div>
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/customers/_form.blade.php ENDPATH**/ ?>