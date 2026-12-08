<?php if(session('success')): ?>
  <div class="alert alert-success alert-dismissible d-flex align-items-center mb-4" role="alert">
    <span class="alert-icon rounded">
      <i class="icon-base ti tabler-check icon-md"></i>
    </span>
    <div class="ms-2"><?php echo e(session('success')); ?></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if(session('error')): ?>
  <div class="alert alert-danger alert-dismissible d-flex align-items-center mb-4" role="alert">
    <span class="alert-icon rounded">
      <i class="icon-base ti tabler-alert-circle icon-md"></i>
    </span>
    <div class="ms-2"><?php echo e(session('error')); ?></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if(session('warning')): ?>
  <div class="alert alert-warning alert-dismissible d-flex align-items-center mb-4" role="alert">
    <span class="alert-icon rounded">
      <i class="icon-base ti tabler-alert-triangle icon-md"></i>
    </span>
    <div class="ms-2"><?php echo e(session('warning')); ?></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if($errors->any()): ?>
  <div class="alert alert-danger alert-dismissible mb-4" role="alert">
    <div class="fw-semibold mb-2">Please fix the following:</div>
    <ul class="mb-0 ps-3">
      <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <li><?php echo e($error); ?></li>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/components/app-alerts.blade.php ENDPATH**/ ?>