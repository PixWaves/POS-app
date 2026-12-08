<?php
  $paymentMode = old('payment_mode', $payment->payment_mode ?? 'CASH');
  $selectedBranchId = (string) old('branch_id', $payment->branch_id ?? ($routeParams['branch'] ?? ''));
  $selectedDealerId = (string) old('dealer_id', $selectedDealerId ?? $payment->dealer_id ?? '');
  $selectedInvoiceId = (string) old('invoice_id', $selectedInvoiceId ?? $payment->invoice_id ?? '');
  $selectedInvoice = $outstandingInvoices->firstWhere('id', (int) $selectedInvoiceId);
  $selectedPartyName = $selectedInvoice?->dealer?->business_name ?: ($selectedInvoice?->customer_name ?? '');
  $selectedPartyType = $selectedInvoice?->dealer?->party_type ?: ($selectedInvoice ? 'customer' : '');
?>

<div class="row g-4">
  <div class="col-12">
    <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-md-5">
        <div class="row g-3">
          <?php if(!$isBranchRestricted): ?>
            <div class="col-md-6">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="">Select Branch</option>
                <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($branch->id); ?>" <?php if($selectedBranchId === (string) $branch->id): echo 'selected'; endif; ?>>
                    <?php echo e($branch->name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
          <?php else: ?>
            <input type="hidden" name="branch_id" value="<?php echo e($selectedBranchId); ?>">
          <?php endif; ?>

          <div class="col-md-6">
            <label class="form-label">Payment Date</label>
            <input type="date" name="payment_date" class="form-control"
              value="<?php echo e(old('payment_date', optional($payment->payment_date)->format('Y-m-d') ?: now()->format('Y-m-d'))); ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Customer / Dealer</label>
            <input type="text" id="payment_party_display" class="form-control"
              value="<?php echo e($selectedPartyName); ?><?php echo e($selectedPartyType ? ' (' . ucfirst($selectedPartyType) . ')' : ''); ?>" readonly>
            <input type="hidden" name="dealer_id" id="dealer_id" value="<?php echo e($selectedDealerId); ?>">
          </div>

          <div class="col-md-6">
            <label class="form-label">Pending Invoice</label>
            <select name="invoice_id" id="invoice_id" class="form-select" required>
              <option value="">Select Invoice</option>
              <?php $__currentLoopData = $outstandingInvoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($invoice->id); ?>"
                  data-pending="<?php echo e(round((float) ($invoice->pending_amount ?? 0), 2)); ?>"
                  data-customer="<?php echo e($invoice->dealer?->business_name ?: $invoice->customer_name); ?>"
                  data-party-type="<?php echo e($invoice->dealer?->party_type ?: 'customer'); ?>"
                  data-dealer-id="<?php echo e($invoice->dealer_id); ?>"
                  <?php if($selectedInvoiceId === (string) $invoice->id): echo 'selected'; endif; ?>>
                  <?php echo e($invoice->document_no); ?> | <?php echo e($invoice->dealer?->business_name ?: $invoice->customer_name); ?> | Pending: <?php echo e(number_format((float) ($invoice->pending_amount ?? 0), 2)); ?>

                </option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Pending Amount</label>
            <input type="text" id="pending_amount_display" class="form-control"
              value="<?php echo e(number_format((float) ($selectedInvoice->pending_amount ?? 0), 2, '.', '')); ?>" readonly>
          </div>

          <div class="col-md-6">
            <label class="form-label">Paid Amount</label>
            <input type="number" step="0.01" min="0.01" name="amount" id="amount"
              class="form-control" value="<?php echo e(old('amount', $payment->amount ?? '')); ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Collection Mode</label>
            <select name="payment_mode" class="form-select" required>
              <?php $__currentLoopData = ['CASH', 'UPI', 'BANK', 'ONLINE', 'CARD', 'CHEQUE']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mode): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($mode); ?>" <?php if($paymentMode === $mode): echo 'selected'; endif; ?>><?php echo e($mode); ?></option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Reference Number</label>
            <input type="text" name="reference_number" class="form-control"
              value="<?php echo e(old('reference_number', $payment->reference_number ?? '')); ?>"
              placeholder="UTR / Card / Cheque / Ref No">
          </div>

          <div class="col-12">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="4" class="form-control"
              placeholder="Optional notes"><?php echo e(old('notes', $payment->notes ?? '')); ?></textarea>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4">
        <h5 class="mb-3">What This Updates</h5>
        <div class="text-muted mb-2">1. Customer/dealer payment history</div>
        <div class="text-muted mb-2">2. Invoice paid amount</div>
        <div class="text-muted mb-2">3. Invoice pending balance</div>
        <div class="text-muted">4. Outstanding invoice summary</div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 d-grid gap-2">
        <button type="submit" class="btn btn-primary">
          <?php echo e($submitLabel); ?>

        </button>
        <a href="<?php echo e(route($rolePrefix . '.invoice-payments.index', $routeParams)); ?>" class="btn btn-label-secondary">
          Cancel
        </a>
      </div>
    </div>
  </div>
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/invoice-payments/_form.blade.php ENDPATH**/ ?>