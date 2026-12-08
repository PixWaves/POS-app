<?php $__env->startSection('title', 'Users'); ?>

<?php $__env->startSection('content'); ?>
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="card">
      <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4">
        <div>
          <h4 class="card-title mb-1">Users</h4>
          <p class="text-muted mb-0">Manage business users, roles, and branch wise access.</p>
        </div>
        <a href="<?php echo e(route('admin.users.create')); ?>" class="btn btn-primary">
          <i class="icon-base ti tabler-plus me-1"></i> Create User
        </a>
      </div>

      <div class="card-body">
        <?php if(session('success')): ?>
          <div class="alert alert-success alert-dismissible" role="alert">
            <?php echo e(session('success')); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <?php if(session('error')): ?>
          <div class="alert alert-danger alert-dismissible" role="alert">
            <?php echo e(session('error')); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <div class="table-responsive text-nowrap">
          <table class="table table-hover align-middle">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>User</th>
                <th>Contact</th>
                <th>Role</th>
                <th>Default Branch</th>
                <th>Branch Access</th>
                <th>Login Access</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($user->id); ?></td>

                  <td>
                    <div class="d-flex flex-column">
                      <span class="fw-medium text-heading"><?php echo e($user->name); ?></span>
                      <small class="text-muted d-block"><?php echo e($user->employee_code ?: 'No employee code'); ?> · <?php echo e($user->designation ?: 'Designation not set'); ?></small>
                      <small class="text-muted"><?php echo e($user->username ?: '-'); ?></small>
                    </div>
                  </td>

                  <td>
                    <div class="d-flex flex-column">
                      <span><?php echo e($user->email ?: '-'); ?></span>
                      <small class="text-muted"><?php echo e($user->phone ?: '-'); ?></small>
                    </div>
                  </td>

                  <td>
                    <?php $roles = $user->getRoleNames(); ?>
                    <?php if($roles->count()): ?>
                      <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <span class="badge bg-label-primary me-1"><?php echo e($role); ?></span>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php else: ?>
                      <span class="badge bg-label-secondary">No Role</span>
                    <?php endif; ?>
                  </td>

                  <td>
                    <?php echo e(optional($user->defaultBranch)->name ?: '-'); ?>

                  </td>

                  <td style="min-width: 220px;">
                    <?php $__empty_2 = true; $__currentLoopData = $user->branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
                      <span class="badge bg-label-info me-1 mb-1">
                        <?php echo e($branch->name); ?>

                        <?php if((bool) $branch->pivot->is_primary): ?>
                          (Primary)
                        <?php endif; ?>
                      </span>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
                      <span class="text-muted">All branch / Not assigned</span>
                    <?php endif; ?>
                  </td>

                  <td>
                    <?php if($user->can_login): ?>
                      <span class="badge bg-label-success">Enabled</span>
                    <?php else: ?>
                      <span class="badge bg-label-warning">Disabled</span>
                    <?php endif; ?>
                  </td>

                  <td>
                    <?php if($user->status): ?>
                      <span class="badge bg-label-success">Active</span>
                    <?php else: ?>
                      <span class="badge bg-label-danger">Inactive</span>
                    <?php endif; ?>
                  </td>

                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="<?php echo e(route('admin.users.edit', $user->id)); ?>"
                        class="btn btn-sm btn-icon btn-text-secondary rounded-pill">
                        <i class="icon-base ti tabler-edit icon-md"></i>
                      </a>

                      <form action="<?php echo e(route('admin.users.destroy', $user->id)); ?>" method="POST"
                        onsubmit="return confirm('Delete this user?')">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit" class="btn btn-sm btn-icon btn-text-danger rounded-pill">
                          <i class="icon-base ti tabler-trash icon-md"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="9" class="text-center text-muted py-4">No users found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if(method_exists($users, 'links')): ?>
          <div class="mt-4 d-flex justify-content-end">
            <?php echo e($users->links()); ?>

          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/users/index.blade.php ENDPATH**/ ?>