<?php $__env->startSection('title', 'Inventory Categories'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">Inventory Categories</h4>
          <p class="text-muted mb-0">Create and manage product categories like Commercial Items, Spare Parts, Domestic, and International.</p>
        </div>

        <?php if($canManageCategories): ?>
          <a href="<?php echo e(route($rolePrefix . '.inventory.categories.create', $routeParams)); ?>" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i> Add Category
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Name</th>
                <th>Code</th>
                <th>Products</th>
                <th>Enabled prices</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td class="fw-semibold"><?php echo e($category->name); ?></td>
                  <td><?php echo e($category->code); ?></td>
                  <td><?php echo e($category->products_count); ?></td>
                  <td>
                    <div class="d-flex flex-wrap gap-1">
                      <?php $__empty_2 = true; $__currentLoopData = $category->enabledPriceFields(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
                        <span class="badge bg-label-info"><?php echo e($label); ?></span>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
                        <span class="text-muted">None</span>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <span class="badge bg-label-<?php echo e($category->status ? 'success' : 'danger'); ?>">
                      <?php echo e($category->status ? 'Active' : 'Inactive'); ?>

                    </span>
                  </td>
                  <td class="text-end">
                    <?php if($canManageCategories): ?>
                      <div class="d-inline-flex gap-1">
                        <a href="<?php echo e(route($rolePrefix . '.inventory.categories.edit', $routeParams + ['category' => $category->id])); ?>"
                          class="btn btn-sm btn-primary">Edit</a>
                        <form method="POST"
                          action="<?php echo e(route($rolePrefix . '.inventory.categories.destroy', $routeParams + ['category' => $category->id])); ?>"
                          onsubmit="return confirm('Delete this category?')">
                          <?php echo csrf_field(); ?>
                          <?php echo method_field('DELETE'); ?>
                          <button type="submit" class="btn btn-sm btn-label-danger">Delete</button>
                        </form>
                      </div>
                    <?php else: ?>
                      <span class="text-muted">View only</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="6" class="text-center py-5 text-muted">No categories found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">
          <?php echo e($categories->links()); ?>

        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/categories/index.blade.php ENDPATH**/ ?>