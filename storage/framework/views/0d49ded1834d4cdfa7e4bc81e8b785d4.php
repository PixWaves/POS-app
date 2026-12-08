<?php $__env->startSection('title', 'Branches'); ?>

<?php $__env->startSection('content'); ?>
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
      <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
          <h4 class="card-title mb-1">Branches</h4>
          <p class="text-muted mb-0">Create and manage showroom, warehouse, and branch locations.</p>
        </div>

        <a href="<?php echo e(route('admin.branches.create')); ?>" class="btn btn-primary">
          <i class="icon-base ti tabler-plus me-1"></i> Add Branch
        </a>
      </div>

      <div class="card-body">
        <?php if(session('success')): ?>
          <div class="alert alert-success alert-dismissible" role="alert">
            <?php echo e(session('success')); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Code</th>
                <th>Type</th>
                <th>City</th>
                <th>Contact</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($branch->id); ?></td>
                  <td class="fw-medium"><?php echo e($branch->name); ?></td>
                  <td><?php echo e($branch->code ?: '-'); ?></td>
                  <td>
                    <span class="badge bg-label-info"><?php echo e(ucfirst($branch->branch_type)); ?></span>
                  </td>
                  <td><?php echo e($branch->city ?: '-'); ?></td>
                  <td>
                    <div><?php echo e($branch->contact_person ?: '-'); ?></div>
                    <small class="text-muted"><?php echo e($branch->phone ?: '-'); ?></small>
                  </td>
                  <td>
                    <?php if($branch->status): ?>
                      <span class="badge bg-label-success">Active</span>
                    <?php else: ?>
                      <span class="badge bg-label-danger">Inactive</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="<?php echo e(route('admin.branches.show', $branch->id)); ?>"
                        class="btn btn-sm btn-icon btn-text-primary rounded-pill">
                        <i class="icon-base ti tabler-eye"></i>
                      </a>
                      <a href="<?php echo e(route('admin.branches.edit', $branch->id)); ?>"
                        class="btn btn-sm btn-icon btn-text-secondary rounded-pill">
                        <i class="icon-base ti tabler-edit"></i>
                      </a>

                      <form method="POST" action="<?php echo e(route('admin.branches.destroy', $branch->id)); ?>"
                        onsubmit="return confirm('Delete this branch?')">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit" class="btn btn-sm btn-icon btn-text-danger rounded-pill">
                          <i class="icon-base ti tabler-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="8" class="text-center text-muted py-4">No branches found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="mt-4 d-flex justify-content-end">
          <?php echo e($branches->links()); ?>

        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/branches/index.blade.php ENDPATH**/ ?>