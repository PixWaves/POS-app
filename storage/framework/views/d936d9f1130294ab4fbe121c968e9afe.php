<?php $__env->startSection('title', 'Purchase Orders'); ?>

<?php $__env->startSection('content'); ?>
  <?php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . number_format((float) $value, 2);
  ?>

  <div class="row g-4">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h4 class="mb-1">Purchase Orders</h4>
          <p class="text-muted mb-0">Create and track branch-wise purchase orders.</p>
        </div>
        <a href="<?php echo e(route('admin.inventory.purchase-orders.create')); ?>" class="btn btn-primary">New Purchase Order</a>
      </div>
    </div>

    <?php if($setupRequired): ?>
      <div class="col-12">
        <div class="alert alert-warning mb-0">
          Purchase order storage is not migrated yet. Run <code>php artisan migrate</code> to save purchase orders.
        </div>
      </div>
    <?php endif; ?>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control"
                value="<?php echo e($filters['search']); ?>" placeholder="PO number or vendor">
            </div>
            <div class="col-md-3">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="">All Branches</option>
                <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($branch->id); ?>" <?php if((string) $filters['branch_id'] === (string) $branch->id): echo 'selected'; endif; ?>>
                    <?php echo e($branch->name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="">All Status</option>
                <?php $__currentLoopData = ['draft', 'ordered', 'received', 'cancelled']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($status); ?>" <?php if((string) $filters['status'] === $status): echo 'selected'; endif; ?>><?php echo e(ucfirst($status)); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="<?php echo e(route('admin.inventory.purchase-orders.index')); ?>" class="btn btn-label-secondary">Reset</a>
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
                <th>PO Number</th>
                <th>Date</th>
                <th>Branch</th>
                <th>Vendor</th>
                <th>Status</th>
                <th>Items</th>
                <th class="text-end">Total Qty</th>
                <th class="text-end">Subtotal</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td class="fw-semibold"><?php echo e($order->po_number); ?></td>
                  <td><?php echo e(optional($order->po_date)->format('d-m-Y')); ?></td>
                  <td><?php echo e(optional($order->branch)->name ?: '-'); ?></td>
                  <td><?php echo e($order->vendor_name ?: '-'); ?></td>
                  <td>
                    <span
                      class="badge bg-label-<?php echo e($order->status === 'received' ? 'success' : ($order->status === 'cancelled' ? 'danger' : ($order->status === 'draft' ? 'warning' : 'primary'))); ?>">
                      <?php echo e(ucfirst($order->status)); ?>

                    </span>
                  </td>
                  <td><?php echo e($order->items_count ?? optional($order->items)->count()); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $order->total_qty, 0)); ?></td>
                  <td class="text-end"><?php echo e($money($order->subtotal)); ?></td>
                  <td class="text-end">
                    <a href="<?php echo e(route('admin.inventory.purchase-orders.show', $order->id)); ?>"
                      class="btn btn-sm btn-label-info">View</a>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="9" class="text-center text-muted py-5">
                    <?php echo e($setupRequired ? 'Purchase order setup is pending migration.' : 'No purchase orders found.'); ?>

                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if(method_exists($orders, 'links')): ?>
          <div class="card-body border-top">
            <?php echo e($orders->links()); ?>

          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/purchase-orders/index.blade.php ENDPATH**/ ?>