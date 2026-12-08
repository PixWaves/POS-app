@php
  $paymentMode = old('payment_mode', $payment->payment_mode ?? 'CASH');
  $selectedBranchId = (string) old('branch_id', $payment->branch_id ?? ($routeParams['branch'] ?? ''));
  $selectedDealerId = (string) old('dealer_id', $selectedDealerId ?? $payment->dealer_id ?? '');
  $selectedInvoiceId = (string) old('invoice_id', $selectedInvoiceId ?? $payment->invoice_id ?? '');
  $selectedInvoice = $outstandingInvoices->firstWhere('id', (int) $selectedInvoiceId);
  $selectedPartyName = $selectedInvoice?->dealer?->business_name ?: ($selectedInvoice?->customer_name ?? '');
  $selectedPartyType = $selectedInvoice?->dealer?->party_type ?: ($selectedInvoice ? 'customer' : '');
@endphp

<div class="row g-4">
  <div class="col-12">
    @include('components.app-alerts')
  </div>

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4 p-md-5">
        <div class="row g-3">
          @if (!$isBranchRestricted)
            <div class="col-md-6">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="">Select Branch</option>
                @foreach ($branches as $branch)
                  <option value="{{ $branch->id }}" @selected($selectedBranchId === (string) $branch->id)>
                    {{ $branch->name }}
                  </option>
                @endforeach
              </select>
            </div>
          @else
            <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
          @endif

          <div class="col-md-6">
            <label class="form-label">Payment Date</label>
            <input type="date" name="payment_date" class="form-control"
              value="{{ old('payment_date', optional($payment->payment_date)->format('Y-m-d') ?: now()->format('Y-m-d')) }}" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Customer / Dealer</label>
            <input type="text" id="payment_party_display" class="form-control"
              value="{{ $selectedPartyName }}{{ $selectedPartyType ? ' (' . ucfirst($selectedPartyType) . ')' : '' }}" readonly>
            <input type="hidden" name="dealer_id" id="dealer_id" value="{{ $selectedDealerId }}">
          </div>

          <div class="col-md-6">
            <label class="form-label">Pending Invoice</label>
            <select name="invoice_id" id="invoice_id" class="form-select" required>
              <option value="">Select Invoice</option>
              @foreach ($outstandingInvoices as $invoice)
                <option value="{{ $invoice->id }}"
                  data-pending="{{ round((float) ($invoice->pending_amount ?? 0), 2) }}"
                  data-customer="{{ $invoice->dealer?->business_name ?: $invoice->customer_name }}"
                  data-party-type="{{ $invoice->dealer?->party_type ?: 'customer' }}"
                  data-dealer-id="{{ $invoice->dealer_id }}"
                  @selected($selectedInvoiceId === (string) $invoice->id)>
                  {{ $invoice->document_no }} | {{ $invoice->dealer?->business_name ?: $invoice->customer_name }} | Pending: {{ number_format((float) ($invoice->pending_amount ?? 0), 2) }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Pending Amount</label>
            <input type="text" id="pending_amount_display" class="form-control"
              value="{{ number_format((float) ($selectedInvoice->pending_amount ?? 0), 2, '.', '') }}" readonly>
          </div>

          <div class="col-md-6">
            <label class="form-label">Paid Amount</label>
            <input type="number" step="0.01" min="0.01" name="amount" id="amount"
              class="form-control" value="{{ old('amount', $payment->amount ?? '') }}" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Collection Mode</label>
            <select name="payment_mode" class="form-select" required>
              @foreach (['CASH', 'UPI', 'BANK', 'ONLINE', 'CARD', 'CHEQUE'] as $mode)
                <option value="{{ $mode }}" @selected($paymentMode === $mode)>{{ $mode }}</option>
              @endforeach
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Reference Number</label>
            <input type="text" name="reference_number" class="form-control"
              value="{{ old('reference_number', $payment->reference_number ?? '') }}"
              placeholder="UTR / Card / Cheque / Ref No">
          </div>

          <div class="col-12">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="4" class="form-control"
              placeholder="Optional notes">{{ old('notes', $payment->notes ?? '') }}</textarea>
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
          {{ $submitLabel }}
        </button>
        <a href="{{ route($rolePrefix . '.invoice-payments.index', $routeParams) }}" class="btn btn-label-secondary">
          Cancel
        </a>
      </div>
    </div>
  </div>
</div>
