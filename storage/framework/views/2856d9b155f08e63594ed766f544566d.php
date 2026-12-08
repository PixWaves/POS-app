<?php $__env->startSection('title', 'Terms & Conditions Master'); ?>
<?php $__env->startSection('content'); ?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
  <div><h3 class="mb-1">Terms & Conditions Master</h3><p class="text-muted mb-0">Choose only the clauses required for each document.</p></div>
  <a href="<?php echo e(route('admin.term-conditions.create')); ?>" class="btn btn-primary"><i class="icon-base ti tabler-plus me-1"></i>Add Term</a>
</div>
<?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<div class="card border-0 shadow-sm">
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>Order</th><th>Group</th><th>Title / Clause</th><th>Status</th><th class="text-end">Action</th></tr></thead>
    <tbody><?php $__empty_1 = true; $__currentLoopData = $terms; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><tr>
      <td><?php echo e($term->sort_order); ?></td><td><span class="badge bg-label-primary"><?php echo e($term->group_name); ?></span></td>
      <td><strong><?php echo e($term->title); ?></strong><div class="text-muted small"><?php echo e($term->content); ?></div></td>
      <td><span class="badge bg-label-<?php echo e($term->status ? 'success' : 'secondary'); ?>"><?php echo e($term->status ? 'Active' : 'Hidden'); ?></span></td>
      <td class="text-end"><a href="<?php echo e(route('admin.term-conditions.edit', $term)); ?>" class="btn btn-sm btn-label-primary">Edit</a>
        <form class="d-inline" method="POST" action="<?php echo e(route('admin.term-conditions.destroy', $term)); ?>" onsubmit="return confirm('Remove this term?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-label-danger">Delete</button></form></td>
    </tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="5" class="text-center py-5 text-muted">No terms found.</td></tr><?php endif; ?></tbody>
  </table></div><div class="card-footer"><?php echo e($terms->links()); ?></div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/term-conditions/index.blade.php ENDPATH**/ ?>