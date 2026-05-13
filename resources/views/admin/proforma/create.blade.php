@extends('layouts/layoutMaster')

@section('title', 'Create Proforma Invoice')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/animate-css/animate.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('page-style')
  <style>
    .invoice-like-table .table-wrap {
      overflow-x: auto;
      border: 1px solid #d9dde3;
      border-radius: 10px;
      background: #fff;
    }

    .invoice-like-table table {
      width: 100%;
      min-width: 1200px;
      border-collapse: collapse;
      table-layout: fixed;
    }

    .invoice-like-table th,
    .invoice-like-table td {
      border-right: 1px solid #d9dde3;
      border-bottom: 1px solid #d9dde3;
      vertical-align: top;
      padding: 0;
    }

    .invoice-like-table th:last-child,
    .invoice-like-table td:last-child {
      border-right: 0;
    }

    .invoice-like-table thead th {
      background: #f4f5f7;
      color: #2f3349;
      font-size: 13px;
      font-weight: 700;
      text-transform: uppercase;
      padding: 14px 12px;
      white-space: nowrap;
    }

    .invoice-like-table .col-no {
      width: 60px;
      text-align: center;
    }

    .invoice-like-table .col-items {
      width: 420px;
    }

    .invoice-like-table .col-qty {
      width: 220px;
    }

    .invoice-like-table .col-discount {
      width: 220px;
    }

    .invoice-like-table .col-tax {
      width: 150px;
    }

    .invoice-like-table .col-amount {
      width: 170px;
    }

    .invoice-like-table .col-action {
      width: 80px;
      text-align: center;
    }

    .invoice-like-table .cell-pad {
      padding: 12px;
    }

    .invoice-like-table .row-no {
      font-size: 15px;
      font-weight: 600;
      text-align: center;
      padding-top: 18px;
    }

    .invoice-like-table .inline-box {
      display: flex;
      gap: 8px;
      align-items: center;
    }

    .invoice-like-table .unit-badge {
      min-width: 48px;
      height: 38px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 1px solid #d9dde3;
      border-radius: 6px;
      background: #fff;
      font-size: 13px;
      font-weight: 600;
      color: #5d6278;
    }

    .invoice-like-table .stack-field {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .invoice-like-table .tax-note {
      font-size: 13px;
      color: #2f3349;
      margin-top: 4px;
    }

    .amount-prefix {
      width: 38px;
      min-width: 38px;
      height: 38px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 1px solid #d9dde3;
      border-radius: 6px;
      background: #fff;
      font-weight: 700;
      color: #4b5563;
    }

    .action-btn {
      width: 38px;
      height: 38px;
      border-radius: 8px;
      border: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .action-btn-remove {
      background: #fff0f0;
      color: #ea5455;
    }

    .add-top-btn {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      border: 0;
      background: #8f96a3;
      color: #fff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 26px;
      line-height: 1;
    }

    .add-bottom {
      border: 2px dashed #7c9df5;
      border-radius: 8px;
      background: #f8fbff;
      padding: 14px;
      text-align: center;
      color: #5b7be0;
      font-weight: 600;
      cursor: pointer;
    }

    .summary-card {
      border: 1px solid #d9dde3;
      border-radius: 10px;
      overflow: hidden;
      background: #fff;
    }

    .summary-card table {
      min-width: auto;
    }

    .summary-card td,
    .summary-card th {
      padding: 12px 14px;
      border-bottom: 1px solid #e8ebf0;
      font-size: 14px;
    }

    .summary-card tr:last-child td,
    .summary-card tr:last-child th {
      border-bottom: 0;
    }

    .stock-badge {
      display: inline-block;
      margin-top: 8px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
      background: #fff1f2;
      color: #dc2626;
      border: 1px solid #fecaca;
    }

    .stock-badge.low-stock {
      background: #fef2f2;
      color: #b91c1c;
    }

    .stock-badge.out-stock {
      background: #7f1d1d;
      color: #fff;
      border-color: #7f1d1d;
    }
  </style>
@endsection

@section('content')
  @php
    if (auth()->user()->hasRole('Auditor')) {
        $rolePrefix = 'auditor';
    } elseif (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } elseif (auth()->user()->hasRole('Directors')) {
        $rolePrefix = 'directors';
    } elseif (auth()->user()->hasRole('Accounts')) {
        $rolePrefix = 'accounts';
    } elseif (auth()->user()->hasRole('CRM')) {
        $rolePrefix = 'crm';
    } elseif (auth()->user()->hasRole('Delivery')) {
        $rolePrefix = 'delivery';
    } else {
        $rolePrefix = 'admin';
    }
    $routeBranch = request()->route('branch');
    $routeParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];

    $branchProductsJson = ($products ?? collect())
        ->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'sales_price' => (float) ($product->sales_price ?? 0),
                'tax_percent' => (float) ($product->tax_percent ?? 0),
                'hsn_sac_code' => $product->hsn_sac_code ?? '',
                'model_no' => $product->model_no ?? '',
                'unit_name' => $product->unit?->name ?? 'PCS',
                'current_stock' => (int) ($product->current_stock ?? 0),
            ];
        })
        ->values()
        ->all();
  @endphp

  <div class="row invoice-like-table">
    <div class="col-12">
      @include('components.app-alerts')

      <form method="POST" action="{{ route($rolePrefix . '.proforma.store', $routeParams) }}" id="proformaForm">
        @csrf

        <!-- Header + Customer / Office Details (same clean layout as Invoice) -->
        <div class="card mb-6">
          <div class="card-body p-6 p-md-8">
            <div class="d-flex flex-column flex-xl-row justify-content-between gap-6">
              <div>
                <h4 class="mb-2">Create Proforma Invoice</h4>
                <p class="mb-0 text-body-secondary">Proforma invoice item table updated.</p>
              </div>
              <div class="row g-4" style="min-width: 520px;">
                <div class="col-md-6">
                  <label class="form-label required-label">Document Date <span class="star">*</span></label>
                  <input type="date" name="document_date" class="form-control"
                    value="{{ old('document_date', now()->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Expiry Date</label>
                  <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date') }}">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select">
                    <option value="draft" {{ old('status', 'draft') == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="sent" {{ old('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label required-label">Branch <span class="star">*</span></label>
                  <select name="branch_id" id="branch_id" class="form-select" required>
                    <option value="">Select Branch</option>
                    @foreach ($branches as $branch)
                      <option value="{{ $branch->id }}"
                        {{ (string) old('branch_id', $selectedBranchId ?? null) === (string) $branch->id ? 'selected' : '' }}>
                        {{ $branch->name }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Tax Type</label>
                  <select name="tax_label" class="form-select" id="tax_label">
                    <option value="IGST" {{ old('tax_label', 'IGST') == 'IGST' ? 'selected' : '' }}>IGST</option>
                    <option value="GST" {{ old('tax_label') == 'GST' ? 'selected' : '' }}>GST</option>
                  </select>
                </div>
              </div>
            </div>

            <hr class="my-6">

            <div class="row g-6">
              <!-- Customer Details -->
              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title">Customer Details</div>
                    <div class="row g-4">
                      <div class="col-md-12">
                        <label class="form-label required-label">Customer Name <span class="star">*</span></label>
                        <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name') }}"
                          required>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">Customer Phone</label>
                        <input type="text" name="customer_phone" class="form-control"
                          value="{{ old('customer_phone') }}">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">Customer Email</label>
                        <input type="email" name="customer_email" class="form-control"
                          value="{{ old('customer_email') }}">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">GSTIN</label>
                        <input type="text" name="customer_gstin" class="form-control"
                          value="{{ old('customer_gstin') }}">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">State</label>
                        <input type="text" name="customer_state" id="customer_state" class="form-control"
                          value="{{ old('customer_state') }}">
                      </div>
                      <div class="col-md-12">
                        <label class="form-label">Billing Address</label>
                        <textarea name="billing_address" class="form-control" rows="3">{{ old('billing_address') }}</textarea>
                      </div>
                      <div class="col-md-12">
                        <label class="form-label">Shipping Address</label>
                        <textarea name="shipping_address" class="form-control" rows="3">{{ old('shipping_address') }}</textarea>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Office Details -->
              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title">Office Details</div>
                    <div class="row g-4">
                      <div class="col-md-12">
                        <label class="form-label">Office / Company Name</label>
                        <input type="text" class="form-control" value="NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED"
                          readonly>
                      </div>
                      <div class="col-md-12">
                        <div class="highlight-box">
                          <h6>Default Bank Details</h6>
                          <div class="row g-4">
                            <div class="col-md-12"><label>Bank Name</label><input type="text" name="bank_name"
                                class="form-control" value="{{ old('bank_name', 'Axis') }}"></div>
                            <div class="col-md-12"><label>Account Name</label><input type="text"
                                name="bank_account_name" class="form-control"
                                value="{{ old('bank_account_name', 'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED') }}">
                            </div>
                            <div class="col-md-6"><label>Account No</label><input type="text" name="bank_account_no"
                                class="form-control" value="{{ old('bank_account_no', '925020009586482') }}"></div>
                            <div class="col-md-6"><label>IFSC</label><input type="text" name="bank_ifsc"
                                class="form-control" value="{{ old('bank_ifsc', 'UTIB0006049') }}"></div>
                            <div class="col-md-12"><label>UPI ID</label><input type="text" name="upi_id"
                                class="form-control" value="{{ old('upi_id') }}"></div>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
                      </div>
                      <div class="col-md-12">
                        <label>Terms & Conditions</label>
                        <textarea name="terms" class="form-control" rows="4">{{ old('terms') }}</textarea>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Items Table (Modern Compact Style) -->
        <div class="card mb-6">
          <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
              <h5 class="mb-1">Proforma Items</h5>
              <small class="text-body-secondary">Select product → all data auto-fills</small>
            </div>
            <button type="button" class="add-top-btn" id="add-row" title="Add Item">+</button>
          </div>

          <div class="card-body pt-0">
            <div class="table-wrap">
              <table id="items-table">
                <thead>
                  <tr>
                    <th class="col-no">No</th>
                    <th class="col-items">Items</th>
                    <th class="col-qty">Qty &amp; Price (₹)</th>
                    <th class="col-discount">Discount % &amp; Taxable Value</th>
                    <th class="col-tax">Tax</th>
                    <th class="col-amount">Amount (₹)</th>
                    <th class="col-action text-center">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td class="row-no row-number">1</td>
                    <td class="cell-pad">
                      <div class="item-title-wrap">
                        <select name="items[0][product_id]" class="form-select product-select mb-2">
                          <option value="">Select Product</option>
                        </select>
                        <input type="hidden" name="items[0][item_name]" class="item-name" value="">
                        <div class="stock-badge stock-display">Stock: 0</div>
                        <div class="item-meta-grid">
                          <div>
                            <div class="meta-label">HSN</div><input type="text" name="items[0][hsn_code]"
                              class="form-control hsn-code" placeholder="HSN">
                          </div>
                          <div>
                            <div class="meta-label">Model No</div><input type="text" name="items[0][model_number]"
                              class="form-control model-number" placeholder="Model No">
                          </div>
                          <div>
                            <div class="meta-label">Lead Time (Days)</div><input type="text" name="items[0][lead_time]"
                              class="form-control lead-time" placeholder="Ex: 7 days">
                          </div>
                        </div>
                      </div>
                    </td>
                    <td class="cell-pad">
                      <div class="inline-box">
                        <input type="hidden" name="items[0][unit_name]" class="unit-name" value="PCS">
                        <input type="number" step="1" min="1" name="items[0][qty]"
                          class="form-control qty" value="1" required>
                        <span class="unit-badge">PCS</span>
                      </div>
                      <div class="mt-2">
                        <small class="text-muted">(₹) Price</small>
                        <input type="number" step="0.01" min="0" name="items[0][unit_price]"
                          class="form-control unit-price" value="0.00">
                      </div>
                    </td>
                    <td class="cell-pad">
                      <input type="number" step="0.01" min="0" max="99"
                        name="items[0][discount_percent]" class="form-control discount-percent" value="0"
                        placeholder="%">
                      <div class="mt-2">
                        <small class="text-muted">Discount Amount</small>
                        <input type="number" step="0.01" min="0" name="items[0][discount_amount]"
                          class="form-control discount-amount" value="0">
                      </div>
                      <div class="mt-2">
                        <small class="text-muted">Taxable Value</small>
                        <input type="number" step="0.01" min="0" name="items[0][taxable_value]"
                          class="form-control taxable-value" value="0">
                      </div>
                    </td>
                    <td class="cell-pad">
                      <div class="stack-field">
                        <input type="hidden" name="items[0][tax_type]" class="tax-type"
                          value="{{ old('tax_label', 'IGST') }}">
                        <input type="number" step="1" min="0" max="100"
                          name="items[0][tax_percent]" class="form-control tax-percent" value="0"
                          placeholder="Tax %">
                        <div class="tax-note">Tax Amt: <span class="tax-amount-display">0</span></div>
                      </div>
                    </td>
                    <td class="cell-pad">
                      <div class="inline-box">
                        <span class="amount-prefix">₹</span>
                        <input type="text" class="form-control line-total" value="0.00" readonly>
                      </div>
                    </td>
                    <td class="cell-pad text-center">
                      <button type="button" class="action-btn action-btn-remove remove-row" title="Remove">
                        <i class="icon-base ti tabler-trash"></i>
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="row mt-4">
              <div class="col-lg-9">
                <div class="add-bottom" id="add-row-bottom">+ Add Item</div>
              </div>
              <div class="col-lg-3 mt-4 mt-lg-0">
                <div class="summary-card">
                  <table class="table mb-0">
                    <tr>
                      <th>Subtotal</th>
                      <td class="text-end"><span id="subtotal">0.00</span></td>
                    </tr>
                    <tr>
                      <th>Discount</th>
                      <td class="text-end"><span id="discount_total">0.00</span></td>
                    </tr>
                    <tr>
                      <th>Taxable Total</th>
                      <td class="text-end"><span id="taxable_total">0.00</span></td>
                    </tr>
                    <tr>
                      <th>Tax Total</th>
                      <td class="text-end"><span id="tax_total">0.00</span></td>
                    </tr>
                    <tr>
                      <th>Round Off</th>
                      <td class="text-end"><span id="round_off">0.00</span></td>
                    </tr>
                    <tr>
                      <th>Grand Total</th>
                      <td class="text-end fw-bold"><span id="grand_total">0.00</span></td>
                    </tr>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-8">
          <a href="{{ route($rolePrefix . '.proforma.index', $routeParams) }}" class="btn btn-label-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Save Proforma Invoice</button>
        </div>
      </form>
    </div>
  </div>
@endsection

@section('page-script')
  <!-- Same modern JS as Invoice create (only product dropdown, hidden item_name) -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      let rowIndex = 1;
      const form = document.getElementById('proformaForm');

      function num(val) {
        const n = parseFloat(val);
        return isNaN(n) ? 0 : n;
      }

      function fmt(val) {
        return num(val).toFixed(2);
      }

      function intFmt(val) {
        return Math.round(num(val)).toString();
      }

      function clamp(val, min, max = null) {
        let value = val;
        if (value < min) value = min;
        if (max !== null && value > max) value = max;
        return value;
      }

      function currentTaxLabel() {
        return document.querySelector('#tax_label')?.value || 'IGST';
      }

      function renumberRows() {
        document.querySelectorAll('#items-table tbody tr').forEach((row, i) => {
          row.querySelector('.row-number').textContent = i + 1;
        });
      }

      function syncRowFromDiscount(row) {
        const qty = parseInt(row.querySelector('.qty')?.value || 0, 10) || 0;
        const rate = num(row.querySelector('.unit-price')?.value || 0);
        const amount = qty * rate;

        let discPercent = num(row.querySelector('.discount-percent')?.value || 0);
        discPercent = clamp(discPercent, 0, 99);

        const discountAmount = amount * discPercent / 100;
        let taxableValue = amount - discountAmount;
        taxableValue = clamp(taxableValue, 0);

        const taxPercent = num(row.querySelector('.tax-percent')?.value || 0);
        const taxAmount = taxableValue * taxPercent / 100;
        const lineTotal = taxableValue + taxAmount;

        row.querySelector('.discount-percent').value = intFmt(discPercent);
        row.querySelector('.taxable-value').value = intFmt(taxableValue);
        row.querySelector('.tax-percent').value = intFmt(taxPercent);
        row.querySelector('.tax-amount-display').textContent = intFmt(taxAmount);
        row.querySelector('.line-total').value = fmt(lineTotal);
      }

      function syncRowFromTaxable(row) {
        const qty = parseInt(row.querySelector('.qty')?.value || 0, 10) || 0;
        const rate = num(row.querySelector('.unit-price')?.value || 0);
        const amount = qty * rate;

        let taxableValue = num(row.querySelector('.taxable-value')?.value || 0);
        taxableValue = clamp(taxableValue, 0);

        let discPercent = 0;
        if (amount > 0) discPercent = ((amount - taxableValue) / amount) * 100;
        discPercent = clamp(discPercent, 0, 99);

        const finalTaxable = amount - (amount * discPercent / 100);
        const taxPercent = num(row.querySelector('.tax-percent')?.value || 0);
        const taxAmount = finalTaxable * taxPercent / 100;
        const lineTotal = finalTaxable + taxAmount;

        row.querySelector('.discount-percent').value = intFmt(discPercent);
        row.querySelector('.taxable-value').value = intFmt(finalTaxable);
        row.querySelector('.tax-percent').value = intFmt(taxPercent);
        row.querySelector('.tax-amount-display').textContent = intFmt(taxAmount);
        row.querySelector('.line-total').value = fmt(lineTotal);
      }

      function recalcRow(row, source = 'discount') {
        if (source === 'taxable') syncRowFromTaxable(row);
        else syncRowFromDiscount(row);
        calculateTotals();
      }

      function calculateTotals() {
        let subtotal = 0,
          discountTotal = 0,
          taxableTotal = 0,
          taxTotal = 0,
          grandTotal = 0;
        document.querySelectorAll('#items-table tbody tr').forEach(row => {
          const qty = parseInt(row.querySelector('.qty')?.value || 0, 10) || 0;
          const rate = num(row.querySelector('.unit-price')?.value || 0);
          const discPercent = num(row.querySelector('.discount-percent')?.value || 0);
          const taxableValue = num(row.querySelector('.taxable-value')?.value || 0);
          const taxPercent = num(row.querySelector('.tax-percent')?.value || 0);

          const amount = qty * rate;
          const discountAmount = amount * discPercent / 100;
          const taxAmount = taxableValue * taxPercent / 100;
          const lineTotal = taxableValue + taxAmount;

          subtotal += amount;
          discountTotal += discountAmount;
          taxableTotal += taxableValue;
          taxTotal += taxAmount;
          grandTotal += lineTotal;
        });

        document.getElementById('subtotal').textContent = fmt(subtotal);
        document.getElementById('discount_total').textContent = fmt(discountTotal);
        document.getElementById('taxable_total').textContent = fmt(taxableTotal);
        document.getElementById('tax_total').textContent = fmt(taxTotal);
        document.getElementById('grand_total').textContent = fmt(grandTotal);
      }

      function addRow() {
        const tbody = document.querySelector('#items-table tbody');
        const row = document.createElement('tr');

        row.innerHTML = `
          <td class="row-no row-number">${tbody.querySelectorAll('tr').length + 1}</td>
          <td class="cell-pad">
            <div class="item-title-wrap">
              <select name="items[${rowIndex}][product_id]" class="form-select product-select mb-2">
                <option value="">Select Product</option>
                @foreach ($products as $product)
                  <option value="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->sales_price ?? 0 }}" data-tax="{{ $product->tax_percent ?? 0 }}" data-hsn="{{ $product->hsn_sac_code ?? '' }}" data-model="{{ $product->model_no ?? '' }}">
                    {{ $product->name }}
                  </option>
                @endforeach
              </select>
              <input type="hidden" name="items[${rowIndex}][item_name]" class="item-name" value="">
              <div class="item-meta-grid">
                <div><div class="meta-label">HSN</div><input type="text" name="items[${rowIndex}][hsn_code]" class="form-control hsn-code" placeholder="HSN"></div>
                <div><div class="meta-label">Model No</div><input type="text" name="items[${rowIndex}][model_number]" class="form-control model-number" placeholder="Model No"></div>
              </div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <input type="number" step="1" min="1" name="items[${rowIndex}][qty]" class="form-control qty" value="1" required>
              <span class="unit-badge">PCS</span>
            </div>
            <div class="mt-2">
              <small class="text-muted">(₹) Price</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][unit_price]" class="form-control unit-price" value="0.00">
            </div>
          </td>
          <td class="cell-pad">
            <input type="number" step="1" min="0" max="99" name="items[${rowIndex}][discount_percent]" class="form-control discount-percent" value="0" placeholder="%">
            <div class="mt-2">
              <small class="text-muted">Taxable Value</small>
              <input type="number" step="1" min="0" name="items[${rowIndex}][taxable_value]" class="form-control taxable-value" value="0">
            </div>
          </td>
          <td class="cell-pad">
            <div class="stack-field">
              <input type="hidden" name="items[${rowIndex}][tax_type]" class="tax-type" value="${currentTaxLabel()}">
              <input type="number" step="1" min="0" max="100" name="items[${rowIndex}][tax_percent]" class="form-control tax-percent" value="0" placeholder="Tax %">
              <div class="tax-note">Tax Amt: <span class="tax-amount-display">0</span></div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <span class="amount-prefix">₹</span>
              <input type="text" class="form-control line-total" value="0.00" readonly>
            </div>
          </td>
          <td class="cell-pad text-center">
            <button type="button" class="action-btn action-btn-remove remove-row" title="Remove"><i class="icon-base ti tabler-trash"></i></button>
          </td>
        `;

        tbody.appendChild(row);
        rowIndex++;
        renumberRows();
      }

      document.getElementById('add-row').addEventListener('click', addRow);
      document.getElementById('add-row-bottom').addEventListener('click', addRow);

      document.addEventListener('change', function(e) {
        if (e.target.classList.contains('product-select')) {
          const row = e.target.closest('tr');
          const opt = e.target.selectedOptions[0];
          row.querySelector('.item-name').value = opt.dataset.name || '';
          row.querySelector('.unit-price').value = fmt(opt.dataset.price || 0);
          row.querySelector('.tax-percent').value = intFmt(opt.dataset.tax || 0);
          row.querySelector('.hsn-code').value = opt.dataset.hsn || '';
          row.querySelector('.model-number').value = opt.dataset.model || '';
          recalcRow(row, 'discount');
        }
      });

      document.addEventListener('input', function(e) {
        const row = e.target.closest('tr');
        if (!row) return;
        if (['qty', 'unit-price', 'discount-percent', 'tax-percent'].some(cls => e.target.classList.contains(
            cls))) {
          recalcRow(row, 'discount');
        }
        if (e.target.classList.contains('taxable-value')) {
          recalcRow(row, 'taxable');
        }
      });

      document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-row')) {
          const rows = document.querySelectorAll('#items-table tbody tr');
          if (rows.length > 1) {
            e.target.closest('tr').remove();
            renumberRows();
            calculateTotals();
          }
        }
      });

      form.addEventListener('submit', function(e) {
        e.preventDefault();
        Swal.fire({
          title: 'Are you sure?',
          text: 'You want to save this proforma invoice.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Yes, save it!',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          customClass: {
            confirmButton: 'btn btn-primary me-2',
            cancelButton: 'btn btn-label-secondary'
          },
          buttonsStyling: false
        }).then((result) => {
          if (result.isConfirmed) form.submit();
        });
      });

      document.querySelectorAll('#items-table tbody tr').forEach(row => recalcRow(row, 'discount'));
    });
  </script>
  <script>
    window.addEventListener('load', function() {
      const form = document.getElementById('proformaForm');
      const branchSelect = document.getElementById('branch_id');
      const taxSelect = document.getElementById('tax_label');
      const tbody = document.querySelector('#items-table tbody');
      if (!form || !tbody) return;

      let rowIndex = tbody.querySelectorAll('tr').length;
      let branchProducts = @json($branchProductsJson ?? []);
      let isConfirmingSubmit = false;
      let isSubmitting = false;

      const num = value => {
        const parsed = parseFloat(value);
        return Number.isNaN(parsed) ? 0 : parsed;
      };
      const qtyVal = value => {
        const parsed = parseInt(value, 10);
        return Number.isNaN(parsed) || parsed < 1 ? 1 : parsed;
      };
      const money = value => num(value).toFixed(2);
      const percentVal = (value, max = 100) => Math.min(Math.max(num(value), 0), max);
      const currentTaxLabel = () => taxSelect?.value || 'IGST';
      const isTamilNaduState = state => {
        const value = String(state || '').trim().toUpperCase().replace(/\s+/g, ' ');
        return value === 'TN' || value === 'TAMILNADU' || value.includes('TAMIL NADU');
      };

      function lockSubmitButtons() {
        form.querySelectorAll('button[type="submit"]').forEach(button => {
          button.disabled = true;
          button.dataset.originalText = button.dataset.originalText || button.innerHTML;
          button.innerHTML = 'Saving...';
        });
      }

      function syncRowFieldNames() {
        const fields = {
          '.product-select': 'product_id',
          '.item-name': 'item_name',
          '.hsn-code': 'hsn_code',
          '.model-number': 'model_number',
          '.lead-time': 'lead_time',
          '.unit-name': 'unit_name',
          '.qty': 'qty',
          '.unit-price': 'unit_price',
          '.discount-percent': 'discount_percent',
          '.discount-amount': 'discount_amount',
          '.taxable-value': 'taxable_value',
          '.tax-type': 'tax_type',
          '.tax-percent': 'tax_percent'
        };

        tbody.querySelectorAll('tr').forEach((row, index) => {
          Object.entries(fields).forEach(([selector, field]) => {
            const input = row.querySelector(selector);
            if (input) input.name = `items[${index}][${field}]`;
          });
        });

        rowIndex = tbody.querySelectorAll('tr').length;
      }

      function renumberRows() {
        tbody.querySelectorAll('tr').forEach((row, index) => {
          const numberCell = row.querySelector('.row-number');
          if (numberCell) numberCell.textContent = index + 1;
        });
      }

      function escapeHtml(text) {
        const node = document.createElement('div');
        node.innerText = text ?? '';
        return node.innerHTML;
      }

      function renderProductOptions(select, selectedId = '') {
        if (!select) return;

        let html = '<option value="">Select Product</option>';
        branchProducts.forEach(product => {
          html += `
            <option value="${product.id}"
              data-name="${escapeHtml(product.name || '')}"
              data-price="${product.sales_price || 0}"
              data-tax="${product.tax_percent || 0}"
              data-hsn="${escapeHtml(product.hsn_sac_code || '')}"
              data-model="${escapeHtml(product.model_no || '')}"
              data-unit="${escapeHtml(product.unit_name || 'PCS')}"
              data-stock="${product.current_stock || 0}"
              ${String(selectedId) === String(product.id) ? 'selected' : ''}>
              ${escapeHtml(product.name || '')}
            </option>
          `;
        });

        select.innerHTML = html;
      }

      function fillAllProductSelects() {
        tbody.querySelectorAll('.product-select').forEach(select => {
          renderProductOptions(select, select.value || '');
        });
      }

      function setUnitDetails(row, unitName = 'PCS') {
        const resolvedUnit = unitName || 'PCS';
        const unitInput = row.querySelector('.unit-name');
        const unitBadge = row.querySelector('.unit-badge');
        if (unitInput) unitInput.value = resolvedUnit;
        if (unitBadge) unitBadge.textContent = resolvedUnit;
      }

      function stockBadgeClass(qty) {
        if (qty <= 0) return 'stock-badge stock-display out-stock';
        if (qty <= 5) return 'stock-badge stock-display low-stock';
        return 'stock-badge stock-display';
      }

      function updateStockDisplay(row, stockQty) {
        const badge = row.querySelector('.stock-display');
        if (!badge) return;

        const qty = num(stockQty);
        badge.className = stockBadgeClass(qty);
        badge.textContent = `Stock: ${Math.round(qty)}`;
      }

      function setTaxNote(row, taxPercent, taxAmount) {
        const label = currentTaxLabel() === 'GST' ? 'GST' : 'IGST';
        const note = row.querySelector('.tax-note');
        if (note) note.textContent = `${label}: ${money(taxPercent)}% | ${money(taxAmount)}`;
      }

      function setFieldValue(input, value) {
        if (!input || document.activeElement === input) return;
        input.value = value;
      }

      function setComputedRowValues(row, values) {
        row.dataset.lineAmount = money(values.amount);
        row.dataset.discountAmount = money(values.discountAmount);
        row.dataset.taxableValue = money(values.taxableValue);
        row.dataset.taxAmount = money(values.taxAmount);
        row.dataset.lineTotal = money(values.lineTotal);
      }

      function fillRowFromSelectedProduct(row, option) {
        row.querySelector('.item-name').value = option?.dataset?.name || '';
        row.querySelector('.unit-price').value = Number(option?.dataset?.price || 0);
        row.querySelector('.tax-percent').value = Number(option?.dataset?.tax || 0);
        row.querySelector('.hsn-code').value = option?.dataset?.hsn || '';
        row.querySelector('.model-number').value = option?.dataset?.model || '';
        setUnitDetails(row, option?.dataset?.unit || 'PCS');
        updateStockDisplay(row, option?.dataset?.stock || 0);
        recalcRow(row, 'percent');
      }

      async function loadBranchProducts(branchId) {
        if (!branchId) {
          branchProducts = [];
          fillAllProductSelects();
          return;
        }

        const response = await fetch(`{{ route($rolePrefix . '.invoices.branch-products') }}?branch_id=${branchId}`, {
          method: 'GET',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        });

        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        branchProducts = Array.isArray(data) ? data : [];
        fillAllProductSelects();
        tbody.querySelectorAll('tr').forEach(row => {
          const select = row.querySelector('.product-select');
          updateStockDisplay(row, select?.selectedOptions?.[0]?.dataset?.stock || 0);
        });
      }

      function recalcFromPercent(row) {
        const qtyInput = row.querySelector('.qty');
        const discountPercentInput = row.querySelector('.discount-percent');
        const discountAmountInput = row.querySelector('.discount-amount');
        const taxableValueInput = row.querySelector('.taxable-value');
        const taxPercentInput = row.querySelector('.tax-percent');
        const lineTotalInput = row.querySelector('.line-total');

        const qty = qtyVal(qtyInput?.value);
        const rate = num(row.querySelector('.unit-price')?.value);
        const amount = qty * rate;
        const discountPercent = percentVal(discountPercentInput?.value, 99);
        const discountAmount = (amount * discountPercent) / 100;
        const taxableValue = Math.max(0, amount - discountAmount);
        const taxPercent = percentVal(taxPercentInput?.value, 100);
        const taxAmount = (taxableValue * taxPercent) / 100;
        const lineTotal = taxableValue + taxAmount;

        setComputedRowValues(row, {
          amount,
          discountAmount,
          taxableValue,
          taxAmount,
          lineTotal,
        });
        setFieldValue(qtyInput, qty);
        setFieldValue(discountPercentInput, money(discountPercent));
        setFieldValue(discountAmountInput, money(discountAmount));
        setFieldValue(taxableValueInput, money(taxableValue));
        setFieldValue(taxPercentInput, money(taxPercent));
        setTaxNote(row, taxPercent, taxAmount);
        if (lineTotalInput) lineTotalInput.value = money(lineTotal);
      }

      function recalcFromDiscountAmount(row) {
        const qtyInput = row.querySelector('.qty');
        const discountPercentInput = row.querySelector('.discount-percent');
        const discountAmountInput = row.querySelector('.discount-amount');
        const taxableValueInput = row.querySelector('.taxable-value');
        const taxPercentInput = row.querySelector('.tax-percent');
        const lineTotalInput = row.querySelector('.line-total');

        const qty = qtyVal(qtyInput?.value);
        const rate = num(row.querySelector('.unit-price')?.value);
        const amount = qty * rate;
        let discountAmount = num(discountAmountInput?.value);
        if (discountAmount > amount) discountAmount = amount;

        const discountPercent = amount > 0 ? (discountAmount / amount) * 100 : 0;
        const taxableValue = Math.max(0, amount - discountAmount);
        const taxPercent = percentVal(taxPercentInput?.value, 100);
        const taxAmount = (taxableValue * taxPercent) / 100;
        const lineTotal = taxableValue + taxAmount;

        setComputedRowValues(row, {
          amount,
          discountAmount,
          taxableValue,
          taxAmount,
          lineTotal,
        });
        setFieldValue(qtyInput, qty);
        setFieldValue(discountPercentInput, money(discountPercent));
        setFieldValue(discountAmountInput, money(discountAmount));
        setFieldValue(taxableValueInput, money(taxableValue));
        setFieldValue(taxPercentInput, money(taxPercent));
        setTaxNote(row, taxPercent, taxAmount);
        if (lineTotalInput) lineTotalInput.value = money(lineTotal);
      }

      function recalcFromTaxable(row) {
        const qtyInput = row.querySelector('.qty');
        const discountPercentInput = row.querySelector('.discount-percent');
        const discountAmountInput = row.querySelector('.discount-amount');
        const taxableValueInput = row.querySelector('.taxable-value');
        const taxPercentInput = row.querySelector('.tax-percent');
        const lineTotalInput = row.querySelector('.line-total');

        const qty = qtyVal(qtyInput?.value);
        const rate = num(row.querySelector('.unit-price')?.value);
        const amount = qty * rate;
        let taxableValue = num(taxableValueInput?.value);

        if (taxableValue > amount) taxableValue = amount;
        if (taxableValue < 0) taxableValue = 0;

        const discountAmount = Math.max(0, amount - taxableValue);
        const discountPercent = amount > 0 ? (discountAmount / amount) * 100 : 0;
        const taxPercent = percentVal(taxPercentInput?.value, 100);
        const taxAmount = (taxableValue * taxPercent) / 100;
        const lineTotal = taxableValue + taxAmount;

        setComputedRowValues(row, {
          amount,
          discountAmount,
          taxableValue,
          taxAmount,
          lineTotal,
        });
        setFieldValue(qtyInput, qty);
        setFieldValue(discountPercentInput, money(discountPercent));
        setFieldValue(discountAmountInput, money(discountAmount));
        setFieldValue(taxableValueInput, money(taxableValue));
        setFieldValue(taxPercentInput, money(taxPercent));
        setTaxNote(row, taxPercent, taxAmount);
        if (lineTotalInput) lineTotalInput.value = money(lineTotal);
      }

      function recalcRow(row, source = 'percent') {
        if (source === 'discount_amount') {
          recalcFromDiscountAmount(row);
        } else if (source === 'taxable') {
          recalcFromTaxable(row);
        } else {
          recalcFromPercent(row);
        }

        calculateTotals();
      }

      function calculateTotals() {
        let subtotal = 0;
        let discountTotal = 0;
        let taxableTotal = 0;
        let taxTotal = 0;
        let rawGrandTotal = 0;

        tbody.querySelectorAll('tr').forEach(row => {
          const qty = qtyVal(row.querySelector('.qty')?.value);
          const rate = num(row.querySelector('.unit-price')?.value);
          const amount = num(row.dataset.lineAmount ?? (qty * rate));
          const discountAmount = num(row.dataset.discountAmount ?? row.querySelector('.discount-amount')?.value);
          const taxableValue = num(row.dataset.taxableValue ?? row.querySelector('.taxable-value')?.value);
          const taxAmount = num(row.dataset.taxAmount ?? 0);
          const lineTotal = num(row.dataset.lineTotal ?? (taxableValue + taxAmount));

          subtotal += amount;
          discountTotal += discountAmount;
          taxableTotal += taxableValue;
          taxTotal += taxAmount;
          rawGrandTotal += lineTotal;
        });

        const roundedGrandTotal = Math.round(rawGrandTotal);
        const roundOff = roundedGrandTotal - rawGrandTotal;

        document.getElementById('subtotal').textContent = money(subtotal);
        document.getElementById('discount_total').textContent = money(discountTotal);
        document.getElementById('taxable_total').textContent = money(taxableTotal);
        document.getElementById('tax_total').textContent = money(taxTotal);
        document.getElementById('round_off').textContent = money(roundOff);
        document.getElementById('grand_total').textContent = money(roundedGrandTotal);
      }

      function clearRow(row) {
        const select = row.querySelector('.product-select');
        if (select) select.value = '';
        row.querySelector('.item-name').value = '';
        row.querySelector('.qty').value = 1;
        row.querySelector('.unit-price').value = 0;
        row.querySelector('.discount-percent').value = 0;
        row.querySelector('.discount-amount').value = 0;
        row.querySelector('.taxable-value').value = 0;
        row.querySelector('.tax-percent').value = 0;
        row.querySelector('.hsn-code').value = '';
        row.querySelector('.model-number').value = '';
        row.querySelector('.lead-time').value = '';
        setUnitDetails(row, 'PCS');
        updateStockDisplay(row, 0);
        recalcRow(row, 'percent');
      }

      function addRow() {
        const row = document.createElement('tr');
        row.innerHTML = `
          <td class="row-no row-number">${tbody.querySelectorAll('tr').length + 1}</td>
          <td class="cell-pad">
            <div class="item-title-wrap">
              <select name="items[${rowIndex}][product_id]" class="form-select product-select mb-2">
                <option value="">Select Product</option>
              </select>
              <input type="hidden" name="items[${rowIndex}][item_name]" class="item-name" value="">
              <div class="stock-badge stock-display">Stock: 0</div>
              <div class="item-meta-grid">
                <div><div class="meta-label">HSN</div><input type="text" name="items[${rowIndex}][hsn_code]" class="form-control hsn-code" placeholder="HSN"></div>
                <div><div class="meta-label">Model No</div><input type="text" name="items[${rowIndex}][model_number]" class="form-control model-number" placeholder="Model No"></div>
                <div><div class="meta-label">Lead Time (Days)</div><input type="text" name="items[${rowIndex}][lead_time]" class="form-control lead-time" placeholder="Ex: 7 days"></div>
              </div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <input type="hidden" name="items[${rowIndex}][unit_name]" class="unit-name" value="PCS">
              <input type="number" step="1" min="1" name="items[${rowIndex}][qty]" class="form-control qty" value="1" required>
              <span class="unit-badge">PCS</span>
            </div>
            <div class="mt-2">
              <small class="text-muted">Price</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][unit_price]" class="form-control unit-price" value="0">
            </div>
          </td>
          <td class="cell-pad">
            <input type="number" step="0.01" min="0" max="99" name="items[${rowIndex}][discount_percent]" class="form-control discount-percent" value="0" placeholder="%">
            <div class="mt-2">
              <small class="text-muted">Discount Amount</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][discount_amount]" class="form-control discount-amount" value="0">
            </div>
            <div class="mt-2">
              <small class="text-muted">Taxable Value</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][taxable_value]" class="form-control taxable-value" value="0">
            </div>
          </td>
          <td class="cell-pad">
            <div class="stack-field">
              <input type="hidden" name="items[${rowIndex}][tax_type]" class="tax-type" value="${currentTaxLabel()}">
              <input type="number" step="0.01" min="0" max="100" name="items[${rowIndex}][tax_percent]" class="form-control tax-percent" value="0" placeholder="Tax %">
              <div class="tax-note">${currentTaxLabel()}: 0.00% | 0.00</div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <span class="amount-prefix">Rs</span>
              <input type="text" class="form-control line-total" value="0.00" readonly>
            </div>
          </td>
          <td class="cell-pad text-center">
            <button type="button" class="action-btn action-btn-remove remove-row" title="Remove"><i class="icon-base ti tabler-trash"></i></button>
          </td>
        `;

        tbody.appendChild(row);
        renderProductOptions(row.querySelector('.product-select'));
        updateStockDisplay(row, 0);
        rowIndex++;
        syncRowFieldNames();
        renumberRows();
        recalcRow(row, 'percent');
      }

      function updateTaxLabelByState() {
        const state = (document.getElementById('customer_state')?.value || '').trim().toUpperCase();
        if (!taxSelect || !state) return;

        taxSelect.value = isTamilNaduState(state) ? 'GST' : 'IGST';
        tbody.querySelectorAll('.tax-type').forEach(input => input.value = taxSelect.value);
        tbody.querySelectorAll('tr').forEach(row => recalcRow(row, 'percent'));
      }

      document.addEventListener('click', function(e) {
        if (e.target.closest('#add-row') || e.target.closest('#add-row-bottom')) {
          e.preventDefault();
          e.stopImmediatePropagation();
          addRow();
          return;
        }

        if (e.target.closest('.remove-row')) {
          e.preventDefault();
          e.stopImmediatePropagation();

          const rows = tbody.querySelectorAll('tr');
          if (rows.length > 1) {
            e.target.closest('tr').remove();
            syncRowFieldNames();
            renumberRows();
            calculateTotals();
          }
        }
      }, true);

      document.addEventListener('change', function(e) {
        if (e.target.classList.contains('product-select')) {
          e.stopImmediatePropagation();
          fillRowFromSelectedProduct(e.target.closest('tr'), e.target.selectedOptions[0]);
          return;
        }

        if (e.target.id === 'tax_label') {
          e.stopImmediatePropagation();
          tbody.querySelectorAll('.tax-type').forEach(input => input.value = e.target.value);
          tbody.querySelectorAll('tr').forEach(row => recalcRow(row, 'percent'));
          return;
        }

        if (e.target.id === 'customer_state') {
          e.stopImmediatePropagation();
          updateTaxLabelByState();
        }
      }, true);

      document.addEventListener('input', function(e) {
        const row = e.target.closest('tr');

        if (!row) {
          if (e.target.id === 'customer_state') {
            e.stopImmediatePropagation();
            updateTaxLabelByState();
          }
          return;
        }

        if (
          e.target.classList.contains('qty') ||
          e.target.classList.contains('unit-price') ||
          e.target.classList.contains('discount-percent') ||
          e.target.classList.contains('tax-percent')
        ) {
          e.stopImmediatePropagation();
          recalcRow(row, 'percent');
          return;
        }

        if (e.target.classList.contains('discount-amount')) {
          e.stopImmediatePropagation();
          recalcRow(row, 'discount_amount');
          return;
        }

        if (e.target.classList.contains('taxable-value')) {
          e.stopImmediatePropagation();
          recalcRow(row, 'taxable');
        }
      }, true);

      document.addEventListener('blur', function(e) {
        const row = e.target.closest('tr');
        if (!row) return;

        if (
          e.target.classList.contains('qty') ||
          e.target.classList.contains('unit-price') ||
          e.target.classList.contains('discount-percent') ||
          e.target.classList.contains('tax-percent')
        ) {
          e.stopImmediatePropagation();
          recalcRow(row, 'percent');
          return;
        }

        if (e.target.classList.contains('discount-amount')) {
          e.stopImmediatePropagation();
          recalcRow(row, 'discount_amount');
          return;
        }

        if (e.target.classList.contains('taxable-value')) {
          e.stopImmediatePropagation();
          recalcRow(row, 'taxable');
        }
      }, true);

      if (branchSelect) {
        branchSelect.addEventListener('change', async function(e) {
          e.stopImmediatePropagation();

          try {
            await loadBranchProducts(this.value);
            tbody.querySelectorAll('tr').forEach(clearRow);
          } catch (error) {
            Swal.fire({
              icon: 'error',
              title: 'Branch products load failed',
              text: error.message || 'Unable to load products for this branch.'
            });
          }
        }, true);
      }

      form.addEventListener('submit', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (isSubmitting || isConfirmingSubmit) {
          Swal.fire({
            icon: 'warning',
            title: 'Already saving',
            text: 'Please wait for the current proforma save to finish.'
          });
          return;
        }

        syncRowFieldNames();

        if (branchSelect && !branchSelect.value) {
          Swal.fire({
            icon: 'warning',
            title: 'Branch required',
            text: 'Please select branch.'
          });
          return;
        }

        tbody.querySelectorAll('tr').forEach(row => {
          const select = row.querySelector('.product-select');
          const option = select?.selectedOptions?.[0];
          if (select?.value && option) {
            fillRowFromSelectedProduct(row, option);
          }
        });

        isConfirmingSubmit = true;

        Swal.fire({
          title: 'Are you sure?',
          text: 'You want to save this proforma invoice.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Yes, save it!',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          customClass: {
            confirmButton: 'btn btn-primary me-2',
            cancelButton: 'btn btn-label-secondary'
          },
          buttonsStyling: false
        }).then((result) => {
          isConfirmingSubmit = false;

          if (result.isConfirmed) {
            isSubmitting = true;
            lockSubmitButtons();
            HTMLFormElement.prototype.submit.call(form);
          }
        });
      }, true);

      fillAllProductSelects();
      tbody.querySelectorAll('tr').forEach(row => {
        const select = row.querySelector('.product-select');
        const option = select?.selectedOptions?.[0];

        if (select && option && select.value) {
          fillRowFromSelectedProduct(row, option);
        } else {
          setUnitDetails(row, row.querySelector('.unit-name')?.value || 'PCS');
          updateStockDisplay(row, 0);
          recalcRow(row, 'percent');
        }
      });

      syncRowFieldNames();
      updateTaxLabelByState();
      calculateTotals();
    });
  </script>
@endsection
