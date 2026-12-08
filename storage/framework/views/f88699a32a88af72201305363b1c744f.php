<?php $__env->startSection('title', 'Create Delivery Challan'); ?>

<?php $__env->startSection('content'); ?>
  <form method="POST" action="<?php echo e(route('delivery-challans.store')); ?>">
    <?php echo csrf_field(); ?>
    <?php echo $__env->make('admin.delivery-challans._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/delivery-challans/create.blade.php ENDPATH**/ ?>