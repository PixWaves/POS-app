<?php
  $paymentModeValue = $paymentModeValue ?? 'CASH';
  $paidAmountValue = $paidAmountValue ?? 0;
  $paymentTypeValue = $paymentTypeValue ?? 'advance';
  $leadTimeValue = $leadTimeValue ?? '';
  $paymentDetailsValue = $paymentDetailsValue ?? '';
  $showAdvanceApplied = (bool) ($showAdvanceApplied ?? false);
  $showLeadTimeField = (bool) ($showLeadTimeField ?? true);
  $showTdsFields = (bool) ($showTdsFields ?? false);
  $advanceAppliedValue = $advanceAppliedValue ?? 0;
  $tdsPercentValue = $tdsPercentValue ?? 0;
  $tdsAmountValue = $tdsAmountValue ?? 0;
  $creditPeriodValue = $creditPeriodValue ?? '';
  $attachWarrantyValue = (bool) ($attachWarrantyValue ?? false);
  $warrantyConfigured = filled(auth()->user()?->business?->warranty_letter_path);
?>

<div class="card mb-6 invoice-payment-section">
  <div class="card-header border-bottom">
    <h5 class="mb-1">Payment Details</h5>
    <small class="text-body-secondary">Record the payment method, amount received, and fulfilment terms.</small>
  </div>
  <div class="card-body">
    <div class="row g-4">
      <div class="col-md-6">
        <label class="form-label required-label">Payment Mode <span class="star">*</span></label>
        <select name="payment_mode" class="form-select" required>
          <?php $__currentLoopData = ['CASH' => 'Cash', 'UPI' => 'UPI', 'CARD' => 'Card', 'ONLINE' => 'Online', 'BANK_TRANSFER' => 'Bank Transfer', 'CHEQUE' => 'Cheque', 'OTHER' => 'Other', 'CREDIT' => 'Credit']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mode => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($mode); ?>" <?php if($paymentModeValue === $mode): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
      </div>

      <div class="col-md-6 credit-period-field <?php echo e($paymentModeValue === 'CREDIT' ? '' : 'd-none'); ?>">
        <label class="form-label required-label">Credit Period (Days) <span class="star">*</span></label>
        <input type="number" name="credit_period_days" min="1" max="3650" step="1" class="form-control"
          value="<?php echo e($paymentModeValue === 'CREDIT' ? $creditPeriodValue : ''); ?>"
          <?php echo e($paymentModeValue === 'CREDIT' ? 'required' : ''); ?>>
      </div>

      <div class="col-md-6">
        <label class="form-label">Received Amount</label>
        <input type="text" inputmode="decimal" autocomplete="off" name="paid_amount" id="received_amount"
          class="form-control js-money" placeholder="0.00" value="<?php echo e($paidAmountValue); ?>">
      </div>

      <div class="col-md-6">
        <label class="form-label required-label">Payment Type <span class="star">*</span></label>
        <select name="payment_type" class="form-select" required>
          <?php $__currentLoopData = ['full' => 'Full Payment', 'partial' => 'Partial Payment', 'advance' => 'Advance Payment', 'credit' => 'Credit']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($value); ?>" <?php if($paymentTypeValue === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
      </div>

      <?php if($showLeadTimeField): ?>
        <div class="col-md-6">
          <label class="form-label">Lead Time (Days)</label>
          <input type="text" name="lead_time" class="form-control" value="<?php echo e($leadTimeValue); ?>"
            maxlength="150" placeholder="e.g. 7 days / Ready stock">
        </div>
      <?php endif; ?>

      <?php if($showAdvanceApplied): ?>
        <div class="col-md-6">
          <label class="form-label">Advance Applied</label>
          <input type="text" inputmode="decimal" min="0" name="advance_applied_amount" id="advance_applied_amount"
            class="form-control js-money" value="<?php echo e($advanceAppliedValue); ?>">
          <small class="text-muted d-block mt-1">Available advance: Rs <span id="available_advance_amount">0.00</span></small>
          <small class="text-muted d-block">Uses the balance from the matching customer advance voucher.</small>
        </div>
      <?php endif; ?>

      <?php if($showTdsFields): ?>
        <div class="col-md-3 tds-invoice-box d-none">
          <label class="form-label">TDS %</label>
          <input type="text" inputmode="decimal" min="0" max="100" name="tds_percent" class="form-control js-money"
            value="<?php echo e($tdsPercentValue); ?>">
        </div>
        <div class="col-md-3 tds-invoice-box d-none">
          <label class="form-label">TDS Amount</label>
          <input type="text" inputmode="decimal" min="0" name="tds_amount" class="form-control js-money"
            value="<?php echo e($tdsAmountValue); ?>">
        </div>
      <?php endif; ?>

      <div class="col-12">
        <label class="form-label">Payment Details</label>
        <textarea name="payment_details" class="form-control" rows="3"><?php echo e($paymentDetailsValue); ?></textarea>
      </div>

      <div class="col-12">
        <div class="form-check">
          <input type="hidden" name="attach_warranty_letter" value="0">
          <input class="form-check-input" type="checkbox" name="attach_warranty_letter" value="1"
            id="attach_warranty_letter_<?php echo e($loopId ?? 'document'); ?>" <?php if($attachWarrantyValue): echo 'checked'; endif; ?> <?php if(! $warrantyConfigured): echo 'disabled'; endif; ?>>
          <label class="form-check-label" for="attach_warranty_letter_<?php echo e($loopId ?? 'document'); ?>">Attach Master Warranty Letter</label>
        </div>
        <small class="text-muted"><?php echo e($warrantyConfigured ? 'The master Warranty PDF will be appended to download, print, email, and sharing output.' : 'Upload the master Warranty PDF in Business Profile to enable this option.'); ?></small>
      </div>
    </div>
  </div>
</div>

<?php if (! $__env->hasRenderedOnce('839d9e9a-58ac-4d7d-ad7e-810caff6ed92')): $__env->markAsRenderedOnce('839d9e9a-58ac-4d7d-ad7e-810caff6ed92'); ?>
  <script>
    document.addEventListener('change', function (event) {
      if (event.target.name === 'payment_mode') {
        const section = event.target.closest('.invoice-payment-section');
        const wrapper = section?.querySelector('.credit-period-field');
        const input = wrapper?.querySelector('[name="credit_period_days"]');
        const isCredit = String(event.target.value || '').toUpperCase() === 'CREDIT';
        wrapper?.classList.toggle('d-none', !isCredit);
        if (input) {
          input.required = isCredit;
          if (!isCredit) input.value = '';
        }
      }

      if (event.target.name === 'dealer_id') syncCashDiscountAvailability(event.target.form);
    }, true);

    function syncCashDiscountAvailability(form) {
      if (!form) return;
      const dealer = form.querySelector('[name="dealer_id"]');
      const partyType = String(dealer?.selectedOptions?.[0]?.dataset?.partyType || '').toLowerCase();
      const allowed = partyType === 'dealer' || partyType === 'reseller';
      form.querySelectorAll('.cash-discount-field, .cash-discount-summary').forEach(field => field.classList.toggle('d-none', !allowed));
      const input = form.querySelector('[name="cash_discount"]');
      if (!allowed && input) input.value = '0';
    }

    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('.invoice-payment-section').forEach(section => syncCashDiscountAvailability(section.closest('form')));
    });
  </script>
<?php endif; ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/partials/invoice-payment-section.blade.php ENDPATH**/ ?>