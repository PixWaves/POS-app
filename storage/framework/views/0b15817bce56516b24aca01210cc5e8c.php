<?php $__env->startSection('title', 'Edit User'); ?>

<?php $__env->startSection('content'); ?>
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header">
            <h4 class="card-title mb-1">Edit User</h4>
            <p class="text-muted mb-0">Update user details, role, branch access, and login mail.</p>
          </div>

          <div class="card-body">
            <?php if($errors->any()): ?>
              <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                  <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($error); ?></li>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
              </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('admin.users.update', $user->id)); ?>">
              <?php echo csrf_field(); ?>
              <?php echo method_field('PUT'); ?>

              <div class="row g-4">
                <div class="col-md-6">
                  <label class="form-label">Name <span class="text-danger">*</span></label>
                  <input type="text" name="name" value="<?php echo e(old('name', $user->name)); ?>" required
                    class="form-control">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Username</label>
                  <input type="text" name="username" value="<?php echo e(old('username', $user->username)); ?>"
                    class="form-control">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Email <span class="text-danger">*</span></label>
                  <input type="email" name="email" value="<?php echo e(old('email', $user->email)); ?>" required
                    class="form-control">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Phone</label>
                  <input type="text" name="phone" value="<?php echo e(old('phone', $user->phone)); ?>" class="form-control">
                </div>

                <?php echo $__env->make('admin.users._staff_fields', ['user' => $user], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                <div class="col-md-6">
                  <label class="form-label">New Password</label>
                  <input type="text" name="password" class="form-control"
                    placeholder="Leave blank to keep current password">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Role <span class="text-danger">*</span></label>
                  <select name="role" required class="form-select">
                    <option value="">Select Role</option>
                    <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($role); ?>" <?php echo e(old('role', $currentRole) === $role ? 'selected' : ''); ?>>
                        <?php echo e($role); ?>

                      </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Branch Access</label>
                  <select name="branch_ids[]" class="form-select" multiple>
                    <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($branch->id); ?>"
                        <?php echo e(collect(old('branch_ids', $selectedBranchIds))->contains($branch->id) ? 'selected' : ''); ?>>
                        <?php echo e($branch->name); ?> - <?php echo e($branch->city); ?>

                      </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Default Branch</label>
                  <select name="default_branch_id" class="form-select">
                    <option value="">Select Default Branch</option>
                    <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($branch->id); ?>"
                        <?php echo e((string) old('default_branch_id', $user->default_branch_id) === (string) $branch->id ? 'selected' : ''); ?>>
                        <?php echo e($branch->name); ?> - <?php echo e($branch->city); ?>

                      </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </select>
                </div>

                <div class="col-md-6 d-flex align-items-end">
                  <div class="w-100">
                    <div class="form-check form-switch mb-3">
                      <input class="form-check-input" type="checkbox" id="can_login" name="can_login" value="1"
                        <?php echo e(old('can_login', $user->can_login) ? 'checked' : ''); ?>>
                      <label class="form-check-label" for="can_login">Give Login Access</label>
                    </div>

                    <div class="form-check form-switch mb-3">
                      <input class="form-check-input" type="checkbox" id="reset_password" name="reset_password"
                        value="1">
                      <label class="form-check-label" for="reset_password">Reset Password and Send New Login Mail</label>
                    </div>

                    <div class="form-check form-switch">
                      <input class="form-check-input" type="checkbox" id="status" name="status" value="1"
                        <?php echo e(old('status', $user->status) ? 'checked' : ''); ?>>
                      <label class="form-check-label" for="status">Active</label>
                    </div>
                  </div>
                </div>
              </div>

              <div class="mt-4 d-flex justify-content-end gap-2">
                <a href="<?php echo e(route('admin.users.index')); ?>" class="btn btn-label-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update User</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/users/edit.blade.php ENDPATH**/ ?>