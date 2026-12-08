<?php $__env->startSection('title', 'Billing Dashboard'); ?>

<?php $__env->startSection('content'); ?>
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="mb-4">
      <h4 class="mb-1">Billing Dashboard</h4>
      <p class="text-muted mb-0">Quotation, proforma, invoice and payment summary.</p>
    </div>

    <?php echo $__env->make('components.dashboard.common', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/billing/dashboard.blade.php ENDPATH**/ ?>