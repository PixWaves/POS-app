<?php if(isset($pageConfigs)): ?>
  <?php echo Helper::updatePageConfig($pageConfigs); ?>

<?php endif; ?>
<?php
  $configData = Helper::appClasses();
?>

<?php if(isset($configData['layout'])): ?>
  <?php echo $__env->make(
      $configData['layout'] === 'horizontal'
          ? 'layouts.horizontalLayout'
          : ($configData['layout'] === 'blank'
              ? 'layouts.blankLayout'
              : ($configData['layout'] === 'front'
                  ? 'layouts.layoutFront'
                  : 'layouts.contentNavbarLayout')), array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/layouts/layoutmaster.blade.php ENDPATH**/ ?>