<!doctype html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
  <title><?php echo $__env->yieldContent('title', 'Account'); ?> · <?php echo e(config('app.name')); ?></title>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/scss/core.scss', 'resources/assets/vendor/scss/theme-default.scss']); ?>
</head>
<body>
  <main class="container py-5" style="max-width: 560px;">
    <div class="card shadow-sm">
      <div class="card-body p-4 p-md-5">
        <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->yieldContent('content'); ?>
      </div>
    </div>
  </main>
</body>
</html>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/layouts/auth.blade.php ENDPATH**/ ?>