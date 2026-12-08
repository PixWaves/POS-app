<?php $__env->startSection('title', 'Edit Terms & Conditions'); ?>
<?php $__env->startSection('content'); ?>
<div class="card border-0 shadow-sm">
  <div class="card-header border-bottom"><h4 class="mb-1">Edit Terms & Conditions</h4><p class="text-muted mb-0">Changes affect future selections only.</p></div>
  <form method="POST" action="<?php echo e(route('admin.term-conditions.update', $termCondition)); ?>">
    <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
    <div class="card-body"><?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?> <?php echo $__env->make('admin.term-conditions._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    <div class="card-footer text-end"><a href="<?php echo e(route('admin.term-conditions.index')); ?>" class="btn btn-label-secondary">Cancel</a> <button class="btn btn-primary">Update Term</button></div>
  </form>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/term-conditions/edit.blade.php ENDPATH**/ ?>