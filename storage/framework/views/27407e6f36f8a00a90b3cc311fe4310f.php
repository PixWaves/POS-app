<?php $__env->startSection('title', ($partyLabel ?? 'Dealer') . 's'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1"><?php echo e($partyLabel ?? 'Dealer'); ?>s</h4>
          <p class="text-muted mb-0">
            <?php echo e(($partyType ?? 'dealer') === 'vendor'
                ? 'Vendor creation, supplier documents, purchase terms, and TDS defaults.'
                : 'Dealer creation, uploaded applications, and credit/sales reporting.'); ?>

          </p>
        </div>

        <?php if($canManageDealers): ?>
          <a href="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.create', $routeParams)); ?>" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i> Add <?php echo e($partyLabel ?? 'Dealer'); ?>

          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Total <?php echo e($partyLabel ?? 'Dealer'); ?>s</div>
          <h3 class="mb-0"><?php echo e($summary['total_dealers'] ?? 0); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Active <?php echo e($partyLabel ?? 'Dealer'); ?>s</div>
          <h3 class="mb-0"><?php echo e($summary['active_dealers'] ?? 0); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Credit Limit</div>
          <h3 class="mb-0"><?php echo e(number_format((float) ($summary['credit_limit_total'] ?? 0), 2)); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Opening Balance</div>
          <h3 class="mb-0"><?php echo e(number_format((float) ($summary['opening_balance_total'] ?? 0), 2)); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Total Purchase Amount</div>
          <h3 class="mb-0"><?php echo e(number_format((float) ($summary['purchase_total'] ?? 0), 2)); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Paid Amount</div>
          <h3 class="mb-0 text-success"><?php echo e(number_format((float) ($summary['paid_total'] ?? 0), 2)); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Pending Amount</div>
          <h3 class="mb-0 text-danger"><?php echo e(number_format((float) ($summary['pending_total'] ?? 0), 2)); ?></h3>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control" value="<?php echo e(request('search')); ?>"
                placeholder="<?php echo e($partyLabel ?? 'Dealer'); ?> code / name / phone / GSTIN">
            </div>

            <?php if(!$isBranchRestricted && ($partyType ?? 'dealer') === 'vendor'): ?>
              <div class="col-md-2">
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
            <?php endif; ?>

            <div class="col-md-2">
              <label class="form-label">State</label>
              <select name="state" class="form-select">
                <option value="">All States</option>
                <?php $__currentLoopData = $states; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $state): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($state); ?>" <?php if(request('state') === $state): echo 'selected'; endif; ?>><?php echo e($state); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>

            <div class="col-md-2">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="">All</option>
                <option value="1" <?php if(request('status') === '1'): echo 'selected'; endif; ?>>Active</option>
                <option value="0" <?php if(request('status') === '0'): echo 'selected'; endif; ?>>Inactive</option>
              </select>
            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary w-100">Filter</button>
              <a href="<?php echo e(url()->current()); ?>" class="btn btn-label-secondary">Reset</a>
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
                <th><?php echo e($partyLabel ?? 'Dealer'); ?> ID</th>
                <th>Business Name</th>
                <th>Availability</th>
                <th>State</th>
                <th>GSTIN</th>
                <th>Phone</th>
                <th class="text-end">Purchase</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Pending</th>
                <th class="text-end">Opening</th>
                <th class="text-end">Credit Limit</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $dealers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dealer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td class="fw-semibold"><?php echo e($dealer->dealer_code); ?></td>
                  <td>
                    <div class="fw-semibold"><?php echo e($dealer->business_name); ?></div>
                    <small class="text-muted"><?php echo e($dealer->contact_person ?: '-'); ?></small>
                  </td>
                  <td><?php echo e(($partyType ?? $dealer->party_type) === 'vendor' ? ($dealer->branch?->name ?: 'Shared') : 'All Branches'); ?></td>
                  <td><?php echo e($dealer->state ?: '-'); ?></td>
                  <td><?php echo e($dealer->gstin ?: '-'); ?></td>
                  <td><?php echo e($dealer->phone ?: '-'); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) ($dealer->total_purchase_amount ?? 0), 2)); ?></td>
                  <td class="text-end text-success"><?php echo e(number_format((float) ($dealer->total_paid_amount ?? 0), 2)); ?></td>
                  <td class="text-end text-danger"><?php echo e(number_format((float) ($dealer->total_pending_amount ?? 0), 2)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) ($dealer->opening_balance ?? 0), 2)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) ($dealer->credit_limit ?? 0), 2)); ?></td>
                  <td>
                    <span class="badge bg-label-<?php echo e($dealer->status ? 'success' : 'danger'); ?>">
                      <?php echo e($dealer->status ? 'Active' : 'Inactive'); ?>

                    </span>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.show', $routeParams + ['dealer' => $dealer->id])); ?>"
                        class="btn btn-sm btn-label-info">View</a>
                      <?php if($canManageDealers): ?>
                        <a href="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.edit', $routeParams + ['dealer' => $dealer->id])); ?>"
                          class="btn btn-sm btn-primary">Edit</a>
                        <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.toggle-status')): ?>
                          <form method="POST"
                            action="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.toggle-status', $routeParams + ['dealer' => $dealer->id])); ?>">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('PATCH'); ?>
                            <button type="submit"
                              class="btn btn-sm btn-label-<?php echo e($dealer->status ? 'warning' : 'success'); ?>">
                              <?php echo e($dealer->status ? 'Inactive' : 'Active'); ?>

                            </button>
                          </form>
                        <?php endif; ?>
                        <form method="POST"
                          action="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.destroy', $routeParams + ['dealer' => $dealer->id])); ?>"
                          onsubmit="return confirm('Delete this <?php echo e(strtolower($partyLabel ?? 'dealer')); ?>?');">
                          <?php echo csrf_field(); ?>
                          <?php echo method_field('DELETE'); ?>
                          <button type="submit" class="btn btn-sm btn-label-danger">Delete</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="13" class="text-center py-5 text-muted">No <?php echo e(strtolower($partyLabel ?? 'dealer')); ?>s found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="card-body border-top">
          <?php echo e($dealers->links()); ?>

        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/dealers/index.blade.php ENDPATH**/ ?>