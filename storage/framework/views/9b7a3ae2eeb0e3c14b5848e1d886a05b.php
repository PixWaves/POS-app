<?php $__env->startSection('title', 'Payment Entry'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <h4 class="mb-1"><?php echo e($payment->invoice?->document_no ?: 'Payment Entry'); ?></h4>
          <p class="text-muted mb-0">Collection entry details</p>
        </div>

        <div class="d-flex gap-2">
          <a href="<?php echo e(route($rolePrefix . '.invoice-payments.index', $routeParams)); ?>" class="btn btn-label-secondary">Back</a>
          <?php if($canManagePayments): ?>
            <a href="<?php echo e(route($rolePrefix . '.invoice-payments.edit', $routeParams + ['invoice_payment' => $payment->id])); ?>"
              class="btn btn-primary">Edit</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <div class="mb-2"><strong>Customer / Dealer:</strong> <?php echo e($payment->dealer?->business_name ?: ($payment->invoice?->customer_name ?: '-')); ?></div>
          <div class="mb-2"><strong>Invoice:</strong> <?php echo e($payment->invoice?->document_no ?: '-'); ?></div>
          <div class="mb-2"><strong>Payment Date:</strong> <?php echo e(optional($payment->payment_date)->format('d-m-Y')); ?></div>
          <div class="mb-2"><strong>Branch:</strong> <?php echo e($payment->branch?->name ?: '-'); ?></div>
          <div class="mb-2"><strong>Mode:</strong> <?php echo e(strtoupper($payment->payment_mode ?: '-')); ?></div>
          <div class="mb-2"><strong>Amount:</strong> <?php echo e(number_format((float) $payment->amount, 2)); ?></div>
          <div class="mb-2"><strong>Reference:</strong> <?php echo e($payment->reference_number ?: '-'); ?></div>
          <div><strong>Notes:</strong> <?php echo e($payment->notes ?: '-'); ?></div>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/invoice-payments/show.blade.php ENDPATH**/ ?>