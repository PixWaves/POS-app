<?php $__env->startSection('title', 'Marketing Person Details'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row">
    <div class="col-lg-8 mx-auto">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <div><h4 class="mb-1"><?php echo e($marketingPerson->name); ?></h4><p class="text-muted mb-0"><?php echo e($marketingPerson->employee_id); ?></p></div>
          <div class="d-flex gap-2"><a href="<?php echo e(route('admin.marketing-people.index')); ?>" class="btn btn-label-secondary">Back</a><a href="<?php echo e(route('admin.marketing-people.edit', $marketingPerson)); ?>" class="btn btn-primary">Edit</a></div>
        </div>
        <div class="card-body pt-5">
          <dl class="row mb-0">
            <dt class="col-sm-4">Mobile</dt><dd class="col-sm-8"><?php echo e($marketingPerson->mobile); ?></dd>
            <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?php echo e($marketingPerson->email ?: '-'); ?></dd>
            <dt class="col-sm-4">Team</dt><dd class="col-sm-8"><?php echo e($marketingPerson->team ?: '-'); ?></dd>
            <dt class="col-sm-4">Joining Date</dt><dd class="col-sm-8"><?php echo e(optional($marketingPerson->joining_date)->format('d-m-Y') ?: '-'); ?></dd>
            <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?php echo e($marketingPerson->status ? 'Active' : 'Inactive'); ?></dd>
            <dt class="col-sm-4">Assigned Invoices</dt><dd class="col-sm-8"><?php echo e(number_format($marketingPerson->invoices_count)); ?></dd>
            <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?php echo nl2br(e($marketingPerson->address ?: '-')); ?></dd>
            <dt class="col-sm-4">Notes</dt><dd class="col-sm-8"><?php echo nl2br(e($marketingPerson->notes ?: '-')); ?></dd>
          </dl>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/marketing-people/show.blade.php ENDPATH**/ ?>