<?php $__env->startSection('title', 'AMC Report'); ?>
<?php $__env->startSection('content'); ?>
  <?php
    $totals = $totals ?? (object) ['total_subscriptions' => 0, 'active_subscriptions' => 0, 'total_amount' => 0, 'active_amount' => 0];
  ?>
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
      <h3 class="mb-1">AMC Report</h3>
      <p class="text-muted mb-0">Subscription count and amount for the selected period.</p>
    </div>
    <a href="<?php echo e(route('amc-contracts.index')); ?>" class="btn btn-label-secondary">All Subscriptions</a>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      <form class="row g-3">
        <div class="col-md-3">
          <label class="form-label">From Date</label>
          <input type="date" name="from_date" class="form-control" value="<?php echo e($fromDate); ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">To Date</label>
          <input type="date" name="to_date" class="form-control" value="<?php echo e($toDate); ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Branch</label>
          <select name="branch_id" class="form-select">
            <option value="">All Branches</option>
            <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($branch->id); ?>" <?php if((string) request('branch_id') === (string) $branch->id): echo 'selected'; endif; ?>><?php echo e($branch->name); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="">All statuses</option>
            <?php $__currentLoopData = ['active', 'expired', 'cancelled', 'renewed']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <option value="<?php echo e($status); ?>" <?php if(request('status') === $status): echo 'selected'; endif; ?>><?php echo e(ucfirst($status)); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </select>
        </div>
        <div class="col-12">
          <button class="btn btn-primary">Apply Filters</button>
        </div>
      </form>
    </div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-md-3">
      <div class="card h-100"><div class="card-body">
        <span class="text-muted d-block mb-1">Total Subscriptions</span>
        <h4 class="mb-0"><?php echo e(number_format((int) $totals->total_subscriptions)); ?></h4>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card h-100"><div class="card-body">
        <span class="text-muted d-block mb-1">Active Subscriptions</span>
        <h4 class="mb-0 text-success"><?php echo e(number_format((int) $totals->active_subscriptions)); ?></h4>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card h-100"><div class="card-body">
        <span class="text-muted d-block mb-1">Total Amount</span>
        <h4 class="mb-0">₹<?php echo e(number_format((float) $totals->total_amount, 2)); ?></h4>
      </div></div>
    </div>
    <div class="col-md-3">
      <div class="card h-100"><div class="card-body">
        <span class="text-muted d-block mb-1">Active Amount</span>
        <h4 class="mb-0 text-success">₹<?php echo e(number_format((float) $totals->active_amount, 2)); ?></h4>
      </div></div>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Contract</th>
            <th>Customer</th>
            <th>Product / Model</th>
            <th>Period</th>
            <th class="text-end">Amount</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php $__empty_1 = true; $__currentLoopData = $contracts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $contract): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <td>
                <strong><?php echo e($contract->contract_no); ?></strong>
                <div class="small text-muted"><?php echo e($contract->branch?->name); ?></div>
              </td>
              <td><?php echo e($contract->customer?->name); ?></td>
              <td><?php echo e($contract->product_name); ?><div class="small text-muted"><?php echo e($contract->model_number); ?></div></td>
              <td><?php echo e($contract->start_date?->format('d M Y')); ?> – <?php echo e($contract->end_date?->format('d M Y')); ?></td>
              <td class="text-end">₹<?php echo e(number_format((float) $contract->amount, 2)); ?></td>
              <td><span class="badge bg-label-<?php echo e($contract->status === 'active' ? 'success' : 'secondary'); ?>"><?php echo e(ucfirst($contract->status)); ?></span></td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr><td colspan="6" class="text-center py-5 text-muted">No AMC subscriptions found for this period.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer"><?php echo e($contracts->links()); ?></div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/amc-contracts/report.blade.php ENDPATH**/ ?>