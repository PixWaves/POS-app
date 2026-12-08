<div class="row g-3">
  <div class="col-md-6">
    <label class="form-label">Short Title</label>
    <input type="text" name="title" class="form-control" required
      value="<?php echo e(old('title', $termCondition->title ?? '')); ?>">
  </div>
  <div class="col-md-4">
    <label class="form-label">Group</label>
    <input type="text" name="group_name" class="form-control" required
      value="<?php echo e(old('group_name', $termCondition->group_name ?? 'General')); ?>">
  </div>
  <div class="col-md-2">
    <label class="form-label">Order</label>
    <input type="number" name="sort_order" min="0" class="form-control"
      value="<?php echo e(old('sort_order', $termCondition->sort_order ?? 0)); ?>">
  </div>
  <div class="col-12">
    <label class="form-label">Term Text</label>
    <textarea name="content" rows="5" class="form-control" required><?php echo e(old('content', $termCondition->content ?? '')); ?></textarea>
  </div>
  <div class="col-12">
    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" name="status" value="1" id="status"
        <?php if(old('status', $termCondition->status ?? true)): echo 'checked'; endif; ?>>
      <label class="form-check-label" for="status">Available for invoice selection</label>
    </div>
  </div>
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/term-conditions/_form.blade.php ENDPATH**/ ?>