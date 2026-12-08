<?php $__env->startSection('title', 'Payment Entry'); ?>

<?php $__env->startSection('vendor-style'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
  <div class="row">
    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
          <h4 class="mb-1">Create Payment Entry</h4>
          <p class="text-muted mb-0">Record customer, dealer, or reseller collections against any pending invoice.</p>
        </div>
      </div>

      <form method="POST" action="<?php echo e(route($rolePrefix . '.invoice-payments.store', $routeParams)); ?>" id="payment-entry-form">
        <?php echo csrf_field(); ?>
        <?php ($submitLabel = 'Save Payment Entry'); ?>
        <?php echo $__env->make('admin.invoice-payments._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      </form>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <?php echo $__env->make('admin.invoice-payments.partials.form-script', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/invoice-payments/create.blade.php ENDPATH**/ ?>