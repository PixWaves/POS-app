@php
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
@endphp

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
          @foreach (['CASH' => 'Cash', 'UPI' => 'UPI', 'CARD' => 'Card', 'ONLINE' => 'Online', 'BANK_TRANSFER' => 'Bank Transfer', 'CHEQUE' => 'Cheque', 'OTHER' => 'Other', 'CREDIT' => 'Credit'] as $mode => $label)
            <option value="{{ $mode }}" @selected($paymentModeValue === $mode)>{{ $label }}</option>
          @endforeach
        </select>
      </div>

      <div class="col-md-6 credit-period-field {{ $paymentModeValue === 'CREDIT' ? '' : 'd-none' }}">
        <label class="form-label required-label">Credit Period (Days) <span class="star">*</span></label>
        <input type="number" name="credit_period_days" min="1" max="3650" step="1" class="form-control"
          value="{{ $paymentModeValue === 'CREDIT' ? $creditPeriodValue : '' }}"
          {{ $paymentModeValue === 'CREDIT' ? 'required' : '' }}>
      </div>

      <div class="col-md-6">
        <label class="form-label">Received Amount</label>
        <input type="text" inputmode="decimal" autocomplete="off" name="paid_amount" id="received_amount"
          class="form-control js-money" placeholder="0.00" value="{{ $paidAmountValue }}">
      </div>

      <div class="col-md-6">
        <label class="form-label required-label">Payment Type <span class="star">*</span></label>
        <select name="payment_type" class="form-select" required>
          @foreach (['full' => 'Full Payment', 'partial' => 'Partial Payment', 'advance' => 'Advance Payment', 'credit' => 'Credit'] as $value => $label)
            <option value="{{ $value }}" @selected($paymentTypeValue === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </div>

      @if ($showLeadTimeField)
        <div class="col-md-6">
          <label class="form-label">Lead Time (Days)</label>
          <input type="text" name="lead_time" class="form-control" value="{{ $leadTimeValue }}"
            maxlength="150" placeholder="e.g. 7 days / Ready stock">
        </div>
      @endif

      @if ($showAdvanceApplied)
        <div class="col-md-6">
          <label class="form-label">Advance Applied</label>
          <input type="text" inputmode="decimal" min="0" name="advance_applied_amount" id="advance_applied_amount"
            class="form-control js-money" value="{{ $advanceAppliedValue }}">
          <small class="text-muted d-block mt-1">Available advance: Rs <span id="available_advance_amount">0.00</span></small>
          <small class="text-muted d-block">Uses the balance from the matching customer advance voucher.</small>
        </div>
      @endif

      @if ($showTdsFields)
        <div class="col-md-3 tds-invoice-box d-none">
          <label class="form-label">TDS %</label>
          <input type="text" inputmode="decimal" min="0" max="100" name="tds_percent" class="form-control js-money"
            value="{{ $tdsPercentValue }}">
        </div>
        <div class="col-md-3 tds-invoice-box d-none">
          <label class="form-label">TDS Amount</label>
          <input type="text" inputmode="decimal" min="0" name="tds_amount" class="form-control js-money"
            value="{{ $tdsAmountValue }}">
        </div>
      @endif

      <div class="col-12">
        <label class="form-label">Payment Details</label>
        <textarea name="payment_details" class="form-control" rows="3">{{ $paymentDetailsValue }}</textarea>
      </div>

      <div class="col-12">
        <div class="form-check">
          <input type="hidden" name="attach_warranty_letter" value="0">
          <input class="form-check-input" type="checkbox" name="attach_warranty_letter" value="1"
            id="attach_warranty_letter_{{ $loopId ?? 'document' }}" @checked($attachWarrantyValue) @disabled(! $warrantyConfigured)>
          <label class="form-check-label" for="attach_warranty_letter_{{ $loopId ?? 'document' }}">Attach Master Warranty Letter</label>
        </div>
        <small class="text-muted">{{ $warrantyConfigured ? 'The master Warranty PDF will be appended to download, print, email, and sharing output.' : 'Upload the master Warranty PDF in Business Profile to enable this option.' }}</small>
      </div>
    </div>
  </div>
</div>

@once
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
@endonce
