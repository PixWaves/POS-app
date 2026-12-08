<?php $__env->startSection('title', 'Edit Category'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row">
    <div class="col-lg-6">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <div class="card">
        <div class="card-header">
          <h4 class="mb-1">Edit Category</h4>
          <p class="text-muted mb-0">Update category details used in inventory and reports.</p>
        </div>
        <div class="card-body">
          <form method="POST"
            action="<?php echo e(route($rolePrefix . '.inventory.categories.update', $routeParams + ['category' => $category->id])); ?>">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <?php echo $__env->make('admin.inventory.categories._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <div class="d-flex justify-content-end gap-2">
              <a href="<?php echo e(route($rolePrefix . '.inventory.categories.index', $routeParams)); ?>"
                class="btn btn-label-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary">Update Category</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/categories/edit.blade.php ENDPATH**/ ?>