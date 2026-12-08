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

<?php $__env->startSection('title', 'Inventory Item View'); ?>

<?php $__env->startSection('content'); ?>
<div class="row g-4">
  <div class="col-12">
    <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>

  <div class="col-12">
    <div class="card border shadow-none">
      <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h4 class="mb-1"><?php echo e($item->name); ?></h4>
          <p class="text-muted mb-0">Branch-wise item details and stock history.</p>
        </div>

        <div class="d-flex gap-2">
          <?php if($canManageInventory): ?>
            <a href="<?php echo e(route($rolePrefix . '.inventory.items.edit', array_merge($branchParam, ['item' => $item->id]))); ?>"
               class="btn btn-primary">
              Edit
            </a>
          <?php endif; ?>
          <a href="<?php echo e(route($rolePrefix . '.inventory.items.index', $branchParam)); ?>"
             class="btn btn-label-secondary">
            Back
          </a>
        </div>
      </div>

      <div class="card-body">
        <div class="row g-4 align-items-start mb-4">
          <div class="col-lg-4">
            <div class="rounded-4 border bg-light overflow-hidden d-flex align-items-center justify-content-center" style="min-height: 280px;">
              <?php if($item->image): ?>
                <img src="<?php echo e(asset('storage/'.$item->image)); ?>" alt="<?php echo e($item->name); ?>"
                  class="img-fluid w-100" style="max-height: 360px; object-fit: contain;">
              <?php else: ?>
                <div class="text-center text-muted p-5">
                  <i class="icon-base ti tabler-photo-off fs-1 mb-2"></i>
                  <div>No product photo uploaded</div>
                </div>
              <?php endif; ?>
            </div>
          </div>
          <div class="col-lg-8">
            <div class="p-4 rounded-4 bg-label-primary h-100">
              <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge bg-primary"><?php echo e(ucfirst($item->invoice_group ?? 'professional')); ?></span>
                <?php if($item->is_serialized): ?><span class="badge bg-label-warning">Serial number required</span><?php endif; ?>
              </div>
              <div class="text-muted small">Item Code</div>
              <div class="fs-4 fw-bold mb-3"><?php echo e($item->item_code ?: '-'); ?></div>
              <div class="text-muted small">Description</div>
              <div><?php echo e($item->description ?: 'No description added.'); ?></div>
            </div>
          </div>
        </div>
        <div class="row g-4 mb-4">
          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Branch</small>
              <div class="fw-semibold"><?php echo e(optional($item->branch)->name ?: '-'); ?></div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Model No</small>
              <div class="fw-semibold"><?php echo e($item->model_no ?: '-'); ?></div>
            </div>
          </div>

          <?php if($rolePrefix !== 'billing'): ?>
            <div class="col-md-3">
              <div class="border rounded-3 p-3">
                <small class="text-muted d-block mb-1">Purchase Price</small>
                <div class="fw-semibold"><?php echo e(number_format((float)$item->purchase_price, 2)); ?></div>
              </div>
            </div>

            <?php $__currentLoopData = [15, 20, 25]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $markup): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <div class="col-md-3">
                <div class="border rounded-3 p-3">
                  <small class="text-muted d-block mb-1">Purchase +<?php echo e($markup); ?>%</small>
                  <div class="fw-semibold"><?php echo e(number_format((float) $item->{'price_'.$markup}, 2)); ?></div>
                </div>
              </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php $__currentLoopData = [50, 55]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $percent): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <div class="col-md-3">
                <div class="border rounded-3 p-3">
                  <small class="text-muted d-block mb-1"><?php echo e($percent); ?>% Rate</small>
                  <div class="fw-semibold"><?php echo e(number_format((float) $item->{'price_'.$percent}, 2)); ?></div>
                </div>
              </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          <?php endif; ?>

            <div class="col-md-3">
              <div class="border rounded-3 p-3">
                <small class="text-muted d-block mb-1">Listing Price</small>
                <div class="fw-semibold"><?php echo e(number_format((float)($item->listing_price ?? $item->sales_price), 2)); ?></div>
              </div>
            </div>

            <div class="col-md-3">
              <div class="border rounded-3 p-3">
                <small class="text-muted d-block mb-1">MRP</small>
                <div class="fw-semibold"><?php echo e(number_format((float)($item->mrp ?? 0), 2)); ?></div>
              </div>
            </div>

            <div class="col-md-3">
              <div class="border rounded-3 p-3">
                <small class="text-muted d-block mb-1">Dealer Price</small>
                <div class="fw-semibold"><?php echo e(number_format((float)($item->dealer_price ?? 0), 2)); ?></div>
              </div>
            </div>

            <div class="col-md-3">
              <div class="border rounded-3 p-3">
                <small class="text-muted d-block mb-1">Reseller Price</small>
                <div class="fw-semibold"><?php echo e(number_format((float)($item->reseller_price ?? 0), 2)); ?></div>
              </div>
            </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Received Stock</small>
              <div class="fw-semibold"><?php echo e(number_format((float)$item->opening_stock, 0)); ?></div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Current Stock</small>
              <div class="fw-semibold"><?php echo e(number_format((float)$item->current_stock, 0)); ?></div>
            </div>
          </div>

          <div class="col-md-3">
            <div class="border rounded-3 p-3">
              <small class="text-muted d-block mb-1">Status</small>
              <div class="fw-semibold"><?php echo e($item->status ? 'Active' : 'Inactive'); ?></div>
            </div>
          </div>
        </div>

        <div class="card border shadow-none">
          <div class="card-header border-bottom">
            <h5 class="mb-0">Recent Stock History</h5>
          </div>
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Date & Time</th>
                  <th>Type</th>
                  <th>Qty</th>
                  <th>Balance</th>
                  <th>Notes</th>
                </tr>
              </thead>
              <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                  <tr>
                    <td><?php echo e(optional($movement->movement_at)->format('d-m-Y h:i A')); ?></td>
                    <td><?php echo e(ucwords(str_replace('_', ' ', $movement->movement_type))); ?></td>
                    <td><?php echo e(number_format((float)$movement->qty, 0)); ?></td>
                    <td><?php echo e(number_format((float)$movement->balance_qty, 0)); ?></td>
                    <td><?php echo e($movement->notes ?: '-'); ?></td>
                  </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                  <tr>
                    <td colspan="5" class="text-center py-4 text-muted">No stock history found.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/show.blade.php ENDPATH**/ ?>