<?php
  $selectedBranchId = (string) old('branch_id', $voucher->branch_id ?? $activeBranchId ?? '');
  $selectedBranch = $branches->firstWhere('id', (int) $selectedBranchId);
  $selectedCategory = old('voucher_category', $voucher->voucher_category ?? ($category ?? (($type ?? 'expense') === 'income' ? 'income_voucher' : 'expense_voucher')));
  $selectedPaymentAccountId = (string) old(
      'payment_account_id',
      $voucher->payment_account_id ?? ($defaultPaymentAccountId ?? ''),
  );
  $selectedCounterpartyLedgerId = (string) old('counterparty_ledger_id', $voucher->counterparty_ledger_id ?? '');
  $selectedSecondaryLedgerId = (string) old('secondary_ledger_id', $voucher->secondary_ledger_id ?? '');
  $rawPaymentMode = old('payment_mode', $voucher->payment_mode ?? 'cash');
  $selectedPaymentMode = in_array($rawPaymentMode, ['bank', 'upi', 'card', 'online'], true) ? 'online' : $rawPaymentMode;
  $selectedOnlineMethod = old('online_method', in_array($rawPaymentMode, ['bank', 'upi', 'card'], true) ? $rawPaymentMode : 'bank');
  $selectedType = old('type', $voucher->type ?? ($type ?? 'expense'));
  $currentTaxableAmount = old('taxable_amount', isset($voucher) ? $voucher->effective_taxable_amount : '');
  $currentGstPercent = old('gst_percent', isset($voucher) ? $voucher->effective_gst_percent : 0);
  $currentGstAmount = old('gst_amount', isset($voucher) ? $voucher->effective_gst_amount : 0);
  $currentTdsPercent = old('tds_percent', isset($voucher) ? $voucher->effective_tds_percent : 0);
  $currentTdsAmount = old('tds_amount', isset($voucher) ? $voucher->effective_tds_amount : 0);
  $currentTotalAmount = old('amount', isset($voucher) ? $voucher->amount : '');
  $currentGstMode = old('gst_calculation_mode', 'inclusive');
  $currentPrincipalAmount = old('principal_amount', isset($voucher) ? $voucher->principal_amount : 0);
  $currentInterestAmount = old('interest_amount', isset($voucher) ? $voucher->interest_amount : 0);
  $paymentModeAccounts = $paymentAccounts->mapWithKeys(fn ($account) => [$account->ledger_type => $account->id]);
  $ledgerLookupByName = $counterpartyLedgers->mapWithKeys(fn ($ledger) => [$ledger->name => $ledger->id]);
  $tdsPartyPayload = $tdsParties
      ->map(function ($party) {
          return [
              'name' => $party->business_name,
              'tds_enabled' => (bool) $party->tds_enabled,
              'default_tds_percent' => (float) $party->default_tds_percent,
          ];
      })
      ->values();
?>

<div class="row g-3">
  <div class="col-md-3">
    <label class="form-label">Date <span class="text-danger">*</span></label>
    <input type="date" name="voucher_date" class="form-control"
      value="<?php echo e(old('voucher_date', isset($voucher) ? optional($voucher->voucher_date)->format('Y-m-d') : ($date ?? now()->toDateString()))); ?>"
      required>
  </div>

  <div class="col-md-3">
    <label class="form-label">Voucher Number</label>
    <input type="text" id="voucher_no_preview" class="form-control" value="<?php echo e($nextVoucherNo ?? ($voucher->voucher_no ?? 'Auto Generated')); ?>"
      readonly>
  </div>

  <div class="col-md-3">
    <label class="form-label">Voucher Category <span class="text-danger">*</span></label>
    <select name="voucher_category" id="voucher_category" class="form-select" required>
      <?php $__currentLoopData = $voucherCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $definition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($key); ?>" <?php if($selectedCategory === $key): echo 'selected'; endif; ?>><?php echo e($definition['label']); ?></option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
  </div>

  <div class="col-md-3">
    <label class="form-label">Branch <span class="text-danger">*</span></label>
    <?php if($isBranchRestricted): ?>
      <input type="hidden" name="branch_id" value="<?php echo e($selectedBranchId); ?>">
      <input type="text" class="form-control" value="<?php echo e($selectedBranch?->name ?: 'Current Branch'); ?>" readonly>
    <?php else: ?>
      <select name="branch_id" class="form-select" required>
        <option value="">Select Branch</option>
        <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($branch->id); ?>" <?php if($selectedBranchId === (string) $branch->id): echo 'selected'; endif; ?>><?php echo e($branch->name); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      </select>
    <?php endif; ?>
  </div>

  <div class="col-md-3">
    <label class="form-label">Account Type <span class="text-danger">*</span></label>
    <select name="type" id="type" class="form-select" required>
      <option value="asset" <?php if($selectedType === 'asset'): echo 'selected'; endif; ?>>Asset</option>
      <option value="liability" <?php if($selectedType === 'liability'): echo 'selected'; endif; ?>>Liability</option>
      <option value="income" <?php if($selectedType === 'income'): echo 'selected'; endif; ?>>Income</option>
      <option value="expense" <?php if($selectedType === 'expense'): echo 'selected'; endif; ?>>Expense</option>
      <option value="equity" <?php if($selectedType === 'equity'): echo 'selected'; endif; ?>>Equity</option>
    </select>
  </div>

  <div class="col-md-4">
    <label class="form-label">Primary Ledger / Account Head <span class="text-danger">*</span></label>
    <select name="ledger_id" id="ledger_id" class="form-select" required>
      <option value="">Select Ledger</option>
      <?php $__currentLoopData = $ledgers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ledger): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($ledger->id); ?>" data-account-type="<?php echo e($ledger->account_type); ?>"
          <?php if((string) old('ledger_id', $voucher->ledger_id ?? '') === (string) $ledger->id): echo 'selected'; endif; ?>>
          <?php echo e($ledger->name); ?><?php echo e($ledger->account_type ? ' (' . strtoupper($ledger->account_type) . ')' : ''); ?>

        </option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
  </div>

  <div class="col-md-4" id="counterparty_ledger_wrap">
    <label class="form-label">Counterparty Ledger</label>
    <select name="counterparty_ledger_id" id="counterparty_ledger_id" class="form-select">
      <option value="">Select Counterparty Ledger</option>
      <?php $__currentLoopData = $counterpartyLedgers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ledger): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($ledger->id); ?>" data-account-type="<?php echo e($ledger->account_type); ?>"
          <?php if($selectedCounterpartyLedgerId === (string) $ledger->id): echo 'selected'; endif; ?>>
          <?php echo e($ledger->name); ?><?php echo e($ledger->account_type ? ' (' . strtoupper($ledger->account_type) . ')' : ''); ?>

        </option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <div class="form-text">Use for receivable, payable, deposit, advance, or non-cash settlement entries.</div>
  </div>

  <div class="col-md-4" id="payment_mode_wrap">
    <label class="form-label">Payment Mode <span class="text-danger">*</span></label>
    <select name="payment_mode" id="payment_mode" class="form-select" required>
      <option value="cash" <?php if($selectedPaymentMode === 'cash'): echo 'selected'; endif; ?>>Cash</option>
      <option value="online" <?php if($selectedPaymentMode === 'online'): echo 'selected'; endif; ?>>Online</option>
      <option value="credit" <?php if($selectedPaymentMode === 'credit'): echo 'selected'; endif; ?> hidden>Credit / Adjustment</option>
    </select>
  </div>

  <div class="col-md-4" id="online_method_wrap">
    <label class="form-label">Online Method</label>
    <select name="online_method" id="online_method" class="form-select">
      <option value="bank" <?php if($selectedOnlineMethod === 'bank'): echo 'selected'; endif; ?>>Bank</option>
      <option value="upi" <?php if($selectedOnlineMethod === 'upi'): echo 'selected'; endif; ?>>UPI</option>
      <option value="card" <?php if($selectedOnlineMethod === 'card'): echo 'selected'; endif; ?>>Card</option>
    </select>
    <div class="form-text">Bank, UPI, and Card use the same online/bank account.</div>
  </div>

  <div class="col-md-4" id="payment_account_wrap">
    <label class="form-label">Cash / Online Account</label>
    <select name="payment_account_id" id="payment_account_id" class="form-select">
      <option value="">Select Payment Account</option>
      <?php $__currentLoopData = $paymentAccounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($account->id); ?>" data-ledger-type="<?php echo e($account->ledger_type); ?>"
          data-opening-balance="<?php echo e(number_format((float) $account->opening_balance, 2, '.', '')); ?>"
          <?php if($selectedPaymentAccountId === (string) $account->id): echo 'selected'; endif; ?>>
          <?php echo e($account->name); ?> (<?php echo e(strtoupper($account->ledger_type)); ?>) | Opening:
          <?php echo e(number_format((float) $account->opening_balance, 2)); ?>

        </option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <div id="payment_account_balance_note" class="form-text text-muted"></div>
  </div>

  <div class="col-md-4 d-none" id="secondary_ledger_wrap">
    <label class="form-label">Secondary Ledger</label>
    <select name="secondary_ledger_id" id="secondary_ledger_id" class="form-select">
      <option value="">Select Secondary Ledger</option>
      <?php $__currentLoopData = $counterpartyLedgers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ledger): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($ledger->id); ?>" data-account-type="<?php echo e($ledger->account_type); ?>"
          <?php if($selectedSecondaryLedgerId === (string) $ledger->id): echo 'selected'; endif; ?>>
          <?php echo e($ledger->name); ?><?php echo e($ledger->account_type ? ' (' . strtoupper($ledger->account_type) . ')' : ''); ?>

        </option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <div class="form-text">Use this for split postings such as loan interest.</div>
  </div>

  <div class="col-md-3 d-none" id="principal_amount_wrap">
    <label class="form-label">Principal Amount</label>
    <input type="number" step="0.01" min="0" name="principal_amount" id="principal_amount" class="form-control"
      value="<?php echo e($currentPrincipalAmount); ?>">
  </div>

  <div class="col-md-3 d-none" id="interest_amount_wrap">
    <label class="form-label">Interest Amount</label>
    <input type="number" step="0.01" min="0" name="interest_amount" id="interest_amount" class="form-control"
      value="<?php echo e($currentInterestAmount); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Amount <span class="text-danger">*</span></label>
    <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control"
      value="<?php echo e($currentTotalAmount); ?>" required>
    <div class="form-text" id="amount_mode_note">Inclusive: amount includes GST.</div>
  </div>

  <div class="col-md-3">
    <label class="form-label">GST Calculation</label>
    <select name="gst_calculation_mode" id="gst_calculation_mode" class="form-select">
      <option value="inclusive" <?php if($currentGstMode === 'inclusive'): echo 'selected'; endif; ?>>Inclusive</option>
      <option value="exclusive" <?php if($currentGstMode === 'exclusive'): echo 'selected'; endif; ?>>Exclusive</option>
    </select>
  </div>

  <div class="col-md-3">
    <label class="form-label">GST %</label>
    <input type="number" step="0.01" min="0" max="100" name="gst_percent" id="gst_percent" class="form-control"
      value="<?php echo e($currentGstPercent); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">GST Amount</label>
    <input type="number" step="0.01" min="0" name="gst_amount" id="gst_amount" class="form-control"
      value="<?php echo e($currentGstAmount); ?>">
  </div>

  <div class="col-md-3">
    <label class="form-label">Taxable Amount</label>
    <input type="number" step="0.01" min="0" name="taxable_amount" id="taxable_amount" class="form-control"
      value="<?php echo e($currentTaxableAmount); ?>" readonly>
    <div class="form-text">TDS is calculated on this amount only.</div>
  </div>

  <div class="col-md-3">
    <label class="form-label">Total After GST</label>
    <input type="text" id="total_after_gst" class="form-control" value="<?php echo e($currentTotalAmount); ?>" readonly>
  </div>

  <div class="col-md-6">
    <label class="form-label">Amount in Words</label>
    <input type="text" id="amount_in_words" class="form-control"
      value="<?php echo e(old('amount') ? '' : ($voucher->amount_in_words ?? '')); ?>" readonly>
  </div>

  <div class="col-md-6" id="tds_prompt_wrap">
    <label class="form-label d-block">TDS Hold</label>
    <button type="button" class="btn btn-label-warning" id="tds_toggle_btn">Apply TDS</button>
    <div class="form-text">Shown automatically when total amount is 50,000 or above.</div>
  </div>

  <div class="col-md-3 tds-field">
    <label class="form-label">TDS %</label>
    <input type="number" step="0.01" min="0" max="100" name="tds_percent" id="tds_percent" class="form-control"
      value="<?php echo e($currentTdsPercent); ?>">
  </div>

  <div class="col-md-3 tds-field">
    <label class="form-label">TDS Amount</label>
    <input type="number" step="0.01" min="0" name="tds_amount" id="tds_amount" class="form-control"
      value="<?php echo e($currentTdsAmount); ?>">
    <div class="form-text">Net after TDS: <span id="net_after_tds">0.00</span></div>
  </div>

  <div class="col-md-6">
    <label class="form-label">Party / Vendor Name</label>
    <input type="text" name="party_name" id="party_name" class="form-control" placeholder="Customer, vendor, or paid to"
      list="tds_party_list"
      value="<?php echo e(old('party_name', $voucher->party_name ?? '')); ?>">
    <datalist id="tds_party_list">
      <?php $__currentLoopData = $tdsParties; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $party): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($party->business_name); ?>"><?php echo e($party->dealer_code); ?> - <?php echo e(ucfirst($party->party_type ?? 'vendor')); ?></option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </datalist>
    <div class="form-text">Use the exact vendor or party name for vendor-wise reports.</div>
  </div>

  <div class="col-md-6">
    <label class="form-label">Receiver GSTIN</label>
    <input type="text" name="receiver_gstin" maxlength="15" class="form-control text-uppercase"
      placeholder="Required for GST expense bills"
      value="<?php echo e(old('receiver_gstin', $voucher->receiver_gstin ?? '')); ?>">
    <div class="form-text">For expense entries with GST, enter the bill receiver GSTIN before saving.</div>
  </div>

  <div class="col-md-4">
    <label class="form-label">Reference Number</label>
    <input type="text" name="reference_number" id="reference_number" class="form-control"
      value="<?php echo e(old('reference_number', $voucher->reference_number ?? '')); ?>">
  </div>

  <div class="col-md-8">
    <label class="form-label">Narration</label>
    <textarea name="narration" class="form-control" rows="4"><?php echo e(old('narration', $voucher->narration ?? '')); ?></textarea>
  </div>

  <div class="col-12">
    <label class="form-label">Attachment (Image / PDF)</label>
    <input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf">

    <?php if(!empty($voucher?->attachment_path)): ?>
      <div class="mt-2 d-flex gap-3 align-items-center flex-wrap">
        <a href="<?php echo e(asset('storage/' . $voucher->attachment_path)); ?>" target="_blank"
          class="btn btn-sm btn-outline-primary">View Attachment</a>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="remove_attachment" value="1" id="remove_attachment">
          <label class="form-check-label" for="remove_attachment">Remove current attachment</label>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="mt-4 text-end">
  <a href="<?php echo e(route($rolePrefix . '.vouchers.index', $routeParams)); ?>" class="btn btn-light">Cancel</a>
  <button type="submit" class="btn btn-primary">Save Voucher</button>
</div>

<script>
  (function() {
    const taxableInput = document.getElementById('taxable_amount');
    const gstPercentInput = document.getElementById('gst_percent');
    const gstAmountInput = document.getElementById('gst_amount');
    const gstModeInput = document.getElementById('gst_calculation_mode');
    const tdsPercentInput = document.getElementById('tds_percent');
    const tdsAmountInput = document.getElementById('tds_amount');
    const tdsPromptWrap = document.getElementById('tds_prompt_wrap');
    const tdsToggleBtn = document.getElementById('tds_toggle_btn');
    const netAfterTds = document.getElementById('net_after_tds');
    const amountInput = document.getElementById('amount');
    const amountModeNote = document.getElementById('amount_mode_note');
    const totalAfterGstInput = document.getElementById('total_after_gst');
    const amountWordsInput = document.getElementById('amount_in_words');
    const categoryInput = document.getElementById('voucher_category');
    const typeInput = document.getElementById('type');
    const ledgerInput = document.getElementById('ledger_id');
    const counterpartyLedgerInput = document.getElementById('counterparty_ledger_id');
    const secondaryLedgerInput = document.getElementById('secondary_ledger_id');
    const principalAmountInput = document.getElementById('principal_amount');
    const interestAmountInput = document.getElementById('interest_amount');
    const paymentModeInput = document.getElementById('payment_mode');
    const onlineMethodInput = document.getElementById('online_method');
    const paymentAccountInput = document.getElementById('payment_account_id');
    const paymentAccountNote = document.getElementById('payment_account_balance_note');
    const counterpartyWrap = document.getElementById('counterparty_ledger_wrap');
    const paymentModeWrap = document.getElementById('payment_mode_wrap');
    const onlineMethodWrap = document.getElementById('online_method_wrap');
    const paymentAccountWrap = document.getElementById('payment_account_wrap');
    const secondaryLedgerWrap = document.getElementById('secondary_ledger_wrap');
    const principalAmountWrap = document.getElementById('principal_amount_wrap');
    const interestAmountWrap = document.getElementById('interest_amount_wrap');
    const referenceNumberInput = document.getElementById('reference_number');
    const voucherNoPreview = document.getElementById('voucher_no_preview');
    const voucherDateInput = document.querySelector('[name="voucher_date"]');
    const partyNameInput = document.getElementById('party_name');
    const paymentModeAccounts = <?php echo json_encode($paymentModeAccounts, 15, 512) ?>;
    const ledgerLookupByName = <?php echo json_encode($ledgerLookupByName, 15, 512) ?>;
    const voucherCategories = <?php echo json_encode($voucherCategories, 15, 512) ?>;
    const tdsParties = <?php echo json_encode($tdsPartyPayload, 15, 512) ?>;
    const nextNumberUrl = <?php echo json_encode(route($rolePrefix . '.vouchers.next-number', $routeParams), 512) ?>;

    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven',
      'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'
    ];
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    function belowHundred(number) {
      if (number < 20) return ones[number];
      return `${tens[Math.floor(number / 10)]} ${ones[number % 10]}`.trim();
    }

    function convertIndian(number) {
      if (!number) return 'Zero';

      let remaining = number;
      let output = '';

      const crore = Math.floor(remaining / 10000000);
      remaining %= 10000000;
      const lakh = Math.floor(remaining / 100000);
      remaining %= 100000;
      const thousand = Math.floor(remaining / 1000);
      remaining %= 1000;
      const hundred = Math.floor(remaining / 100);
      remaining %= 100;

      if (crore) output += `${belowHundred(crore)} Crore `;
      if (lakh) output += `${belowHundred(lakh)} Lakh `;
      if (thousand) output += `${belowHundred(thousand)} Thousand `;
      if (hundred) output += `${ones[hundred]} Hundred `;
      if (remaining) output += belowHundred(remaining);

      return output.trim();
    }

    function formatNumber(value) {
      return (Math.round((Number(value) || 0) * 100) / 100).toFixed(2);
    }

    function numberToWords(value) {
      const amount = Number.parseFloat(value || '0');
      if (!Number.isFinite(amount) || amount <= 0) {
        return 'Zero Rupees Only';
      }

      const rounded = Math.round(amount * 100) / 100;
      const integerPart = Math.floor(rounded);
      const paisePart = Math.round((rounded - integerPart) * 100);

      let words = `${convertIndian(integerPart)} Rupees`;
      if (paisePart > 0) {
        words += ` and ${convertIndian(paisePart)} Paise`;
      }

      return `${words} Only`;
    }

    function syncAmountWords() {
      if (amountInput && amountWordsInput) {
        amountWordsInput.value = numberToWords(totalAfterGstInput?.value || amountInput.value);
      }
    }

    function syncReferenceRequired() {
      if (paymentModeInput && referenceNumberInput) {
      referenceNumberInput.required = paymentModeInput.value === 'online';
      }
    }

    function syncPaymentAccountFromMode(force = false) {
      if (!paymentModeInput || !paymentAccountInput) {
        return;
      }

      if (paymentModeInput.value === 'credit') {
        if (force) {
          paymentAccountInput.value = '';
        }
        return;
      }

      const targetLedgerType = paymentModeInput.value === 'online' ? 'bank' : paymentModeInput.value;
      const targetAccountId = String(paymentModeAccounts[targetLedgerType] || '');
      const selectedOption = paymentAccountInput.options[paymentAccountInput.selectedIndex];
      const selectedType = selectedOption ? selectedOption.getAttribute('data-ledger-type') : '';

      if ((force || !paymentAccountInput.value || selectedType !== targetLedgerType) && targetAccountId) {
        paymentAccountInput.value = targetAccountId;
      }
    }

    function syncPaymentAccountNote() {
      if (!paymentAccountInput || !paymentAccountNote) {
        return;
      }

      const selectedOption = paymentAccountInput.options[paymentAccountInput.selectedIndex];
      if (!selectedOption || !selectedOption.value) {
        paymentAccountNote.textContent = '';
        return;
      }

      const ledgerType = (selectedOption.getAttribute('data-ledger-type') || '').toUpperCase();
      const openingBalance = formatNumber(selectedOption.getAttribute('data-opening-balance') || 0);
      paymentAccountNote.textContent = `${ledgerType} opening balance: ${openingBalance}`;
    }

    function setSelectToLedgerName(input, name) {
      if (!input || !name) {
        return;
      }

      const targetId = String(ledgerLookupByName[name] || '');
      if (targetId && (!input.value || input.value === '')) {
        input.value = targetId;
      }
    }

    function toggleElement(element, visible) {
      if (!element) {
        return;
      }

      element.classList.toggle('d-none', !visible);
    }

    function syncCategoryDefaults(force = false) {
      if (!categoryInput) {
        return;
      }

      const selectedCategory = voucherCategories[categoryInput.value] || {};

      if (typeInput && selectedCategory.type && (force || !typeInput.value)) {
        typeInput.value = selectedCategory.type;
        syncVoucherNumberPreview();
      }

      if (force && ledgerInput && selectedCategory.default_ledger) {
        ledgerInput.value = '';
      }

      if (force && counterpartyLedgerInput && selectedCategory.default_counterparty) {
        counterpartyLedgerInput.value = '';
      }

      if (force && secondaryLedgerInput && selectedCategory.default_secondary) {
        secondaryLedgerInput.value = '';
      }

      setSelectToLedgerName(ledgerInput, selectedCategory.default_ledger);
      setSelectToLedgerName(counterpartyLedgerInput, selectedCategory.default_counterparty);
      setSelectToLedgerName(secondaryLedgerInput, selectedCategory.default_secondary);

      const requiresPayment = !!selectedCategory.requires_payment;
      const requiresCounterparty = !!selectedCategory.requires_counterparty;
      const paymentOrCounterparty = !!selectedCategory.payment_or_counterparty;
      const supportsInterestSplit = !!selectedCategory.supports_interest_split;

      toggleElement(counterpartyWrap, requiresCounterparty || paymentOrCounterparty);
      toggleElement(paymentModeWrap, requiresPayment || paymentOrCounterparty);
      toggleElement(paymentAccountWrap, requiresPayment || paymentOrCounterparty);
      toggleElement(onlineMethodWrap, (requiresPayment || paymentOrCounterparty) && paymentModeInput?.value === 'online');
      toggleElement(secondaryLedgerWrap, supportsInterestSplit);
      toggleElement(principalAmountWrap, supportsInterestSplit);
      toggleElement(interestAmountWrap, supportsInterestSplit);

      if (!requiresPayment && !paymentOrCounterparty && paymentModeInput) {
        paymentModeInput.value = 'credit';
        if (paymentAccountInput) {
          paymentAccountInput.value = '';
        }
      } else if (paymentModeInput && paymentModeInput.value === 'credit') {
        paymentModeInput.value = 'cash';
        syncPaymentAccountFromMode(true);
      }

      syncReferenceRequired();
      syncPaymentAccountNote();
    }

    let lastGstSource = Number.parseFloat(gstAmountInput?.value || '0') > 0 ? 'amount' : (
      Number.parseFloat(gstPercentInput?.value || '0') > 0 ? 'percent' : 'none'
    );
    let lastTdsSource = Number.parseFloat(tdsAmountInput?.value || '0') > 0 ? 'amount' : (
      Number.parseFloat(tdsPercentInput?.value || '0') > 0 ? 'percent' : 'none'
    );
    let tdsEnabled = lastTdsSource !== 'none';

    function setFieldIfNotActive(input, value) {
      if (!input || document.activeElement === input) {
        return;
      }

      input.value = formatNumber(Math.max(0, value));
    }

    function currentGstMode() {
      return gstModeInput?.value === 'exclusive' ? 'exclusive' : 'inclusive';
    }

    function syncAmountModeNote() {
      if (!amountModeNote) {
        return;
      }

      amountModeNote.textContent = currentGstMode() === 'exclusive'
        ? 'Exclusive: entered amount is taxable before GST.'
        : 'Inclusive: entered amount includes GST.';
    }

    function setTaxableAndWords(taxable, gstAmount, gstPercent, total) {
      setFieldIfNotActive(taxableInput, taxable);
      setFieldIfNotActive(gstAmountInput, gstAmount);
      setFieldIfNotActive(gstPercentInput, gstPercent);
      if (totalAfterGstInput) {
        totalAfterGstInput.value = formatNumber(total);
      }
      syncAmountWords();
      syncTdsVisibility();
      recalculateTds();
    }

    function setTdsFieldsVisible(visible) {
      document.querySelectorAll('.tds-field').forEach(field => {
        field.classList.toggle('d-none', !visible);
      });
    }

    function syncTdsVisibility() {
      const taxable = Number.parseFloat(taxableInput?.value || amountInput?.value || '0');
      const shouldPrompt = taxable >= 50000;
      if (tdsPromptWrap) tdsPromptWrap.classList.toggle('d-none', !shouldPrompt && !tdsEnabled);
      setTdsFieldsVisible(tdsEnabled || shouldPrompt);
    }

    function recalculateTds(preferredSource = lastTdsSource) {
      if (!tdsPercentInput || !tdsAmountInput || !amountInput) return;

      const total = Math.max(0, Number.parseFloat(amountInput.value || '0'));
      const taxable = Math.max(0, Number.parseFloat(taxableInput?.value || `${total}`));
      let tdsPercent = Math.max(0, Number.parseFloat(tdsPercentInput.value || '0'));
      let tdsAmount = Math.max(0, Number.parseFloat(tdsAmountInput.value || '0'));

      if (!tdsEnabled && taxable < 50000) {
        tdsPercent = 0;
        tdsAmount = 0;
      } else if (preferredSource === 'amount' && tdsAmount > 0) {
        tdsAmount = Math.min(tdsAmount, taxable);
        tdsPercent = taxable > 0 ? (tdsAmount / taxable) * 100 : 0;
      } else if (preferredSource === 'percent' && tdsPercent > 0) {
        tdsAmount = Math.min(taxable, (taxable * tdsPercent) / 100);
      } else {
        tdsAmount = 0;
        tdsPercent = 0;
      }

      setFieldIfNotActive(tdsPercentInput, tdsPercent);
      setFieldIfNotActive(tdsAmountInput, tdsAmount);
      if (netAfterTds) netAfterTds.textContent = formatNumber(Math.max(0, total - tdsAmount));
    }

    function recalculateUsingPercent() {
      const enteredAmount = Number.parseFloat(amountInput.value || '0');
      const gstPercent = Math.max(0, Number.parseFloat(gstPercentInput.value || '0'));

      if (enteredAmount <= 0 || gstPercent <= 0) {
        setTaxableAndWords(enteredAmount, 0, 0, enteredAmount);
        return;
      }

      const exclusive = currentGstMode() === 'exclusive';
      const taxable = exclusive ? enteredAmount : enteredAmount / (1 + (gstPercent / 100));
      const gstAmount = exclusive ? (taxable * gstPercent) / 100 : enteredAmount - taxable;
      const total = exclusive ? taxable + gstAmount : enteredAmount;
      setTaxableAndWords(taxable, gstAmount, gstPercent, total);
    }

    function recalculateUsingGstAmount() {
      const enteredAmount = Number.parseFloat(amountInput.value || '0');
      const gstAmount = Math.max(0, Number.parseFloat(gstAmountInput.value || '0'));

      if (enteredAmount <= 0 || gstAmount <= 0) {
        setTaxableAndWords(enteredAmount, 0, 0, enteredAmount);
        return;
      }

      const exclusive = currentGstMode() === 'exclusive';
      const total = exclusive ? enteredAmount + gstAmount : enteredAmount;
      const safeGstAmount = Math.min(gstAmount, total);
      const taxable = exclusive ? enteredAmount : Math.max(0, total - safeGstAmount);
      const gstPercent = taxable > 0 ? (safeGstAmount / taxable) * 100 : 0;
      setTaxableAndWords(taxable, safeGstAmount, gstPercent, total);
    }

    function recalculateTotals(preferredSource = lastGstSource) {
      const total = Number.parseFloat(amountInput.value || '0');
      const gstPercent = Number.parseFloat(gstPercentInput.value || '0');
      const gstAmount = Number.parseFloat(gstAmountInput.value || '0');

      if (total <= 0) {
        setTaxableAndWords(0, 0, Math.max(0, gstPercent || 0), 0);
        return;
      }

      if (preferredSource === 'amount' && gstAmount > 0) {
        recalculateUsingGstAmount();
        return;
      }

      if (preferredSource === 'amount' && gstAmount <= 0) {
        lastGstSource = 'none';
        setTaxableAndWords(total, 0, 0, total);
        return;
      }

      if (preferredSource === 'percent' && gstPercent > 0) {
        recalculateUsingPercent();
        return;
      }

      if (preferredSource === 'percent' && gstPercent <= 0) {
        lastGstSource = 'none';
        setTaxableAndWords(total, 0, 0, total);
        return;
      }

      if (gstAmount > 0) {
        lastGstSource = 'amount';
        recalculateUsingGstAmount();
        return;
      }

      if (gstPercent > 0) {
        lastGstSource = 'percent';
        recalculateUsingPercent();
        return;
      }

      lastGstSource = 'none';
      setTaxableAndWords(total, 0, 0, total);
    }

    function normalizeNumericField(input, fallback = 0) {
      if (!input) {
        return;
      }

      const value = Number.parseFloat(input.value || `${fallback}`);
      input.value = formatNumber(Number.isFinite(value) ? value : fallback);
    }

    function syncLoanSplitAmounts(preferred = 'principal') {
      if (!categoryInput || categoryInput.value !== 'loan_repayment' || !amountInput || !principalAmountInput || !interestAmountInput) {
        return;
      }

      const total = Math.max(0, Number.parseFloat(amountInput.value || '0'));
      let principal = Math.max(0, Number.parseFloat(principalAmountInput.value || '0'));
      let interest = Math.max(0, Number.parseFloat(interestAmountInput.value || '0'));

      if (preferred === 'interest') {
        interest = Math.min(interest, total);
        principal = Math.max(0, total - interest);
      } else {
        principal = Math.min(principal, total);
        interest = Math.max(0, total - principal);
      }

      setFieldIfNotActive(principalAmountInput, principal);
      setFieldIfNotActive(interestAmountInput, interest);
    }

    function syncVoucherNumberPreview() {
      if (!voucherNoPreview || !typeInput || !nextNumberUrl || <?php echo e(isset($voucher) ? 'true' : 'false'); ?>) {
        return;
      }

      const url = new URL(nextNumberUrl, window.location.origin);
      url.searchParams.set('type', typeInput.value || 'expense');
      url.searchParams.set('date', voucherDateInput?.value || '');

      fetch(url.toString(), { headers: { 'Accept': 'application/json' } })
        .then(response => response.ok ? response.json() : null)
        .then(data => {
          if (data?.voucher_no) {
            voucherNoPreview.value = data.voucher_no;
          }
        })
        .catch(() => {});
    }

    function syncPartyTdsDefault() {
      if (!partyNameInput || !tdsPercentInput || !tdsAmountInput) {
        return;
      }

      const party = tdsParties.find(item => item.name.toLowerCase() === partyNameInput.value.trim().toLowerCase());
      if (!party || !party.tds_enabled || Number(party.default_tds_percent || 0) <= 0) {
        return;
      }

      tdsEnabled = true;
      lastTdsSource = 'percent';
      tdsPercentInput.value = formatNumber(party.default_tds_percent);
      syncTdsVisibility();
      recalculateTds('percent');
    }

    if (taxableInput && gstPercentInput && gstAmountInput && amountInput) {
      amountInput.addEventListener('input', function() {
        recalculateTotals();
        syncLoanSplitAmounts('interest');
      });

      tdsToggleBtn?.addEventListener('click', function() {
        tdsEnabled = true;
        lastTdsSource = Number.parseFloat(tdsPercentInput?.value || '0') > 0 ? 'percent' : 'amount';
        syncTdsVisibility();
        recalculateTds(lastTdsSource);
      });

      tdsPercentInput?.addEventListener('input', function() {
        tdsEnabled = true;
        lastTdsSource = 'percent';
        recalculateTds('percent');
      });

      tdsAmountInput?.addEventListener('input', function() {
        tdsEnabled = true;
        lastTdsSource = 'amount';
        recalculateTds('amount');
      });

      gstPercentInput.addEventListener('blur', function() {
        normalizeNumericField(gstPercentInput);
        lastGstSource = Number.parseFloat(gstPercentInput.value || '0') > 0 ? 'percent' : 'none';
        recalculateTotals('percent');
      });

      gstAmountInput.addEventListener('blur', function() {
        normalizeNumericField(gstAmountInput);
        lastGstSource = Number.parseFloat(gstAmountInput.value || '0') > 0 ? 'amount' : 'none';
        recalculateTotals('amount');
      });

      gstPercentInput.addEventListener('input', function() {
        lastGstSource = 'percent';
        recalculateTotals('percent');
      });

      gstAmountInput.addEventListener('input', function() {
        lastGstSource = 'amount';
        recalculateTotals('amount');
      });

      gstModeInput?.addEventListener('change', function() {
        syncAmountModeNote();
        recalculateTotals(lastGstSource);
      });

      amountInput.addEventListener('blur', function() {
        normalizeNumericField(amountInput);
        recalculateTotals();
        syncLoanSplitAmounts('interest');
      });

      recalculateTotals();
      syncAmountModeNote();
      syncTdsVisibility();
      recalculateTds();
    }

    if (paymentModeInput) {
      paymentModeInput.addEventListener('change', function() {
        toggleElement(onlineMethodWrap, paymentModeInput.value === 'online');
        syncPaymentAccountFromMode();
        syncReferenceRequired();
        syncPaymentAccountNote();
      });
      syncReferenceRequired();
      syncPaymentAccountFromMode(true);
      toggleElement(onlineMethodWrap, paymentModeInput.value === 'online');
    }

    if (paymentAccountInput) {
      paymentAccountInput.addEventListener('change', function() {
        const selectedOption = paymentAccountInput.options[paymentAccountInput.selectedIndex];
        const ledgerType = selectedOption ? selectedOption.getAttribute('data-ledger-type') : null;

        if (ledgerType && paymentModeInput) {
          paymentModeInput.value = ledgerType === 'cash' ? 'cash' : 'online';
          toggleElement(onlineMethodWrap, paymentModeInput.value === 'online');
          syncReferenceRequired();
        }

        syncPaymentAccountNote();
      });

      syncPaymentAccountNote();
    }

    if (categoryInput) {
      categoryInput.addEventListener('change', function() {
        syncCategoryDefaults(true);
      });

      syncCategoryDefaults(false);
    }

    typeInput?.addEventListener('change', function() {
      const selectedOption = ledgerInput?.options[ledgerInput.selectedIndex];
      const ledgerType = selectedOption ? selectedOption.getAttribute('data-account-type') : '';
      if (ledgerType && ledgerType !== typeInput.value && ledgerInput) {
        ledgerInput.value = '';
      }
      syncVoucherNumberPreview();
    });

    voucherDateInput?.addEventListener('change', syncVoucherNumberPreview);
    partyNameInput?.addEventListener('change', syncPartyTdsDefault);

    ledgerInput?.addEventListener('change', function() {
      const selectedOption = ledgerInput.options[ledgerInput.selectedIndex];
      const ledgerType = selectedOption ? selectedOption.getAttribute('data-account-type') : null;

      if (ledgerType && typeInput) {
        typeInput.value = ledgerType;
      }
    });

    principalAmountInput?.addEventListener('input', function() {
      syncLoanSplitAmounts('principal');
    });

    interestAmountInput?.addEventListener('input', function() {
      syncLoanSplitAmounts('interest');
    });

    syncAmountWords();
    syncTdsVisibility();
    recalculateTds();
    syncLoanSplitAmounts('interest');

    const voucherForm = document.getElementById('voucher-form');
    let isSubmitting = false;

    voucherForm?.addEventListener('submit', function(event) {
      if (isSubmitting) {
        event.preventDefault();
        return;
      }

      if (typeof Swal === 'undefined') {
        if (!window.confirm('Confirm voucher save?')) {
          event.preventDefault();
          return;
        }

        isSubmitting = true;
        return;
      }

      event.preventDefault();

      Swal.fire({
        title: 'Confirm voucher save',
        text: 'This voucher and its journal lines will be saved.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, save voucher',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
        customClass: {
          confirmButton: 'btn btn-primary me-2',
          cancelButton: 'btn btn-label-secondary'
        },
        buttonsStyling: false
      }).then(result => {
        if (!result.isConfirmed) {
          return;
        }

        isSubmitting = true;
        HTMLFormElement.prototype.submit.call(voucherForm);
      });
    });
  })();
</script>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/vouchers/_form.blade.php ENDPATH**/ ?>