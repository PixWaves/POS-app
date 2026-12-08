<?php $__env->startSection('content'); ?>
  <h2>Forgot Password</h2>

  <form method="POST" action="<?php echo e(route('password.email')); ?>">
    <?php echo csrf_field(); ?>

    <div style="margin-bottom: 15px;">
      <label>Email</label>
      <input type="email" name="email" required style="width:100%; padding:10px;">
    </div>

    <button type="submit" style="padding:10px 20px;">Send Reset Link</button>
  </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/auth/forgot-password.blade.php ENDPATH**/ ?>