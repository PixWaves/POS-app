@extends('layouts/layoutMaster')

@section('title', 'Edit Proforma Invoice')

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
      min-width: 1580px;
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
      width: 330px;
    }

    .invoice-like-table .col-stock {
      width: 130px;
      text-align: center;
    }

    .invoice-like-table .col-lead {
      width: 170px;
    }

    .invoice-like-table .col-qty {
      width: 200px;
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

    .stock-box {
      display: inline-block;
      min-width: 90px;
      padding: 8px 10px;
      border-radius: 8px;
      background: #fff5f5;
      color: #d63384;
      font-weight: 700;
      text-align: center;
      border: 1px solid #f1c6d7;
    }

    .required-label .star {
      color: #ea5455;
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
    $proformaRouteParams = array_merge($routeParams, ['proformaInvoice' => $proformaInvoice->id]);

    $items = old(
        'items',
        $proformaInvoice->items
            ->map(function ($item) {
                return [
                    'product_id' => $item->product_id,
                    'item_name' => $item->item_name,
                    'hsn_code' => $item->hsn_code,
                    'model_number' => $item->model_number,
                    'lead_time' => $item->lead_time,
                    'qty' => (int) $item->qty,
                    'unit_price' => $item->unit_price,
                    'discount_percent' => $item->discount_percent,
                    'tax_percent' => $item->tax_percent,
                    'tax_type' => $item->tax_type,
                    'taxable_value' =>
                        $item->taxable_value ?? $item->qty * $item->unit_price - ($item->discount_amount ?? 0),
                    'current_stock' => optional($item->product)->current_stock ?? 0,
                ];
            })
            ->toArray(),
    );
  @endphp

  <div class="row invoice-like-table">
    <div class="col-12">
      @include('components.app-alerts')

      <form method="POST" action="{{ route($rolePrefix . '.proforma.update', $proformaRouteParams) }}" id="proformaForm">
        @csrf
        @method('PUT')

        <div class="card mb-6">
          <div class="card-body p-6 p-md-8">
            <div class="d-flex flex-column flex-xl-row justify-content-between gap-6">
              <div>
                <h4 class="mb-2">Edit Proforma Invoice</h4>
                <p class="mb-0 text-body-secondary">Update and save this branch-wise proforma invoice. Stock will not
                  reduce.</p>
              </div>

              <div class="row g-4" style="min-width: 420px;">
                <div class="col-md-6">
                  <label class="form-label">Document No</label>
                  <input type="text" class="form-control" value="{{ $proformaInvoice->document_no }}" readonly>
                </div>

                <div class="col-md-6">
                  <label class="form-label required-label">Branch <span class="star">*</span></label>
                  <select name="branch_id" id="branch_id" class="form-select" required>
                    <option value="">Select Branch</option>
                    @foreach ($branches ?? collect() as $branch)
                      <option value="{{ $branch->id }}" @selected((string) old('branch_id', $selectedBranchId ?? $proformaInvoice->branch_id) === (string) $branch->id)>
                        {{ $branch->name }}
                      </option>
                    @endforeach
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label required-label">Document Date <span class="star">*</span></label>
                  <input type="date" name="document_date" class="form-control"
                    value="{{ old('document_date', optional($proformaInvoice->document_date)->format ? $proformaInvoice->document_date->format('Y-m-d') : \Carbon\Carbon::parse($proformaInvoice->document_date)->format('Y-m-d')) }}"
                    required>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Expiry Date</label>
                  <input type="date" name="expiry_date" class="form-control"
                    value="{{ old('expiry_date', $proformaInvoice->expiry_date ? \Carbon\Carbon::parse($proformaInvoice->expiry_date)->format('Y-m-d') : '') }}">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select">
                    @php $currentStatus = old('status', $proformaInvoice->status ?? 'draft'); @endphp
                    <option value="draft" {{ $currentStatus == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="sent" {{ $currentStatus == 'sent' ? 'selected' : '' }}>Sent</option>
                    <option value="accepted" {{ $currentStatus == 'accepted' ? 'selected' : '' }}>Accepted</option>
                    <option value="rejected" {{ $currentStatus == 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="expired" {{ $currentStatus == 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="converted" {{ $currentStatus == 'converted' ? 'selected' : '' }}>Converted</option>
                  </select>
                </div>
              </div>
            </div>

            <hr class="my-6">

            <div class="row g-6">
              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title mb-4 fw-semibold">Customer Details</div>
                    <input type="hidden" name="customer_id"
                      value="{{ old('customer_id', $proformaInvoice->customer_id) }}">

                    <div class="row g-4">
                      <div class="col-md-12">
                        <label class="form-label required-label">Customer Name <span class="star">*</span></label>
                        <input type="text" name="customer_name" class="form-control"
                          value="{{ old('customer_name', $proformaInvoice->customer_name) }}" required>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Customer Phone</label>
                        <input type="text" name="customer_phone" class="form-control"
                          value="{{ old('customer_phone', $proformaInvoice->customer_phone) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Customer Email</label>
                        <input type="email" name="customer_email" class="form-control"
                          value="{{ old('customer_email', $proformaInvoice->customer_email) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">GSTIN</label>
                        <input type="text" name="customer_gstin" class="form-control"
                          value="{{ old('customer_gstin', $proformaInvoice->customer_gstin) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">State</label>
                        <input type="text" name="customer_state" id="customer_state" class="form-control"
                          value="{{ old('customer_state', $proformaInvoice->customer_state) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Tax Type</label>
                        <select name="tax_label" class="form-select" id="tax_label">
                          <option value="IGST" @selected(old('tax_label', $proformaInvoice->tax_label ?? 'IGST') === 'IGST')>IGST</option>
                          <option value="GST" @selected(old('tax_label', $proformaInvoice->tax_label ?? 'IGST') === 'GST')>GST</option>
                        </select>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">PAN</label>
                        <input type="text" name="customer_pan" class="form-control"
                          value="{{ old('customer_pan', $proformaInvoice->customer_pan) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Shipping Name</label>
                        <input type="text" name="shipping_name" class="form-control"
                          value="{{ old('shipping_name', $proformaInvoice->shipping_name) }}">
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Billing Address</label>
                        <textarea name="billing_address" class="form-control" rows="3">{{ old('billing_address', $proformaInvoice->billing_address) }}</textarea>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Shipping Address</label>
                        <textarea name="shipping_address" class="form-control" rows="3">{{ old('shipping_address', $proformaInvoice->shipping_address) }}</textarea>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title mb-4 fw-semibold">Office Details</div>

                    <div class="row g-4">
                      <div class="col-md-12">
                        <label class="form-label">Office / Company Name</label>
                        <input type="text" class="form-control"
                          value="NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED" readonly>
                      </div>

                      <div class="col-md-6">
                        <label>Bank Name</label>
                        <input type="text" name="bank_name" class="form-control"
                          value="{{ old('bank_name', $proformaInvoice->bank_name) }}">
                      </div>

                      <div class="col-md-6">
                        <label>Account Name</label>
                        <input type="text" name="bank_account_name" class="form-control"
                          value="{{ old('bank_account_name', $proformaInvoice->bank_account_name) }}">
                      </div>

                      <div class="col-md-6">
                        <label>Account No</label>
                        <input type="text" name="bank_account_no" class="form-control"
                          value="{{ old('bank_account_no', $proformaInvoice->bank_account_no) }}">
                      </div>

                      <div class="col-md-6">
                        <label>IFSC</label>
                        <input type="text" name="bank_ifsc" class="form-control"
                          value="{{ old('bank_ifsc', $proformaInvoice->bank_ifsc) }}">
                      </div>

                      <div class="col-md-12">
                        <label>UPI ID</label>
                        <input type="text" name="upi_id" class="form-control"
                          value="{{ old('upi_id', $proformaInvoice->upi_id) }}">
                      </div>

                      <div class="col-md-12">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $proformaInvoice->notes) }}</textarea>
                      </div>

                      <div class="col-md-12">
                        <label>Terms & Conditions</label>
                        <textarea name="terms" class="form-control" rows="4">{{ old('terms', $proformaInvoice->terms) }}</textarea>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
              <h5 class="mb-1">Proforma Items</h5>
              <small class="text-body-secondary">Edit item rows, current stock view, and lead time. Stock will not
                reduce.</small>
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
                    <th class="col-stock">Current Stock</th>
                    <th class="col-lead">Lead Time</th>
                    <th class="col-qty">Qty &amp; Price (₹)</th>
                    <th class="col-discount">Discount % &amp; Taxable Value</th>
                    <th class="col-tax">Tax</th>
                    <th class="col-amount">Amount (₹)</th>
                    <th class="col-action text-center">Action</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($items as $i => $item)
                    <tr>
                      <td class="row-no row-number">{{ $loop->iteration }}</td>

                      <td class="cell-pad">
                        <div class="item-title-wrap">
                          <select name="items[{{ $i }}][product_id]"
                            class="form-select product-select mb-2">
                            <option value="">Select Product</option>
                            @foreach ($products ?? collect() as $product)
                              <option value="{{ $product->id }}" data-name="{{ $product->name }}"
                                data-price="{{ $product->sales_price ?? 0 }}"
                                data-tax="{{ $product->tax_percent ?? 0 }}"
                                data-hsn="{{ $product->hsn_sac_code ?? '' }}"
                                data-model="{{ $product->model_no ?? '' }}"
                                data-stock="{{ $product->current_stock ?? 0 }}"
                                {{ (string) ($item['product_id'] ?? '') === (string) $product->id ? 'selected' : '' }}>
                                {{ $product->name }}
                              </option>
                            @endforeach
                          </select>

                          <input type="hidden" name="items[{{ $i }}][item_name]" class="item-name"
                            value="{{ $item['item_name'] ?? '' }}">

                          <div class="item-meta-grid">
                            <div class="mb-2">
                              <div class="meta-label">HSN</div>
                              <input type="text" name="items[{{ $i }}][hsn_code]"
                                class="form-control hsn-code" value="{{ $item['hsn_code'] ?? '' }}" placeholder="HSN">
                            </div>
                            <div>
                              <div class="meta-label">Model No</div>
                              <input type="text" name="items[{{ $i }}][model_number]"
                                class="form-control model-number" value="{{ $item['model_number'] ?? '' }}"
                                placeholder="Model No">
                            </div>
                          </div>
                        </div>
                      </td>

                      <td class="cell-pad text-center">
                        <div class="stock-box stock-display">{{ round($item['current_stock'] ?? 0) }}</div>
                      </td>

                      <td class="cell-pad">
                        <input type="text" name="items[{{ $i }}][lead_time]"
                          class="form-control lead-time" value="{{ $item['lead_time'] ?? '' }}"
                          placeholder="Ex: 2 days / Ready stock / 1 week">
                      </td>

                      <td class="cell-pad">
                        <div class="inline-box">
                          <input type="number" step="1" min="1" name="items[{{ $i }}][qty]"
                            class="form-control qty" value="{{ (int) ($item['qty'] ?? 1) }}" required>
                          <span class="unit-badge">PCS</span>
                        </div>
                        <div class="mt-2">
                          <small class="text-muted">(₹) Price</small>
                          <input type="number" step="0.01" min="0"
                            name="items[{{ $i }}][unit_price]" class="form-control unit-price"
                            value="{{ $item['unit_price'] ?? 0 }}">
                        </div>
                      </td>

                      <td class="cell-pad">
                        <input type="number" step="1" min="0" max="99"
                          name="items[{{ $i }}][discount_percent]" class="form-control discount-percent"
                          value="{{ (int) ($item['discount_percent'] ?? 0) }}" placeholder="%">
                        <div class="mt-2">
                          <small class="text-muted">Taxable Value</small>
                          <input type="number" step="1" min="0"
                            name="items[{{ $i }}][taxable_value]" class="form-control taxable-value"
                            value="{{ round($item['taxable_value'] ?? 0) }}">
                        </div>
                      </td>

                      <td class="cell-pad">
                        <div class="stack-field">
                          <input type="hidden" name="items[{{ $i }}][tax_type]" class="tax-type"
                            value="{{ $item['tax_type'] ?? ($proformaInvoice->tax_label ?? 'IGST') }}">
                          <input type="number" step="1" min="0" max="100"
                            name="items[{{ $i }}][tax_percent]" class="form-control tax-percent"
                            value="{{ (int) ($item['tax_percent'] ?? 0) }}" placeholder="Tax %">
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
                  @endforeach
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
          <a href="{{ route($rolePrefix . '.proforma.show', $proformaRouteParams) }}"
            class="btn btn-label-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Update Proforma Invoice</button>
        </div>
      </form>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      let rowIndex = {{ count($items) }};
      const form = document.getElementById('proformaForm');
      const branchSelect = document.getElementById('branch_id');
      const taxSelect = document.getElementById('tax_label');
      const customerStateInput = document.getElementById('customer_state');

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
        return taxSelect?.value || 'IGST';
      }

      function isTamilNaduState(state) {
        const value = String(state || '').trim().toUpperCase().replace(/\s+/g, ' ');
        return value === 'TN' || value === 'TAMILNADU' || value.includes('TAMIL NADU');
      }

      function syncTaxTypeInputs() {
        document.querySelectorAll('#items-table tbody .tax-type').forEach(input => {
          input.value = currentTaxLabel();
        });
      }

      function updateTaxLabelByState() {
        if (!taxSelect) return;

        const state = customerStateInput?.value || '';
        if (state.trim() !== '') {
          taxSelect.value = isTamilNaduState(state) ? 'GST' : 'IGST';
        }

        syncTaxTypeInputs();
        document.querySelectorAll('#items-table tbody tr').forEach(row => recalcRow(row, 'discount'));
      }

      function setTaxNote(row, taxPercent, taxAmount) {
        const note = row.querySelector('.tax-note');
        if (!note) return;

        note.innerHTML = `${currentTaxLabel()}: ${intFmt(taxPercent)}% | <span class="tax-amount-display">${intFmt(taxAmount)}</span>`;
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
        let discPercent = clamp(num(row.querySelector('.discount-percent')?.value || 0), 0, 99);
        const discountAmount = amount * discPercent / 100;
        let taxableValue = clamp(amount - discountAmount, 0);
        const taxPercent = num(row.querySelector('.tax-percent')?.value || 0);
        const taxAmount = taxableValue * taxPercent / 100;
        const lineTotal = taxableValue + taxAmount;

        row.querySelector('.discount-percent').value = intFmt(discPercent);
        row.querySelector('.taxable-value').value = intFmt(taxableValue);
        row.querySelector('.tax-percent').value = intFmt(taxPercent);
        setTaxNote(row, taxPercent, taxAmount);
        row.querySelector('.line-total').value = fmt(lineTotal);
      }

      function syncRowFromTaxable(row) {
        const qty = parseInt(row.querySelector('.qty')?.value || 0, 10) || 0;
        const rate = num(row.querySelector('.unit-price')?.value || 0);
        const amount = qty * rate;
        let taxableValue = clamp(num(row.querySelector('.taxable-value')?.value || 0), 0);
        let discPercent = 0;

        if (amount > 0) {
          discPercent = ((amount - taxableValue) / amount) * 100;
        }

        discPercent = clamp(discPercent, 0, 99);

        const finalTaxable = amount - (amount * discPercent / 100);
        const taxPercent = num(row.querySelector('.tax-percent')?.value || 0);
        const taxAmount = finalTaxable * taxPercent / 100;
        const lineTotal = finalTaxable + taxAmount;

        row.querySelector('.discount-percent').value = intFmt(discPercent);
        row.querySelector('.taxable-value').value = intFmt(finalTaxable);
        row.querySelector('.tax-percent').value = intFmt(taxPercent);
        setTaxNote(row, taxPercent, taxAmount);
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

          subtotal += amount;
          discountTotal += discountAmount;
          taxableTotal += taxableValue;
          taxTotal += taxAmount;
          grandTotal += taxableValue + taxAmount;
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
                @foreach ($products ?? collect() as $product)
                  <option value="{{ $product->id }}"
                    data-name="{{ $product->name }}"
                    data-price="{{ $product->sales_price ?? 0 }}"
                    data-tax="{{ $product->tax_percent ?? 0 }}"
                    data-hsn="{{ $product->hsn_sac_code ?? '' }}"
                    data-model="{{ $product->model_no ?? '' }}"
                    data-stock="{{ $product->current_stock ?? 0 }}">
                    {{ $product->name }}
                  </option>
                @endforeach
              </select>

              <input type="hidden" name="items[${rowIndex}][item_name]" class="item-name" value="">

              <div class="item-meta-grid">
                <div class="mb-2">
                  <div class="meta-label">HSN</div>
                  <input type="text" name="items[${rowIndex}][hsn_code]" class="form-control hsn-code" placeholder="HSN">
                </div>
                <div>
                  <div class="meta-label">Model No</div>
                  <input type="text" name="items[${rowIndex}][model_number]" class="form-control model-number" placeholder="Model No">
                </div>
              </div>
            </div>
          </td>

          <td class="cell-pad text-center">
            <div class="stock-box stock-display">0</div>
          </td>

          <td class="cell-pad">
            <input type="text" name="items[${rowIndex}][lead_time]" class="form-control lead-time" placeholder="Ex: 2 days / Ready stock / 1 week">
          </td>

          <td class="cell-pad">
            <div class="inline-box">
              <input type="number" step="1" min="1" name="items[${rowIndex}][qty]" class="form-control qty" value="1" required>
              <span class="unit-badge">PCS</span>
            </div>
            <div class="mt-2">
              <small class="text-muted">(₹) Price</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][unit_price]" class="form-control unit-price" value="0">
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
        calculateTotals();
      }

      document.getElementById('add-row').addEventListener('click', addRow);
      document.getElementById('add-row-bottom').addEventListener('click', addRow);

      if (branchSelect) {
        branchSelect.addEventListener('change', function() {
          const branchId = this.value || '';
          const url = new URL(window.location.href);
          if (branchId) url.searchParams.set('branch', branchId);
          else url.searchParams.delete('branch');
          window.location.href = url.toString();
        });
      }

      document.addEventListener('change', function(e) {
        if (e.target.classList.contains('product-select')) {
          const row = e.target.closest('tr');
          const opt = e.target.selectedOptions[0];
          row.querySelector('.item-name').value = (opt.dataset.name || '').toUpperCase();
          row.querySelector('.unit-price').value = fmt(opt.dataset.price || 0);
          row.querySelector('.tax-percent').value = intFmt(opt.dataset.tax || 0);
          row.querySelector('.hsn-code').value = opt.dataset.hsn || '';
          row.querySelector('.model-number').value = opt.dataset.model || '';
          row.querySelector('.stock-display').textContent = intFmt(opt.dataset.stock || 0);
          recalcRow(row, 'discount');
        }

        if (e.target.id === 'tax_label') {
          syncTaxTypeInputs();
          document.querySelectorAll('#items-table tbody tr').forEach(row => recalcRow(row, 'discount'));
        }

        if (e.target.id === 'customer_state') {
          updateTaxLabelByState();
        }
      });

      document.addEventListener('input', function(e) {
        const row = e.target.closest('tr');
        if (!row) {
          if (e.target.id === 'customer_state') {
            updateTaxLabelByState();
          }

          return;
        }

        if (e.target.classList.contains('item-name')) {
          e.target.value = e.target.value.toUpperCase();
        }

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
          title: 'Update proforma invoice?',
          text: 'All edited values will be saved. Stock will not reduce.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Yes, update it!',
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

      document.querySelectorAll('#items-table tbody tr').forEach(row => {
        const itemName = row.querySelector('.item-name');
        if (itemName) itemName.value = (itemName.value || '').toUpperCase();
        recalcRow(row, 'discount');
      });
      updateTaxLabelByState();
    });
  </script>
@endsection
