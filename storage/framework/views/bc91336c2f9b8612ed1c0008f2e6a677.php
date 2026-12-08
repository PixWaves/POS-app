<?php $__env->startSection('title', 'Edit Branch'); ?>

<?php $__env->startSection('content'); ?>
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
      <div class="card-header">
        <h4 class="card-title mb-1">Edit Branch</h4>
        <p class="text-muted mb-0">Update branch details.</p>
      </div>

      <div class="card-body">
        <?php if($errors->any()): ?>
          <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
              <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><?php echo e($error); ?></li>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo e(route('admin.branches.update', $branch->id)); ?>" enctype="multipart/form-data">
          <?php echo csrf_field(); ?>
          <?php echo method_field('PUT'); ?>

          <div class="row g-4">
            <div class="col-md-6">
              <label class="form-label">Branch Name <span class="text-danger">*</span></label>
              <input type="text" name="name" value="<?php echo e(old('name', $branch->name)); ?>"
                class="form-control text-uppercase" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Branch Code</label>
              <input type="text" name="code" value="<?php echo e(old('code', $branch->code)); ?>"
                class="form-control text-uppercase">
            </div>

            <div class="col-md-4">
              <label class="form-label">Invoice Prefix</label>
              <input type="text" name="invoice_prefix" value="<?php echo e(old('invoice_prefix', $branch->invoice_prefix)); ?>"
                class="form-control text-uppercase">
            </div>

            <div class="col-md-4">
              <label class="form-label">Invoice Start Number</label>
              <input type="number" min="1" name="invoice_start_number"
                value="<?php echo e(old('invoice_start_number', $branch->invoice_start_number ?: 1)); ?>" class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">Proforma Prefix</label>
              <input type="text" name="proforma_prefix" value="<?php echo e(old('proforma_prefix', $branch->proforma_prefix)); ?>"
                class="form-control text-uppercase" placeholder="NGP-CH">
            </div>

            <div class="col-md-4">
              <label class="form-label">Proforma Start Number</label>
              <input type="number" min="1" name="proforma_start_number"
                value="<?php echo e(old('proforma_start_number', $branch->proforma_start_number ?: 1)); ?>" class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">Branch Logo</label>
              <input type="file" name="logo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
              <?php if($branch->logo_path): ?>
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
                  <label class="form-check-label" for="remove_logo">Remove current logo</label>
                </div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label class="form-label">Branch Type <span class="text-danger">*</span></label>
              <select name="branch_type" class="form-select" required>
                <option value="showroom" <?php echo e(old('branch_type', $branch->branch_type) === 'showroom' ? 'selected' : ''); ?>>
                  Showroom</option>
                <option value="warehouse"
                  <?php echo e(old('branch_type', $branch->branch_type) === 'warehouse' ? 'selected' : ''); ?>>Warehouse</option>
                <option value="spares" <?php echo e(old('branch_type', $branch->branch_type) === 'spares' ? 'selected' : ''); ?>>
                  Spares</option>
                <option value="mixed" <?php echo e(old('branch_type', $branch->branch_type) === 'mixed' ? 'selected' : ''); ?>>Mixed
                </option>
              </select>
            </div>

            <div class="col-md-4">
              <label class="form-label">Contact Person</label>
              <input type="text" name="contact_person" value="<?php echo e(old('contact_person', $branch->contact_person)); ?>"
                class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">Phone</label>
              <input type="text" name="phone" value="<?php echo e(old('phone', $branch->phone)); ?>" class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">Email</label>
              <input type="email" name="email" value="<?php echo e(old('email', $branch->email)); ?>" class="form-control">
            </div>

            <div class="col-md-4">
              <label class="form-label">GSTIN</label>
              <input type="text" name="gstin" value="<?php echo e(old('gstin', $branch->gstin)); ?>"
                class="form-control text-uppercase">
            </div>

            <div class="col-md-4">
              <label class="form-label">State</label>
              <input type="text" name="state" value="<?php echo e(old('state', $branch->state)); ?>" class="form-control">
            </div>

            <div class="col-md-6">
              <label class="form-label">City</label>
              <input type="text" name="city" value="<?php echo e(old('city', $branch->city)); ?>" class="form-control">
            </div>

            <div class="col-md-6 d-flex align-items-end">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="status" name="status" value="1"
                  <?php echo e(old('status', $branch->status) ? 'checked' : ''); ?>>
                <label class="form-check-label" for="status">Active</label>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label">Address</label>
              <textarea name="address" rows="4" class="form-control"><?php echo e(old('address', $branch->address)); ?></textarea>
            </div>

            <div class="col-12">
              <label class="form-label">Invoice Footer</label>
              <textarea name="invoice_footer" rows="3" class="form-control"><?php echo e(old('invoice_footer', $branch->invoice_footer)); ?></textarea>
            </div>
          </div>

          <div class="mt-4 d-flex justify-content-end gap-2">
            <a href="<?php echo e(route('admin.branches.index')); ?>" class="btn btn-label-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Update Branch</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/branches/edit.blade.php ENDPATH**/ ?>