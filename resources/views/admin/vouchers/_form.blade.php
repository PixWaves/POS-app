@php
  $selectedBranchId = (string) old('branch_id', $voucher->branch_id ?? $activeBranchId ?? '');
  $selectedBranch = $branches->firstWhere('id', (int) $selectedBranchId);
  $selectedPaymentAccountId = (string) old(
      'payment_account_id',
      $voucher->payment_account_id ?? ($defaultPaymentAccountId ?? ''),
  );
  $selectedPaymentMode = old('payment_mode', $voucher->payment_mode ?? 'cash');
  $currentTaxableAmount = old('taxable_amount', isset($voucher) ? $voucher->effective_taxable_amount : '');
  $currentGstPercent = old('gst_percent', isset($voucher) ? $voucher->effective_gst_percent : 0);
  $currentGstAmount = old('gst_amount', isset($voucher) ? $voucher->effective_gst_amount : 0);
  $currentTotalAmount = old('amount', isset($voucher) ? $voucher->amount : '');
  $paymentModeAccounts = $paymentAccounts->mapWithKeys(fn ($account) => [$account->ledger_type => $account->id]);
@endphp

<div class="row g-3">
  <div class="col-md-3">
    <label class="form-label">Date <span class="text-danger">*</span></label>
    <input type="date" name="voucher_date" class="form-control"
      value="{{ old('voucher_date', isset($voucher) ? optional($voucher->voucher_date)->format('Y-m-d') : ($date ?? now()->toDateString())) }}"
      required>
  </div>

  <div class="col-md-3">
    <label class="form-label">Voucher Number</label>
    <input type="text" class="form-control" value="{{ $nextVoucherNo ?? ($voucher->voucher_no ?? 'Auto Generated') }}"
      readonly>
  </div>

  <div class="col-md-3">
    <label class="form-label">Type <span class="text-danger">*</span></label>
    <select name="type" id="type" class="form-select" required>
      <option value="income" @selected(old('type', $voucher->type ?? ($type ?? 'expense')) === 'income')>Income</option>
      <option value="expense" @selected(old('type', $voucher->type ?? ($type ?? 'expense')) === 'expense')>Expense</option>
    </select>
  </div>

  <div class="col-md-3">
    <label class="form-label">Branch <span class="text-danger">*</span></label>
    @if ($isBranchRestricted)
      <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
      <input type="text" class="form-control" value="{{ $selectedBranch?->name ?: 'Current Branch' }}" readonly>
    @else
      <select name="branch_id" class="form-select" required>
        <option value="">Select Branch</option>
        @foreach ($branches as $branch)
          <option value="{{ $branch->id }}" @selected($selectedBranchId === (string) $branch->id)>{{ $branch->name }}</option>
        @endforeach
      </select>
    @endif
  </div>

  <div class="col-md-4">
    <label class="form-label">Ledger / Account Head <span class="text-danger">*</span></label>
    <select name="ledger_id" class="form-select" required>
      <option value="">Select Ledger</option>
      @foreach ($ledgers as $ledger)
        <option value="{{ $ledger->id }}" @selected((string) old('ledger_id', $voucher->ledger_id ?? '') === (string) $ledger->id)>
          {{ $ledger->name }}
        </option>
      @endforeach
    </select>
  </div>

  <div class="col-md-4">
    <label class="form-label">Payment Mode <span class="text-danger">*</span></label>
    <select name="payment_mode" id="payment_mode" class="form-select" required>
      <option value="cash" @selected($selectedPaymentMode === 'cash')>Cash</option>
      <option value="bank" @selected($selectedPaymentMode === 'bank')>Bank</option>
      <option value="upi" @selected($selectedPaymentMode === 'upi')>UPI</option>
    </select>
  </div>

  <div class="col-md-4">
    <label class="form-label">Cash / Bank / UPI Account <span class="text-danger">*</span></label>
    <select name="payment_account_id" id="payment_account_id" class="form-select" required>
      <option value="">Select Payment Account</option>
      @foreach ($paymentAccounts as $account)
        <option value="{{ $account->id }}" data-ledger-type="{{ $account->ledger_type }}"
          data-opening-balance="{{ number_format((float) $account->opening_balance, 2, '.', '') }}"
          @selected($selectedPaymentAccountId === (string) $account->id)>
          {{ $account->name }} ({{ strtoupper($account->ledger_type) }}) | Opening:
          {{ number_format((float) $account->opening_balance, 2) }}
        </option>
      @endforeach
    </select>
    <div id="payment_account_balance_note" class="form-text text-muted"></div>
  </div>

  <div class="col-md-3">
    <label class="form-label">Total Amount <span class="text-danger">*</span></label>
    <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control"
      value="{{ $currentTotalAmount }}" required>
  </div>

  <div class="col-md-3">
    <label class="form-label">GST %</label>
    <input type="number" step="0.01" min="0" max="100" name="gst_percent" id="gst_percent" class="form-control"
      value="{{ $currentGstPercent }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">GST Amount</label>
    <input type="number" step="0.01" min="0" name="gst_amount" id="gst_amount" class="form-control"
      value="{{ $currentGstAmount }}">
  </div>

  <div class="col-md-3">
    <label class="form-label">Taxable Amount</label>
    <input type="number" step="0.01" min="0" name="taxable_amount" id="taxable_amount" class="form-control"
      value="{{ $currentTaxableAmount }}" readonly>
    <div class="form-text">Auto calculated from total amount and GST.</div>
  </div>

  <div class="col-md-6">
    <label class="form-label">Amount in Words</label>
    <input type="text" id="amount_in_words" class="form-control"
      value="{{ old('amount') ? '' : ($voucher->amount_in_words ?? '') }}" readonly>
  </div>

  <div class="col-md-6">
    <label class="form-label">Party Name</label>
    <input type="text" name="party_name" class="form-control" placeholder="Received from / Paid to"
      value="{{ old('party_name', $voucher->party_name ?? '') }}">
  </div>

  <div class="col-md-6">
    <label class="form-label">Receiver GSTIN</label>
    <input type="text" name="receiver_gstin" maxlength="15" class="form-control text-uppercase"
      placeholder="Required for GST expense bills"
      value="{{ old('receiver_gstin', $voucher->receiver_gstin ?? '') }}">
    <div class="form-text">For expense entries with GST, enter the bill receiver GSTIN before saving.</div>
  </div>

  <div class="col-md-4">
    <label class="form-label">Reference Number</label>
    <input type="text" name="reference_number" id="reference_number" class="form-control"
      value="{{ old('reference_number', $voucher->reference_number ?? '') }}">
  </div>

  <div class="col-md-8">
    <label class="form-label">Narration</label>
    <textarea name="narration" class="form-control" rows="4">{{ old('narration', $voucher->narration ?? '') }}</textarea>
  </div>

  <div class="col-12">
    <label class="form-label">Attachment (Image / PDF)</label>
    <input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf">

    @if (!empty($voucher?->attachment_path))
      <div class="mt-2 d-flex gap-3 align-items-center flex-wrap">
        <a href="{{ asset('storage/' . $voucher->attachment_path) }}" target="_blank"
          class="btn btn-sm btn-outline-primary">View Attachment</a>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="remove_attachment" value="1" id="remove_attachment">
          <label class="form-check-label" for="remove_attachment">Remove current attachment</label>
        </div>
      </div>
    @endif
  </div>
</div>

<div class="mt-4 text-end">
  <a href="{{ route($rolePrefix . '.vouchers.index', $routeParams) }}" class="btn btn-light">Cancel</a>
  <button type="submit" class="btn btn-primary">Save Voucher</button>
</div>

<script>
  (function() {
    const taxableInput = document.getElementById('taxable_amount');
    const gstPercentInput = document.getElementById('gst_percent');
    const gstAmountInput = document.getElementById('gst_amount');
    const amountInput = document.getElementById('amount');
    const amountWordsInput = document.getElementById('amount_in_words');
    const paymentModeInput = document.getElementById('payment_mode');
    const paymentAccountInput = document.getElementById('payment_account_id');
    const paymentAccountNote = document.getElementById('payment_account_balance_note');
    const referenceNumberInput = document.getElementById('reference_number');
    const paymentModeAccounts = @json($paymentModeAccounts);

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
        amountWordsInput.value = numberToWords(amountInput.value);
      }
    }

    function syncReferenceRequired() {
      if (paymentModeInput && referenceNumberInput) {
        referenceNumberInput.required = ['bank', 'upi'].includes(paymentModeInput.value);
      }
    }

    function syncPaymentAccountFromMode(force = false) {
      if (!paymentModeInput || !paymentAccountInput) {
        return;
      }

      const targetAccountId = String(paymentModeAccounts[paymentModeInput.value] || '');
      const selectedOption = paymentAccountInput.options[paymentAccountInput.selectedIndex];
      const selectedType = selectedOption ? selectedOption.getAttribute('data-ledger-type') : '';

      if ((force || !paymentAccountInput.value || selectedType !== paymentModeInput.value) && targetAccountId) {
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

    let lastGstSource = Number.parseFloat(gstAmountInput?.value || '0') > 0 ? 'amount' : (
      Number.parseFloat(gstPercentInput?.value || '0') > 0 ? 'percent' : 'none'
    );

    function setFieldIfNotActive(input, value) {
      if (!input || document.activeElement === input) {
        return;
      }

      input.value = formatNumber(Math.max(0, value));
    }

    function setTaxableAndWords(taxable, gstAmount, gstPercent, total) {
      setFieldIfNotActive(taxableInput, taxable);
      setFieldIfNotActive(gstAmountInput, gstAmount);
      setFieldIfNotActive(gstPercentInput, gstPercent);
      setFieldIfNotActive(amountInput, total);
      syncAmountWords();
    }

    function recalculateUsingPercent() {
      const total = Number.parseFloat(amountInput.value || '0');
      const gstPercent = Math.max(0, Number.parseFloat(gstPercentInput.value || '0'));

      if (total <= 0 || gstPercent <= 0) {
        setTaxableAndWords(total, 0, 0, total);
        return;
      }

      const taxable = total / (1 + (gstPercent / 100));
      const gstAmount = total - taxable;
      setTaxableAndWords(taxable, gstAmount, gstPercent, total);
    }

    function recalculateUsingGstAmount() {
      const total = Number.parseFloat(amountInput.value || '0');
      const gstAmount = Math.max(0, Number.parseFloat(gstAmountInput.value || '0'));

      if (total <= 0 || gstAmount <= 0) {
        setTaxableAndWords(total, 0, 0, total);
        return;
      }

      const safeGstAmount = Math.min(gstAmount, total);
      const taxable = Math.max(0, total - safeGstAmount);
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

    if (taxableInput && gstPercentInput && gstAmountInput && amountInput) {
      amountInput.addEventListener('input', function() {
        recalculateTotals();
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

      amountInput.addEventListener('blur', function() {
        normalizeNumericField(amountInput);
        recalculateTotals();
      });

      recalculateTotals();
    }

    if (paymentModeInput) {
      paymentModeInput.addEventListener('change', function() {
        syncPaymentAccountFromMode();
        syncReferenceRequired();
        syncPaymentAccountNote();
      });
      syncReferenceRequired();
      syncPaymentAccountFromMode(true);
    }

    if (paymentAccountInput) {
      paymentAccountInput.addEventListener('change', function() {
        const selectedOption = paymentAccountInput.options[paymentAccountInput.selectedIndex];
        const ledgerType = selectedOption ? selectedOption.getAttribute('data-ledger-type') : null;

        if (ledgerType && paymentModeInput && paymentModeInput.value !== ledgerType) {
          paymentModeInput.value = ledgerType;
          syncReferenceRequired();
        }

        syncPaymentAccountNote();
      });

      syncPaymentAccountNote();
    }

    syncAmountWords();
  })();
</script>
