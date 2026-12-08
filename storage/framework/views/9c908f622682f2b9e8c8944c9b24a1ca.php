<?php $__env->startSection('title', 'Delivery Challans'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12"><?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h4 class="mb-1">Delivery Challans</h4>
        <p class="text-muted mb-0">Create and track partial dispatches against tax invoices.</p>
      </div>
      <?php if($canManage): ?>
        <a href="<?php echo e(route('delivery-challans.create')); ?>" class="btn btn-primary">
          <i class="icon-base ti tabler-plus me-1"></i>Create Challan
        </a>
      <?php endif; ?>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control" value="<?php echo e(request('search')); ?>"
                placeholder="Challan, invoice, or recipient">
            </div>
            <?php if($branches->count() > 1): ?>
              <div class="col-md-3">
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select">
                  <option value="">All branches</option>
                  <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($branch->id); ?>" <?php if((string) request('branch_id') === (string) $branch->id): echo 'selected'; endif; ?>>
                      <?php echo e($branch->name); ?>

                    </option>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
              </div>
            <?php endif; ?>
            <div class="col-md-2">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="">All</option>
                <?php $__currentLoopData = \App\Models\DeliveryChallan::STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($value); ?>" <?php if(request('status') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
            <div class="col-md-1 d-flex align-items-end">
              <button class="btn btn-primary w-100">Go</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Challan</th>
                <th>Date</th>
                <th>Recipient</th>
                <th>Invoice</th>
                <th>Branch</th>
                <th>Items</th>
                <th>Value</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $challans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $challan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td class="fw-semibold"><?php echo e($challan->challan_no); ?></td>
                  <td><?php echo e($challan->challan_date->format('d-m-Y')); ?></td>
                  <td><?php echo e($challan->recipient_name); ?></td>
                  <td><?php echo e($challan->invoice?->document_no ?: '-'); ?></td>
                  <td><?php echo e(optional($challan->branch)->name ?: '-'); ?></td>
                  <td><?php echo e($challan->items_count); ?></td>
                  <td><?php echo e(number_format((float) $challan->grand_total, 2)); ?></td>
                  <td>
                    <span class="badge bg-label-<?php echo e($challan->status === 'cancelled' ? 'danger' : ($challan->status === 'delivered' ? 'success' : 'primary')); ?>">
                      <?php echo e(\App\Models\DeliveryChallan::STATUSES[$challan->status] ?? ucfirst($challan->status)); ?>

                    </span>
                  </td>
                  <td class="text-end">
                    <a href="<?php echo e(route('delivery-challans.show', $challan)); ?>" class="btn btn-sm btn-label-info">View</a>
                    <?php if($canManage && $challan->status !== 'cancelled'): ?>
                      <a href="<?php echo e(route('delivery-challans.edit', $challan)); ?>" class="btn btn-sm btn-primary">Edit</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="9" class="text-center text-muted py-5">No Delivery Challans found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="card-body border-top"><?php echo e($challans->links()); ?></div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/delivery-challans/index.blade.php ENDPATH**/ ?>