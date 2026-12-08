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

<?php $__env->startSection('title', 'View Stock Transfer'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h4 class="mb-1">Transfer <?php echo e($transfer->transfer_no); ?></h4>
          <p class="text-muted mb-0">Detailed transfer view.</p>
        </div>
        <a href="<?php echo e(route($rolePrefix . '.inventory.transfers.index', $branchParam)); ?>"
          class="btn btn-label-secondary">Back</a>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card border shadow-none h-100">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Transfer Details</h5>
        </div>
        <div class="card-body">
          <div class="mb-3"><small class="text-muted d-block">Transfer No</small>
            <div class="fw-semibold"><?php echo e($transfer->transfer_no); ?></div>
          </div>
          <div class="mb-3"><small class="text-muted d-block">Date & Time</small>
            <div class="fw-semibold"><?php echo e(optional($transfer->transfer_at)->format('d-m-Y h:i A')); ?></div>
          </div>
          <div class="mb-3"><small class="text-muted d-block">Status</small><span
              class="badge bg-label-<?php echo e($transfer->status === 'completed' ? 'success' : ($transfer->status === 'draft' ? 'warning' : 'danger')); ?>"><?php echo e(ucfirst($transfer->status)); ?></span>
          </div>
          <div class="mb-3"><small class="text-muted d-block">Created By</small>
            <div class="fw-semibold"><?php echo e(optional($transfer->creator)->name ?? '-'); ?></div>
          </div>
          <div><small class="text-muted d-block">Remarks</small>
            <div><?php echo e($transfer->remarks ?: '-'); ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="row g-4">
        <div class="col-md-6">
          <div class="card border shadow-none h-100">
            <div class="card-body">
              <small class="text-muted d-block mb-1">From Branch</small>
              <h6 class="mb-0 text-danger"><?php echo e(optional($transfer->fromBranch)->name ?? '-'); ?></h6>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card border shadow-none h-100">
            <div class="card-body">
              <small class="text-muted d-block mb-1">To Branch</small>
              <h6 class="mb-0 text-success"><?php echo e(optional($transfer->toBranch)->name ?? '-'); ?></h6>
            </div>
          </div>
        </div>

        <div class="col-12">
          <div class="card border shadow-none">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Transferred Items</h5>
            </div>
            <div class="card-body table-responsive">
              <table class="table table-striped align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Product</th>
                    <th>Item Code</th>
                    <th>Model</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Unit Cost</th>
                    <th class="text-end">Amount</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $grandTotal = 0; ?>
                  <?php $__empty_1 = true; $__currentLoopData = $transfer->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php $grandTotal += (float)$item->amount; ?>
                    <tr>
                      <td><?php echo e(optional($item->product)->name ?? '-'); ?></td>
                      <td><?php echo e(optional($item->product)->item_code ?? '-'); ?></td>
                      <td><?php echo e(optional($item->product)->model_no ?? '-'); ?></td>
                      <td class="text-end"><?php echo e(number_format((float) $item->qty, 0)); ?></td>
                      <td class="text-end"><?php echo e(number_format((float) $item->unit_cost, 2)); ?></td>
                      <td class="text-end"><?php echo e(number_format((float) $item->amount, 2)); ?></td>
                    </tr>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                      <td colspan="6" class="text-center text-muted">No items found.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <th colspan="5" class="text-end">Grand Total</th>
                    <th class="text-end"><?php echo e(number_format($grandTotal, 2)); ?></th>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/transfers/show.blade.php ENDPATH**/ ?>