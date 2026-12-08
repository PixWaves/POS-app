<div class="mb-3">
  <label class="form-label">Category Name</label>
  <input type="text" name="name" class="form-control <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
    value="<?php echo e(old('name', $category->name)); ?>" required>
  <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
    <div class="invalid-feedback"><?php echo e($message); ?></div>
  <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>

<div class="mb-4">
  <label class="form-label">Code</label>
  <input type="text" name="code" class="form-control <?php $__errorArgs = ['code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
    value="<?php echo e(old('code', $category->code)); ?>" required>
  <?php $__errorArgs = ['code'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
    <div class="invalid-feedback"><?php echo e($message); ?></div>
  <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
</div>

<div class="border rounded p-3 mb-4">
  <h6 class="mb-1">Product price fields</h6>
  <p class="text-muted small mb-3">Only enabled prices will appear when products in this category are created or edited.</p>

  <div class="row g-3">
    <?php $__currentLoopData = \App\Models\ProductCategory::PRICE_FIELDS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <div class="col-sm-6">
        <div class="form-check form-switch">
          <input type="hidden" name="enable_<?php echo e($field); ?>" value="0">
          <input class="form-check-input" type="checkbox" name="enable_<?php echo e($field); ?>" value="1"
            id="enable_<?php echo e($field); ?>"
            <?php if(old('enable_' . $field, $category->exists ? $category->{'enable_' . $field} : true)): echo 'checked'; endif; ?>>
          <label class="form-check-label" for="enable_<?php echo e($field); ?>"><?php echo e($label); ?></label>
        </div>
      </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </div>
</div>

<input type="hidden" name="status" value="0">
<div class="form-check form-switch mb-4">
  <input class="form-check-input" type="checkbox" name="status" value="1" id="category_status"
    <?php if(old('status', $category->status ?? true)): echo 'checked'; endif; ?>>
  <label class="form-check-label" for="category_status">Active Category</label>
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/categories/_form.blade.php ENDPATH**/ ?>