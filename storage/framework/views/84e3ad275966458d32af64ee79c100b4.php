<?php $__env->startSection('title', 'Marketing People'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12"><?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <h4 class="mb-1">Marketing Person Management</h4>
            <p class="text-muted mb-0">Manage invoice assignees and their active status.</p>
          </div>
          <a href="<?php echo e(route('admin.marketing-people.create')); ?>" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i> Add Marketing Person
          </a>
        </div>
        <div class="card-body border-bottom">
          <form method="GET" class="row g-3">
            <div class="col-md-8">
              <input type="search" name="search" class="form-control" value="<?php echo e(request('search')); ?>"
                placeholder="Search name, mobile, email, ID, or team">
            </div>
            <div class="col-md-2">
              <select name="status" class="form-select">
                <option value="">All statuses</option>
                <option value="active" <?php if(request('status') === 'active'): echo 'selected'; endif; ?>>Active</option>
                <option value="inactive" <?php if(request('status') === 'inactive'): echo 'selected'; endif; ?>>Inactive</option>
              </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
              <button class="btn btn-primary" type="submit">Search</button>
              <a class="btn btn-label-secondary" href="<?php echo e(route('admin.marketing-people.index')); ?>">Reset</a>
            </div>
          </form>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Name / ID</th><th>Contact</th><th>Team</th><th>Joining Date</th><th>Invoices</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $people; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><a class="fw-semibold" href="<?php echo e(route('admin.marketing-people.show', $person)); ?>"><?php echo e($person->name); ?></a><div class="small text-muted"><?php echo e($person->employee_id); ?></div></td>
                  <td><?php echo e($person->mobile); ?><div class="small text-muted"><?php echo e($person->email ?: '-'); ?></div></td>
                  <td><?php echo e($person->team ?: '-'); ?></td>
                  <td><?php echo e(optional($person->joining_date)->format('d-m-Y') ?: '-'); ?></td>
                  <td><?php echo e(number_format($person->invoices_count)); ?></td>
                  <td><span class="badge bg-label-<?php echo e($person->status ? 'success' : 'secondary'); ?>"><?php echo e($person->status ? 'Active' : 'Inactive'); ?></span></td>
                  <td class="text-end">
                    <a class="btn btn-sm btn-icon btn-label-primary" title="Edit" href="<?php echo e(route('admin.marketing-people.edit', $person)); ?>"><i class="icon-base ti tabler-edit"></i></a>
                    <form method="POST" action="<?php echo e(route('admin.marketing-people.toggle-status', $person)); ?>" class="d-inline"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><button class="btn btn-sm btn-icon btn-label-warning" title="Toggle status"><i class="icon-base ti tabler-switch"></i></button></form>
                    <form method="POST" action="<?php echo e(route('admin.marketing-people.destroy', $person)); ?>" class="d-inline" onsubmit="return confirm('Delete this marketing person?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-icon btn-label-danger" title="Delete"><i class="icon-base ti tabler-trash"></i></button></form>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="text-center text-muted py-5">No marketing people found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if($people->hasPages()): ?><div class="card-body border-top"><?php echo e($people->links()); ?></div><?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/marketing-people/index.blade.php ENDPATH**/ ?>