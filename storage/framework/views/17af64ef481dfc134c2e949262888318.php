<?php $__env->startSection('title', 'Shareholders & Loans'); ?>

<?php $__env->startSection('content'); ?>
  <?php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . number_format((float) $value, 2);
    $rolePrefix = auth()->user()->hasRole('Directors') ? 'directors' : (auth()->user()->hasRole('Accounts') ? 'accounts' : (auth()->user()->hasRole('Auditor') ? 'auditor' : 'admin'));
  ?>

  <div class="row g-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h4 class="card-title mb-1">Shareholders & Loans</h4>
          <p class="text-muted mb-0">Maintain company share details, profit share percentages, loans, and interest amounts.</p>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Auto Profit Earned</span>
          <h4 class="mb-0 text-success"><?php echo e($money($profitSummary['total_profit'] ?? 0)); ?></h4>
          <div class="small text-muted">Taxable sales minus purchase cost</div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Profit Allotted</span>
          <h4 class="mb-0 text-primary"><?php echo e($money($profitSummary['allocated_profit'] ?? 0)); ?></h4>
          <div class="small text-muted">Entered against shareholders</div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Remaining Profit</span>
          <h4 class="mb-0 text-warning"><?php echo e($money($profitSummary['remaining_profit'] ?? 0)); ?></h4>
          <div class="small text-muted">Auto profit minus allotted profit</div>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card h-100">
        <div class="card-header border-bottom"><h5 class="mb-0">Add Shareholder</h5></div>
        <div class="card-body">
          <form method="POST" action="<?php echo e(route($rolePrefix . '.ownership-finance.shareholders.store')); ?>" class="row g-3">
            <?php echo csrf_field(); ?>
            <div class="col-12"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input name="phone" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Share %</label><input type="number" step="0.01" name="share_percent" class="form-control" value="0"></div>
            <div class="col-md-6"><label class="form-label">Share Amount</label><input type="number" step="0.01" name="share_amount" class="form-control" value="0"></div>
            <div class="col-md-6"><label class="form-label">Profit Allotted</label><input type="number" step="0.01" name="profit_allotted_amount" class="form-control" value="0"></div>
            <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
            <div class="col-12 text-end"><button class="btn btn-primary">Save Shareholder</button></div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-7">
      <div class="card h-100">
        <div class="card-header border-bottom"><h5 class="mb-0">Shareholder List</h5></div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name</th><th>Phone</th><th class="text-end">Share %</th><th class="text-end">Expected Profit</th><th class="text-end">Allotted</th><th class="text-end">Balance</th><th>Status</th></tr></thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $shareholders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $shareholder): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                  $expectedProfit = round(((float) ($profitSummary['total_profit'] ?? 0) * (float) $shareholder->share_percent) / 100, 2);
                  $profitBalance = $expectedProfit - (float) $shareholder->profit_allotted_amount;
                ?>
                <tr>
                  <td><div class="fw-semibold"><?php echo e($shareholder->name); ?></div><small><?php echo e($shareholder->email); ?></small></td>
                  <td><?php echo e($shareholder->phone ?: '-'); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $shareholder->share_percent, 2)); ?>%</td>
                  <td class="text-end"><?php echo e($money($expectedProfit)); ?><div class="small text-muted">Capital <?php echo e($money($shareholder->share_amount)); ?></div></td>
                  <td class="text-end">
                    <form method="POST" action="<?php echo e(route($rolePrefix . '.ownership-finance.shareholders.update', $shareholder)); ?>" class="d-inline-flex gap-2 justify-content-end">
                      <?php echo csrf_field(); ?>
                      <?php echo method_field('PUT'); ?>
                      <input type="hidden" name="name" value="<?php echo e($shareholder->name); ?>">
                      <input type="hidden" name="phone" value="<?php echo e($shareholder->phone); ?>">
                      <input type="hidden" name="email" value="<?php echo e($shareholder->email); ?>">
                      <input type="hidden" name="share_percent" value="<?php echo e($shareholder->share_percent); ?>">
                      <input type="hidden" name="share_amount" value="<?php echo e($shareholder->share_amount); ?>">
                      <input type="hidden" name="notes" value="<?php echo e($shareholder->notes); ?>">
                      <input type="hidden" name="status" value="<?php echo e($shareholder->status ? 1 : 0); ?>">
                      <input type="number" step="0.01" name="profit_allotted_amount" class="form-control form-control-sm text-end" style="width: 120px;" value="<?php echo e($shareholder->profit_allotted_amount); ?>">
                      <button class="btn btn-sm btn-label-primary">Save</button>
                    </form>
                  </td>
                  <td class="text-end <?php echo e($profitBalance >= 0 ? 'text-warning' : 'text-danger'); ?>"><?php echo e($money($profitBalance)); ?></td>
                  <td><span class="badge bg-label-<?php echo e($shareholder->status ? 'success' : 'secondary'); ?>"><?php echo e($shareholder->status ? 'Active' : 'Inactive'); ?></span></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="text-center text-muted">No shareholders added.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card h-100">
        <div class="card-header border-bottom"><h5 class="mb-0">Add Loan</h5></div>
        <div class="card-body">
          <form method="POST" action="<?php echo e(route($rolePrefix . '.ownership-finance.loans.store')); ?>" class="row g-3">
            <?php echo csrf_field(); ?>
            <div class="col-12"><label class="form-label">Lender Name</label><input name="lender_name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Loan Amount</label><input type="number" step="0.01" name="loan_amount" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Monthly Interest %</label><input type="number" step="0.01" name="interest_percent" class="form-control" value="0"></div>
            <div class="col-md-6"><label class="form-label">Monthly Interest Amount</label><input type="number" step="0.01" name="monthly_interest_amount" class="form-control" value="0"></div>
            <div class="col-md-6"><label class="form-label">Total Interest Paid</label><input type="number" step="0.01" name="total_interest_paid" class="form-control" value="0"></div>
            <div class="col-12"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control"></div>
            <div class="col-12 text-end"><button class="btn btn-primary">Save Loan</button></div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-7">
      <div class="card h-100">
        <div class="card-header border-bottom"><h5 class="mb-0">Loan List</h5></div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Lender</th><th class="text-end">Loan</th><th class="text-end">Monthly Interest</th><th class="text-end">Total Interest</th><th>Status</th></tr></thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $loans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $loan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($loan->lender_name); ?></td>
                  <td class="text-end"><?php echo e($money($loan->loan_amount)); ?></td>
                  <td class="text-end"><?php echo e($money($loan->monthly_interest_amount)); ?></td>
                  <td class="text-end"><?php echo e($money($loan->total_interest_paid)); ?></td>
                  <td><span class="badge bg-label-<?php echo e($loan->status ? 'success' : 'secondary'); ?>"><?php echo e($loan->status ? 'Active' : 'Inactive'); ?></span></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="5" class="text-center text-muted">No loans added.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/contentNavbarLayout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/ownership-finance/index.blade.php ENDPATH**/ ?>