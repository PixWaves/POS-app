<div class="col-12">
  <div class="d-flex align-items-center gap-2 mt-2">
    <i class="icon-base ti tabler-id-badge-2 text-primary"></i>
    <h5 class="mb-0">Employment Profile</h5>
  </div>
  <hr class="mt-2 mb-0">
</div>

<div class="col-md-4">
  <label class="form-label">Employee Code</label>
  <input type="text" name="employee_code" class="form-control text-uppercase"
    value="<?php echo e(old('employee_code', $user->employee_code ?? '')); ?>" placeholder="e.g. NGP-EMP-001">
</div>
<div class="col-md-4">
  <label class="form-label">Designation</label>
  <input type="text" name="designation" class="form-control"
    value="<?php echo e(old('designation', $user->designation ?? '')); ?>">
</div>
<div class="col-md-4">
  <label class="form-label">Department</label>
  <input type="text" name="department" class="form-control"
    value="<?php echo e(old('department', $user->department ?? '')); ?>">
</div>
<div class="col-md-4">
  <label class="form-label">Date of Joining</label>
  <input type="date" name="date_of_joining" class="form-control"
    value="<?php echo e(old('date_of_joining', optional($user->date_of_joining ?? null)->format('Y-m-d'))); ?>">
</div>
<div class="col-md-4">
  <label class="form-label">Date of Birth</label>
  <input type="date" name="date_of_birth" class="form-control"
    value="<?php echo e(old('date_of_birth', optional($user->date_of_birth ?? null)->format('Y-m-d'))); ?>">
</div>
<div class="col-md-4">
  <label class="form-label">Employment Status</label>
  <select name="employment_status" class="form-select">
    <?php $__currentLoopData = ['active' => 'Active', 'probation' => 'Probation', 'notice' => 'Notice Period', 'inactive' => 'Inactive']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <option value="<?php echo e($value); ?>" <?php if(old('employment_status', $user->employment_status ?? 'active') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </select>
</div>
<div class="col-md-8">
  <label class="form-label">Address</label>
  <input type="text" name="address" class="form-control" value="<?php echo e(old('address', $user->address ?? '')); ?>">
</div>
<div class="col-md-4">
  <label class="form-label">City</label>
  <input type="text" name="city" class="form-control" value="<?php echo e(old('city', $user->city ?? '')); ?>">
</div>
<div class="col-md-4">
  <label class="form-label">State</label>
  <input type="text" name="state" class="form-control" value="<?php echo e(old('state', $user->state ?? '')); ?>">
</div>
<div class="col-md-4">
  <label class="form-label">PIN Code</label>
  <input type="text" name="pincode" class="form-control" value="<?php echo e(old('pincode', $user->pincode ?? '')); ?>">
</div>
<div class="col-12">
  <h6 class="mb-0 mt-2">Emergency Contact</h6>
</div>
<div class="col-md-6">
  <label class="form-label">Contact Name</label>
  <input type="text" name="emergency_contact_name" class="form-control"
    value="<?php echo e(old('emergency_contact_name', $user->emergency_contact_name ?? '')); ?>">
</div>
<div class="col-md-6">
  <label class="form-label">Contact Phone</label>
  <input type="text" name="emergency_contact_phone" class="form-control"
    value="<?php echo e(old('emergency_contact_phone', $user->emergency_contact_phone ?? '')); ?>">
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/users/_staff_fields.blade.php ENDPATH**/ ?>