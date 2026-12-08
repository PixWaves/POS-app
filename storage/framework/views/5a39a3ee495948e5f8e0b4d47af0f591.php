<?php $__env->startSection('title', 'Purchase Needed'); ?>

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
          <h4 class="mb-1">Purchase Needed</h4>
          <p class="text-muted mb-0">Low-stock and out-of-stock products that need replenishment.</p>
        </div>
        <a href="<?php echo e(route('admin.inventory.purchase-orders.index')); ?>" class="btn btn-label-primary">Purchase Orders</a>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card h-100 border shadow-none">
        <div class="card-body">
          <div class="text-muted">Items To Replenish</div>
          <h3 class="mb-0"><?php echo e(number_format((int) ($summary->total_items ?? 0))); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card h-100 border shadow-none">
        <div class="card-body">
          <div class="text-muted">Out Of Stock</div>
          <h3 class="mb-0 text-danger"><?php echo e(number_format((int) ($summary->out_of_stock_items ?? 0))); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card h-100 border shadow-none">
        <div class="card-body">
          <div class="text-muted">Suggested Qty</div>
          <h3 class="mb-0"><?php echo e(number_format((float) ($summary->suggested_qty ?? 0), 0)); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card h-100 border shadow-none">
        <div class="card-body">
          <div class="text-muted">Estimated Cost</div>
          <h3 class="mb-0 text-primary"><?php echo e($money($summary->estimated_cost ?? 0)); ?></h3>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control"
                value="<?php echo e($filters['search']); ?>" placeholder="Product, Item Code, model">
            </div>
            <div class="col-md-4">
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
            <div class="col-md-4 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="<?php echo e(route('admin.inventory.purchase-needed.index')); ?>" class="btn btn-label-secondary">Reset</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card border shadow-none h-100">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Branch Wise Summary</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Branch</th>
                <th class="text-end">Items</th>
                <th class="text-end">Out</th>
                <th class="text-end">Qty</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $branchWise; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($branch->branch_name ?: 'Unassigned'); ?></td>
                  <td class="text-end"><?php echo e(number_format((int) $branch->total_items)); ?></td>
                  <td class="text-end text-danger"><?php echo e(number_format((int) $branch->out_of_stock_items)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $branch->suggested_qty, 0)); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="4" class="text-center text-muted">No low-stock branches found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-8">
      <div class="card border shadow-none">
        <div class="card-header border-bottom">
          <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Low Stock Items</h5>
            <span class="text-muted small">Select items and generate a purchase order draft.</span>
          </div>
        </div>
        <form method="POST" action="<?php echo e(route('admin.inventory.purchase-needed.generate-po')); ?>">
          <?php echo csrf_field(); ?>
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 40px;"><input type="checkbox" id="selectAllItems"></th>
                  <th>Product</th>
                  <th>Branch</th>
                  <th>Item Code</th>
                  <th>Model</th>
                  <th class="text-end">Stock</th>
                  <th class="text-end">Reorder</th>
                  <th class="text-end">Need Qty</th>
                  <th class="text-end">Unit Cost</th>
                </tr>
              </thead>
              <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                  <?php
                    $neededQty = max((int) $item->reorder_level - (int) $item->current_stock, 0);
                  ?>
                  <tr>
                    <td>
                      <input type="checkbox" name="items[]" value="<?php echo e($item->id); ?>" class="item-checkbox">
                    </td>
                    <td class="fw-semibold"><?php echo e($item->name); ?></td>
                    <td><?php echo e(optional($item->branch)->name ?: 'Unassigned'); ?></td>
                    <td><?php echo e($item->item_code ?: '-'); ?></td>
                    <td><?php echo e($item->model_no ?: '-'); ?></td>
                    <td class="text-end <?php echo e((float) $item->current_stock <= 0 ? 'text-danger fw-semibold' : ''); ?>">
                      <?php echo e(number_format((float) $item->current_stock, 0)); ?>

                    </td>
                    <td class="text-end"><?php echo e(number_format((float) $item->reorder_level, 0)); ?></td>
                    <td class="text-end"><?php echo e(number_format($neededQty > 0 ? $neededQty : 1, 0)); ?></td>
                    <td class="text-end"><?php echo e(number_format((float) $item->purchase_price, 2)); ?></td>
                  </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                  <tr>
                    <td colspan="9" class="text-center text-muted py-5">No low-stock products found.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="card-body border-top d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <div>
              <?php if(method_exists($items, 'links')): ?>
                <?php echo e($items->links()); ?>

              <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary">Generate Purchase Order</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const selectAll = document.getElementById('selectAllItems');
      if (!selectAll) {
        return;
      }

      selectAll.addEventListener('change', function() {
        document.querySelectorAll('.item-checkbox').forEach(checkbox => {
          checkbox.checked = selectAll.checked;
        });
      });
    });
  </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/purchase-needed/index.blade.php ENDPATH**/ ?>