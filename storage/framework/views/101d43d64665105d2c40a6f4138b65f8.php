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

  $branchParam = request()->route('branch') ? ['branch' => request()->route('branch')] : [];

  $canManageInventory = in_array($rolePrefix, ['admin', 'store-manager'], true);
?>

<?php $__env->startSection('title', 'Stock Movement Audit'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-12">
      <div>
        <h4 class="mb-1">Stock Movement Audit</h4>
        <p class="text-muted mb-0">Complete branch-wise inventory change history.</p>
      </div>
    </div>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-3">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control" value="<?php echo e(request('search')); ?>"
                placeholder="Product / Item Code / Model / Notes">
            </div>
            <div class="col-md-2">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="">All</option>
                <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($branch->id); ?>" <?php if((string) request('branch_id') === (string) $branch->id): echo 'selected'; endif; ?>>
                    <?php echo e($branch->name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Product</label>
              <select name="product_id" class="form-select">
                <option value="">All</option>
                <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($product->id); ?>" <?php if((string) request('product_id') === (string) $product->id): echo 'selected'; endif; ?>>
                    <?php echo e($product->name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Movement Type</label>
              <select name="movement_type" class="form-select">
                <option value="">All</option>
                <?php $__currentLoopData = $movementTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($type); ?>" <?php if(request('movement_type') === $type): echo 'selected'; endif; ?>>
                    <?php echo e(ucwords(str_replace('_', ' ', $type))); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
            <div class="col-md-1">
              <label class="form-label">From</label>
              <input type="date" name="date_from" class="form-control" value="<?php echo e(request('date_from')); ?>">
            </div>
            <div class="col-md-1">
              <label class="form-label">To</label>
              <input type="date" name="date_to" class="form-control" value="<?php echo e(request('date_to')); ?>">
            </div>
            <div class="col-md-1 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100">Go</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Date & Time</th>
                <th>Product</th>
                <th>Branch</th>
                <th>Type</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Balance</th>
                <th>From → To</th>
                <th>Reference</th>
                <th>Performed By</th>
                <th>Notes</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                  $typeClass = match ($movement->movement_type) {
                      'transfer_in', 'purchase', 'opening', 'return' => 'success',
                      'transfer_out', 'sale' => 'danger',
                      'adjustment' => 'warning',
                      default => 'secondary',
                  };
                ?>
                <tr>
                  <td><?php echo e(optional($movement->movement_at)->format('d-m-Y h:i A')); ?></td>
                  <td>
                    <div class="fw-semibold"><?php echo e(optional($movement->product)->name ?? '-'); ?></div>
                    <small class="text-muted"><?php echo e(optional($movement->product)->item_code ?? '-'); ?> <?php if(optional($movement->product)->model_no): ?>
                        | <?php echo e($movement->product->model_no); ?>

                      <?php endif; ?>
                    </small>
                  </td>
                  <td><?php echo e(optional($movement->branch)->name ?? '-'); ?></td>
                  <td><span
                      class="badge bg-label-<?php echo e($typeClass); ?>"><?php echo e(ucwords(str_replace('_', ' ', $movement->movement_type))); ?></span>
                  </td>
                  <td class="text-end"><?php echo e(number_format((float) $movement->qty, 0)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $movement->balance_qty, 0)); ?></td>
                  <td>
                    <?php if($movement->from_branch_id || $movement->to_branch_id): ?>
                      <small><?php echo e(optional($movement->fromBranch)->name ?? '-'); ?> →
                        <?php echo e(optional($movement->toBranch)->name ?? '-'); ?></small>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if($movement->reference_type && $movement->reference_id): ?>
                      <small class="text-muted"><?php echo e(class_basename($movement->reference_type)); ?>

                        #<?php echo e($movement->reference_id); ?></small>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>
                  <td><?php echo e(optional($movement->performer)->name ?? (optional($movement->creator)->name ?? '-')); ?></td>
                  <td><?php echo e($movement->notes ?: '-'); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="10" class="text-center py-5 text-muted">No stock movement records found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="card-body border-top">
          <?php echo e($movements->links()); ?>

        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/movements/index.blade.php ENDPATH**/ ?>