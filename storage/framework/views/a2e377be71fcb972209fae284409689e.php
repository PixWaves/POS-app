<?php
  $selectedBranchId = (string) old('branch_id', $dealer->branch_id ?? ($routeParams['branch'] ?? ''));
?>

<div class="row g-4">
  <?php if(($partyType ?? $dealer->party_type) === 'vendor'): ?>
    <div class="col-md-4">
      <label class="form-label">Branch</label>
      <select name="branch_id" class="form-select">
        <option value="">All / Shared</option>
        <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($branch->id); ?>" <?php if($selectedBranchId === (string) $branch->id): echo 'selected'; endif; ?>><?php echo e($branch->name); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      </select>
    </div>
  <?php else: ?>
    <input type="hidden" name="branch_id" value="">
    <div class="col-md-4">
      <label class="form-label">Availability</label>
      <input type="text" class="form-control" value="All Branches" readonly>
      <div class="form-text">This <?php echo e(strtolower($partyLabel ?? 'dealer')); ?> can be selected on invoices from every branch.</div>
    </div>
  <?php endif; ?>

  <div class="col-md-4">
    <label class="form-label">Type</label>
    <input type="hidden" name="party_type" value="<?php echo e($partyType ?? ($dealer->party_type ?? 'dealer')); ?>">
    <input type="text" class="form-control" value="<?php echo e($partyLabel ?? ucfirst($dealer->party_type ?? 'dealer')); ?>" readonly>
  </div>

  <div class="col-md-4">
    <label class="form-label"><?php echo e($partyLabel ?? 'Dealer'); ?> Business Name <span class="text-danger">*</span></label>
    <input type="text" name="business_name" class="form-control <?php $__errorArgs = ['business_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
      value="<?php echo e(old('business_name', $dealer->business_name)); ?>" required>
    <?php $__errorArgs = ['business_name'];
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

  <div class="col-md-4">
    <label class="form-label">Type of Business</label>
    <input type="text" name="type_of_business" class="form-control"
      value="<?php echo e(old('type_of_business', $dealer->type_of_business)); ?>" placeholder="Proprietorship / Partnership / Pvt Ltd / LLP">
  </div>

  <div class="col-md-4">
    <label class="form-label">Year Established</label>
    <input type="text" name="year_established" class="form-control"
      value="<?php echo e(old('year_established', $dealer->year_established)); ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Contact Person</label>
    <input type="text" name="contact_person" class="form-control"
      value="<?php echo e(old('contact_person', $dealer->contact_person)); ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Designation</label>
    <input type="text" name="designation" class="form-control"
      value="<?php echo e(old('designation', $dealer->designation)); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Phone</label>
    <input type="text" name="phone" class="form-control" value="<?php echo e(old('phone', $dealer->phone)); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Alternate Phone</label>
    <input type="text" name="alternate_phone" class="form-control"
      value="<?php echo e(old('alternate_phone', $dealer->alternate_phone)); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Email</label>
    <input type="email" name="email" class="form-control" value="<?php echo e(old('email', $dealer->email)); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">GSTIN</label>
    <input type="text" name="gstin" class="form-control text-uppercase" maxlength="15"
      value="<?php echo e(old('gstin', $dealer->gstin)); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">PAN No</label>
    <input type="text" name="pan_no" class="form-control text-uppercase"
      value="<?php echo e(old('pan_no', $dealer->pan_no)); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">City</label>
    <input type="text" name="city" class="form-control" value="<?php echo e(old('city', $dealer->city)); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">State</label>
    <input type="text" name="state" class="form-control" value="<?php echo e(old('state', $dealer->state)); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">PIN Code</label>
    <input type="text" name="pin_code" class="form-control" value="<?php echo e(old('pin_code', $dealer->pin_code)); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Country</label>
    <input type="text" name="country" class="form-control" value="<?php echo e(old('country', $dealer->country ?: 'India')); ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Opening Balance</label>
    <input type="number" step="0.01" min="0" name="opening_balance" class="form-control"
      value="<?php echo e(old('opening_balance', $dealer->opening_balance ?? 0)); ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Credit Limit</label>
    <input type="number" step="0.01" min="0" name="credit_limit" class="form-control"
      value="<?php echo e(old('credit_limit', $dealer->credit_limit ?? 0)); ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Payment Terms (Days)</label>
    <input type="number" min="0" name="payment_terms_days" class="form-control"
      value="<?php echo e(old('payment_terms_days', $dealer->payment_terms_days ?? 0)); ?>">
  </div>

  <div class="col-md-6">
    <label class="form-label">Billing Address</label>
    <textarea name="billing_address" class="form-control" rows="4"><?php echo e(old('billing_address', $dealer->billing_address)); ?></textarea>
  </div>

  <div class="col-md-6">
    <label class="form-label">Shipping Address</label>
    <textarea name="shipping_address" class="form-control" rows="4"><?php echo e(old('shipping_address', $dealer->shipping_address)); ?></textarea>
  </div>

  <div class="col-md-6">
    <label class="form-label">Current Business Activity</label>
    <textarea name="current_business_activity" class="form-control" rows="3"><?php echo e(old('current_business_activity', $dealer->current_business_activity)); ?></textarea>
  </div>

  <div class="col-md-6">
    <label class="form-label">Existing Brands / Companies</label>
    <textarea name="existing_brands" class="form-control" rows="3"><?php echo e(old('existing_brands', $dealer->existing_brands)); ?></textarea>
  </div>

  <div class="col-md-4">
    <label class="form-label">Monthly Turnover</label>
    <select name="monthly_turnover" class="form-select">
      <?php $__currentLoopData = ['' => 'Select', 'below_5l' => 'Below 5L', '5_20l' => '5-20L', '20_50l' => '20L-50L', '50l_plus' => '50L+']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($value); ?>" <?php if(old('monthly_turnover', $dealer->monthly_turnover) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
  </div>

  <div class="col-md-4">
    <label class="form-label">Experience Years</label>
    <input type="text" name="experience_years" class="form-control"
      value="<?php echo e(old('experience_years', $dealer->experience_years)); ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Credit Requirement</label>
    <input type="text" name="credit_requirement" class="form-control"
      value="<?php echo e(old('credit_requirement', $dealer->credit_requirement)); ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Bank Name</label>
    <input type="text" name="bank_name" class="form-control" value="<?php echo e(old('bank_name', $dealer->bank_name)); ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">Account Number</label>
    <input type="text" name="bank_account_number" class="form-control"
      value="<?php echo e(old('bank_account_number', $dealer->bank_account_number)); ?>">
  </div>

  <div class="col-md-4">
    <label class="form-label">IFSC Code</label>
    <input type="text" name="bank_ifsc" class="form-control text-uppercase"
      value="<?php echo e(old('bank_ifsc', $dealer->bank_ifsc)); ?>">
  </div>

  <div class="col-md-8">
    <label class="form-label d-block">Documents Received</label>
    <?php
      $checkedDocs = old('document_checklist', $dealer->document_checklist ?? []);
      $requiredDocs = [
          'gst_certificate' => 'GST Certificate',
          'pan_card' => 'PAN Card Copy',
          'business_registration' => 'Business Registration Certificate',
          'address_proof' => 'Address Proof',
          'bank_statement' => 'Bank Statement / Cancelled Cheque',
      ];
    ?>
    <div class="row g-2">
      <?php $__currentLoopData = $requiredDocs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-md-6">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="document_checklist[]" value="<?php echo e($value); ?>"
              id="doc_<?php echo e($value); ?>" <?php if(in_array($value, $checkedDocs, true)): echo 'checked'; endif; ?>>
            <label class="form-check-label" for="doc_<?php echo e($value); ?>"><?php echo e($label); ?></label>
          </div>
        </div>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
  </div>

  <div class="col-md-4">
    <label class="form-label d-block">TDS Default</label>
    <div class="form-check form-switch mb-2">
      <input class="form-check-input" type="checkbox" name="tds_enabled" value="1" id="tds_enabled"
        <?php if(old('tds_enabled', $dealer->tds_enabled ?? false)): echo 'checked'; endif; ?>>
      <label class="form-check-label" for="tds_enabled">Apply TDS on vouchers</label>
    </div>
    <input type="number" step="0.01" min="0" max="100" name="default_tds_percent" class="form-control"
      value="<?php echo e(old('default_tds_percent', $dealer->default_tds_percent ?? 0)); ?>" placeholder="TDS %">
  </div>

  <div class="col-md-8">
    <label class="form-label"><?php echo e($partyLabel ?? 'Dealer'); ?> Application Upload</label>
    <input type="file" name="application_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
    <?php if($dealer->application_path): ?>
      <div class="mt-2 d-flex gap-3 align-items-center flex-wrap">
        <a href="<?php echo e(asset('storage/' . $dealer->application_path)); ?>" target="_blank"
          class="btn btn-sm btn-label-primary">View Uploaded Application</a>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="remove_application" value="1" id="remove_application">
          <label class="form-check-label" for="remove_application">Remove current file</label>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <div class="col-md-4 d-flex align-items-end">
    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" name="status" value="1" id="dealer_status"
        <?php if(old('status', $dealer->status ?? true)): echo 'checked'; endif; ?>>
      <label class="form-check-label" for="dealer_status">Active <?php echo e($partyLabel ?? 'Dealer'); ?></label>
    </div>
  </div>

  <div class="col-12">
    <label class="form-label">Notes</label>
    <textarea name="notes" class="form-control" rows="4"><?php echo e(old('notes', $dealer->notes)); ?></textarea>
  </div>
</div>

<div class="mt-4 d-flex justify-content-end gap-2">
  <a href="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.index', $routeParams)); ?>" class="btn btn-label-secondary">Cancel</a>
  <button type="submit" class="btn btn-primary">Save <?php echo e($partyLabel ?? 'Dealer'); ?></button>
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/dealers/_form.blade.php ENDPATH**/ ?>