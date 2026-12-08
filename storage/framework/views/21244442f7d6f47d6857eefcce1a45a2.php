<?php $__env->startSection('title', 'Create ' . ($partyLabel ?? 'Dealer')); ?>

<?php $__env->startSection('content'); ?>
  <div class="row">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

      <div class="card">
        <div class="card-header">
          <h4 class="mb-1">Create <?php echo e($partyLabel ?? 'Dealer'); ?></h4>
          <p class="text-muted mb-0"><?php echo e($partyLabel ?? 'Dealer'); ?> ID is auto-generated from company, location, and business name.</p>
        </div>
        <div class="card-body">
          <form method="POST" action="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.store', $routeParams)); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <?php echo $__env->make('admin.dealers._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/dealers/create.blade.php ENDPATH**/ ?>