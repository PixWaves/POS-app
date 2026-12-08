<?php
  $customizerHidden = 'customizer-hide';
  $configData = Helper::appClasses();

  $statusCode = $statusCode ?? 'Error';
  $title = $title ?? 'Something went wrong';
  $message = $message ?? 'The request could not be completed.';
  $image = $image ?? 'assets/img/illustrations/errors/generic.png';
?>



<?php $__env->startSection('title', $statusCode . ' - ' . $title); ?>

<?php $__env->startSection('page-style'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/scss/pages/page-misc.scss']); ?>
  <style>
    .app-error-page {
      min-height: calc(100vh - 8rem);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 3rem 1rem;
    }

    .app-error-panel {
      width: min(100%, 980px);
      text-align: center;
    }

    .app-error-code {
      color: var(--bs-primary);
      font-size: clamp(4rem, 12vw, 8rem);
      font-weight: 700;
      line-height: 1;
      margin-bottom: 1rem;
    }

    .app-error-title {
      font-size: clamp(1.5rem, 4vw, 2.25rem);
      font-weight: 600;
      margin-bottom: .75rem;
    }

    .app-error-message {
      color: var(--bs-secondary-color);
      font-size: 1rem;
      margin: 0 auto 1.75rem;
      max-width: 560px;
    }

    .app-error-image {
      display: block;
      width: min(100%, 560px);
      max-height: 360px;
      object-fit: contain;
      margin: 2rem auto 0;
    }
  </style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
  <div class="container-xxl app-error-page">
    <div class="app-error-panel">
      <div class="app-error-code"><?php echo e($statusCode); ?></div>
      <h1 class="app-error-title"><?php echo e($title); ?></h1>
      <p class="app-error-message"><?php echo e($message); ?></p>
      <a href="<?php echo e(url('/')); ?>" class="btn btn-primary">Back to home</a>
      <img src="<?php echo e(asset($image)); ?>" alt="<?php echo e($statusCode); ?> error illustration" class="app-error-image">
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/blanklayout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/errors/layout.blade.php ENDPATH**/ ?>