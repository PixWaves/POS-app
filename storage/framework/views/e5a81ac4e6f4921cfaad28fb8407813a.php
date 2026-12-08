<?php
  $selectedDealerId = old('dealer_id', $selectedDealerId ?? null);
  $dealers = $dealers ?? collect();
?>

<div data-dealer-selector>
  <label class="form-label">Dealer Code</label>
  <input type="text" class="form-control text-uppercase mb-3 dealer-code-lookup"
    list="dealer-code-list-<?php echo e($dealerSelectorId ?? 'default'); ?>" placeholder="Enter dealer code">
  <datalist id="dealer-code-list-<?php echo e($dealerSelectorId ?? 'default'); ?>">
    <?php $__currentLoopData = $dealers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dealer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <option value="<?php echo e($dealer->dealer_code); ?>"><?php echo e($dealer->business_name); ?></option>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </datalist>

  <label class="form-label">Dealer</label>
  <select name="dealer_id" id="dealer_id" class="form-select dealer-id">
    <option value="">Select Dealer</option>
    <?php $__currentLoopData = $dealers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dealer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <option value="<?php echo e($dealer->id); ?>"
        data-code="<?php echo e($dealer->dealer_code); ?>"
        data-party-type="<?php echo e($dealer->party_type); ?>"
        data-name="<?php echo e($dealer->business_name); ?>"
        data-email="<?php echo e($dealer->email); ?>"
        data-phone="<?php echo e($dealer->phone); ?>"
        data-gstin="<?php echo e($dealer->gstin); ?>"
        data-state="<?php echo e($dealer->state); ?>"
        data-billing="<?php echo e($dealer->billing_address); ?>"
        data-shipping="<?php echo e($dealer->shipping_address); ?>"
        <?php if((string) $selectedDealerId === (string) $dealer->id): echo 'selected'; endif; ?>>
        <?php echo e($dealer->dealer_code); ?> - <?php echo e($dealer->business_name); ?>

      </option>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </select>
</div>

<?php if (! $__env->hasRenderedOnce('6bab416e-a068-4193-a49a-b44497cd0915')): $__env->markAsRenderedOnce('6bab416e-a068-4193-a49a-b44497cd0915'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('[data-dealer-selector]').forEach(function (wrapper) {
        const codeInput = wrapper.querySelector('.dealer-code-lookup');
        const dealerSelect = wrapper.querySelector('.dealer-id');
        const form = wrapper.closest('form');

        if (!dealerSelect || !form) return;

        const fillInput = function (name, value) {
          const input = form.querySelector('[name="' + name + '"]');
          if (input && value !== undefined && value !== null && value !== '') {
            input.value = value;
          }
        };

        const applyDealer = function () {
          const option = dealerSelect.selectedOptions[0];
          if (!option || !option.value) return;

          if (codeInput) codeInput.value = option.dataset.code || '';
          fillInput('customer_name', option.dataset.name || '');
          fillInput('customer_email', option.dataset.email || '');
          fillInput('customer_phone', option.dataset.phone || '');
          fillInput('customer_gstin', option.dataset.gstin || '');
          fillInput('customer_state', option.dataset.state || '');
          fillInput('billing_address', option.dataset.billing || '');
          fillInput('shipping_address', option.dataset.shipping || '');

          const stateInput = form.querySelector('[name="customer_state"]');
          if (stateInput) stateInput.dispatchEvent(new Event('change', { bubbles: true }));
        };

        dealerSelect.addEventListener('change', applyDealer);

        if (codeInput) {
          codeInput.addEventListener('change', function () {
            const code = String(codeInput.value || '').trim().toUpperCase();
            const option = Array.from(dealerSelect.options).find(function (dealerOption) {
              return String(dealerOption.dataset.code || '').trim().toUpperCase() === code;
            });

            if (option) {
              dealerSelect.value = option.value;
              dealerSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
          });
        }

        const selectedOption = dealerSelect.selectedOptions[0];
        if (selectedOption && selectedOption.value) {
          if (codeInput) codeInput.value = selectedOption.dataset.code || '';
          applyDealer();
        }
      });
    });
  </script>
<?php endif; ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/partials/dealer-selector.blade.php ENDPATH**/ ?>