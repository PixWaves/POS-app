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
<?php $__env->startSection('title', 'Stock Transfers'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h4 class="mb-1">Stock Transfers</h4>
          <p class="text-muted mb-0">Branch-to-branch stock movement history.</p>
        </div>

        <?php if($canManageInventory): ?>
          <a href="<?php echo e(route($rolePrefix . '.inventory.transfers.create', $branchParam)); ?>" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i> New Transfer
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" value="<?php echo e(request('search')); ?>" class="form-control"
                placeholder="Transfer No">
            </div>

            <div class="col-md-4">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="">All Branches</option>
                <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($branch->id); ?>" <?php if((string) request('branch_id') === (string) $branch->id): echo 'selected'; endif; ?>>
                    <?php echo e($branch->name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>

            <div class="col-md-4 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="<?php echo e(url()->current()); ?>" class="btn btn-label-secondary">Reset</a>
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
                <th>Transfer No</th>
                <th>Date & Time</th>
                <th>From</th>
                <th>To</th>
                <th>Status</th>
                <th>Created By</th>
                <th>Total Items</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $transfers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transfer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td class="fw-semibold"><?php echo e($transfer->transfer_no); ?></td>
                  <td><?php echo e(optional($transfer->transfer_at)->format('d-m-Y h:i A')); ?></td>
                  <td><span class="badge bg-label-danger"><?php echo e(optional($transfer->fromBranch)->name ?? '-'); ?></span></td>
                  <td><span class="badge bg-label-success"><?php echo e(optional($transfer->toBranch)->name ?? '-'); ?></span></td>
                  <td>
                    <span
                      class="badge bg-label-<?php echo e($transfer->status === 'completed' ? 'success' : ($transfer->status === 'draft' ? 'warning' : 'danger')); ?>">
                      <?php echo e(ucfirst($transfer->status)); ?>

                    </span>
                  </td>
                  <td><?php echo e(optional($transfer->creator)->name ?? '-'); ?></td>
                  <td><?php echo e($transfer->items_count ?? 0); ?></td>
                  <td class="text-end">
                    <a href="<?php echo e(route($rolePrefix . '.inventory.transfers.show', array_merge($branchParam, ['transfer' => $transfer->id]))); ?>"
                      class="btn btn-sm btn-label-info">View</a>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">No stock transfers found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="card-body border-top">
          <?php echo e($transfers->links()); ?>

        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/transfers/index.blade.php ENDPATH**/ ?>