<?php $__env->startSection('title', 'Edit Marketing Person'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <div class="card">
        <div class="card-header border-bottom">
          <h4 class="mb-1">Edit Marketing Person</h4>
          <p class="text-muted mb-0"><?php echo e($marketingPerson->employee_id); ?> · <?php echo e($marketingPerson->name); ?></p>
        </div>
        <div class="card-body pt-5">
          <form method="POST" action="<?php echo e(route('admin.marketing-people.update', $marketingPerson)); ?>">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <?php echo $__env->make('admin.marketing-people._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/marketing-people/edit.blade.php ENDPATH**/ ?>