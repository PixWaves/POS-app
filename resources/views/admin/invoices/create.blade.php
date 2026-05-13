@extends('layouts/layoutMaster')

@section('title', 'Create Invoice')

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
      min-width: 1500px;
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

    .col-no {
      width: 60px;
      text-align: center;
    }

    .col-items {
      width: 380px;
    }

    .col-qty {
      width: 190px;
    }

    .col-disc-p {
      width: 140px;
    }

    .col-disc-a {
      width: 150px;
    }

    .col-taxable {
      width: 160px;
    }

    .col-tax {
      width: 150px;
    }

    .col-amount {
      width: 170px;
    }

    .col-action {
      width: 80px;
      text-align: center;
    }

    .cell-pad {
      padding: 12px;
    }

    .row-no {
      font-size: 15px;
      font-weight: 600;
      text-align: center;
      padding-top: 18px;
    }

    .inline-box {
      display: flex;
      gap: 8px;
      align-items: center;
    }

    .unit-badge {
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

    .stack-field {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .tax-note {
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

    .item-meta-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }

    .meta-label,
    .section-title {
      font-size: 13px;
      font-weight: 600;
      color: #5d6278;
      margin-bottom: 6px;
    }

    .highlight-box {
      border: 1px dashed #d9dde3;
      border-radius: 10px;
      padding: 14px;
      background: #fafbff;
    }

    .highlight-box h6 {
      margin-bottom: 12px;
    }

    .paid-box {
      min-width: 220px;
    }

    .paid-box .label {
      font-size: 13px;
      font-weight: 600;
      color: #5d6278;
      margin-bottom: 6px;
    }

    .required-label .star {
      color: #ea5455;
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
    $invoicePrefill = is_array($invoicePrefill ?? null) ? $invoicePrefill : [];
    $prefillValue = fn($key, $default = null) => data_get($invoicePrefill, $key, $default);
    $prefillTaxLabel = old('tax_label', $prefillValue('tax_label', 'IGST'));
    $prefillTaxLabel = $prefillTaxLabel === 'GST' ? 'CGST/SGST' : $prefillTaxLabel;
    $prefillItems = old('items', $prefillValue('items', []));
    $prefillItems = is_array($prefillItems) ? array_values($prefillItems) : [];
    $submissionKey = old('submission_key', (string) \Illuminate\Support\Str::uuid());
  @endphp

  <div class="row invoice-like-table">
    <div class="col-12">
      @include('components.app-alerts')

      <form method="POST" action="{{ route($rolePrefix . '.invoices.store', $routeParams) }}" id="invoiceForm">
        @csrf
        <input type="hidden" name="items_payload" id="items_payload" value="">
        <input type="hidden" name="source_proforma_id" value="{{ old('source_proforma_id', $prefillValue('source_proforma_id')) }}">
        <input type="hidden" name="submission_key" value="{{ $submissionKey }}">

        <div class="card mb-6">
          <div class="card-body p-6 p-md-8">
            <div class="d-flex flex-column flex-xl-row justify-content-between gap-6">
              <div>
                <h4 class="mb-2">Create Tax Invoice</h4>
                <p class="mb-0 text-body-secondary">Branch-wise invoice creation with stock validation.</p>
              </div>

              <div class="row g-4" style="min-width: 420px;">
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
                  <label class="form-label required-label">Invoice Date <span class="star">*</span></label>
                  <input type="date" name="document_date" class="form-control"
                    value="{{ old('document_date', $prefillValue('document_date', now()->format('Y-m-d'))) }}" required>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Due / Expiry Date</label>
                  <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date', $prefillValue('expiry_date')) }}">
                </div>

                <div class="col-md-6">
                  <label class="form-label required-label">Payment Mode <span class="star">*</span></label>
                  <select name="payment_mode" class="form-select" required>
                    <option value="">Select Payment Mode</option>
                    <option value="CASH" {{ old('payment_mode', $prefillValue('payment_mode')) == 'CASH' ? 'selected' : '' }}>CASH</option>
                    <option value="UPI" {{ old('payment_mode', $prefillValue('payment_mode')) == 'UPI' ? 'selected' : '' }}>UPI</option>
                    <option value="CARD" {{ old('payment_mode', $prefillValue('payment_mode')) == 'CARD' ? 'selected' : '' }}>CARD</option>
                    <option value="ONLINE" {{ old('payment_mode', $prefillValue('payment_mode')) == 'ONLINE' ? 'selected' : '' }}>ONLINE</option>
                    <option value="CHEQUE" {{ old('payment_mode', $prefillValue('payment_mode')) == 'CHEQUE' ? 'selected' : '' }}>CHEQUE</option>
                    <option value="CREDIT" {{ old('payment_mode', $prefillValue('payment_mode')) == 'CREDIT' ? 'selected' : '' }}>CREDIT</option>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select">
                    <option value="draft" {{ old('status', $prefillValue('status')) == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="sent" {{ old('status', $prefillValue('status')) == 'sent' ? 'selected' : '' }}>Sent</option>
                    <option value="paid" {{ old('status', $prefillValue('status', 'paid')) == 'paid' ? 'selected' : '' }}>Paid</option>
                  </select>
                </div>
              </div>
            </div>

            <hr class="my-6">

            <div class="row g-6">
              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title">Customer Details</div>
                    <div class="row g-4">
                      <div class="col-md-12">
                        <label class="form-label">Dealer</label>
                        <select name="dealer_id" id="dealer_id" class="form-select">
                          <option value="">Select Dealer</option>
                          @foreach ($dealers as $dealer)
                            <option value="{{ $dealer->id }}"
                              data-name="{{ $dealer->business_name }}"
                              data-email="{{ $dealer->email }}"
                              data-phone="{{ $dealer->phone }}"
                              data-gstin="{{ $dealer->gstin }}"
                              data-state="{{ $dealer->state }}"
                              data-billing="{{ $dealer->billing_address }}"
                              data-shipping="{{ $dealer->shipping_address }}"
                              {{ (string) old('dealer_id', $prefillValue('dealer_id')) === (string) $dealer->id ? 'selected' : '' }}>
                              {{ $dealer->dealer_code }} - {{ $dealer->business_name }}
                            </option>
                          @endforeach
                        </select>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label required-label">Customer Name <span class="star">*</span></label>
                        <input type="text" name="customer_name" class="form-control"
                          value="{{ old('customer_name', $prefillValue('customer_name')) }}" required>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label required-label">Customer Phone <span class="star">*</span></label>
                        <input type="text" name="customer_phone" class="form-control fw-semibold"
                          value="{{ old('customer_phone', $prefillValue('customer_phone')) }}" required>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Customer Email</label>
                        <input type="email" name="customer_email" class="form-control"
                          value="{{ old('customer_email', $prefillValue('customer_email')) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">GSTIN</label>
                        <input type="text" name="customer_gstin" class="form-control fw-semibold"
                          value="{{ old('customer_gstin', $prefillValue('customer_gstin')) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label required-label">State <span class="star">*</span></label>
                        <input type="text" name="customer_state" id="customer_state" class="form-control fw-semibold"
                          value="{{ old('customer_state', $prefillValue('customer_state')) }}" required>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">PAN</label>
                        <input type="text" name="customer_pan" class="form-control" value="{{ old('customer_pan', $prefillValue('customer_pan')) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Tax Type</label>
                        <select name="tax_label" class="form-select" id="tax_label">
                          <option value="IGST" {{ $prefillTaxLabel == 'IGST' ? 'selected' : '' }}>IGST
                          </option>
                          <option value="CGST/SGST" {{ $prefillTaxLabel == 'CGST/SGST' ? 'selected' : '' }}>CGST/SGST
                          </option>
                        </select>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Billing Address</label>
                        <textarea name="billing_address" class="form-control" rows="3">{{ old('billing_address', $prefillValue('billing_address')) }}</textarea>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Shipping Name</label>
                        <input type="text" name="shipping_name" class="form-control"
                          value="{{ old('shipping_name', $prefillValue('shipping_name')) }}">
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Shipping Address</label>
                        <textarea name="shipping_address" class="form-control" rows="3">{{ old('shipping_address', $prefillValue('shipping_address')) }}</textarea>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title">Office Details</div>
                    <div class="row g-4">
                      <div class="col-md-12">
                        <label class="form-label">Office / Company Name</label>
                        <input type="text" class="form-control"
                          value="{{ auth()->user()->business->name ?? 'BUSINESS NAME' }}" readonly>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Overall Tax %</label>
                        <input type="number" step="0.01" min="0" name="overall_tax_percent"
                          class="form-control" value="{{ old('overall_tax_percent', $prefillValue('overall_tax_percent', 0)) }}">
                      </div>

                      <div class="col-md-12">
                        <div class="highlight-box">
                          <h6>Bank Details</h6>
                          <div class="row g-4">
                            <input type="text" name="bank_name" class="form-control mb-2"
                              value="{{ old('bank_name', $prefillValue('bank_name', 'AXIS BANK - CHROMPT RADHA NAGAR')) }}">

                            <input type="text" name="bank_account_name" class="form-control mb-2"
                              value="{{ old('bank_account_name', $prefillValue('bank_account_name', 'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED')) }}">

                            <input type="text" name="bank_account_no" class="form-control mb-2"
                              value="{{ old('bank_account_no', $prefillValue('bank_account_no', '925020009586482')) }}">

                            <input type="text" name="bank_ifsc" class="form-control mb-2"
                              value="{{ old('bank_ifsc', $prefillValue('bank_ifsc', 'UTIB0006049')) }}">

                            <input type="text" name="upi_id" class="form-control"
                              value="{{ old('upi_id', $prefillValue('upi_id', 'mab.037349060490006@axisbank')) }}">

                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="col-md-12">
                      <label class="form-label">Notes</label>
                      <textarea name="notes" class="form-control" rows="3">{{ old('notes', $prefillValue('notes')) }}</textarea>
                    </div>

                    <div class="col-md-12 mt-4">
                      <label class="form-label">Terms & Conditions</label>
                      <textarea name="terms" class="form-control" rows="4">{{ old('terms', $prefillValue('terms')) }}</textarea>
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
          <h5 class="mb-1">Invoice Items</h5>
          <small class="text-body-secondary">Branch-wise products with current stock</small>
        </div>

        <div class="d-flex align-items-center gap-3 flex-wrap">
          <div class="paid-box">
            <div class="label">Initial Paid Amount</div>
            <input type="number" step="0.01" min="0" name="paid_amount" class="form-control"
              value="{{ old('paid_amount', $prefillValue('paid_amount')) }}">
          </div>
          <button type="button" class="add-top-btn" id="add-row" title="Add Item">+</button>
        </div>
      </div>

      <div class="card-body pt-0">
        <div class="table-wrap">
          <table id="items-table">
            <thead>
              <tr>
                <th class="col-no">No</th>
                <th class="col-items">Items</th>
                <th class="col-qty">Qty & Price</th>
                <th class="col-disc-p">Discount %</th>
                <th class="col-disc-a">Discount Amt</th>
                <th class="col-taxable">Taxable</th>
                <th class="col-tax">Tax</th>
                <th class="col-amount">Amount</th>
                <th class="col-action">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td class="row-no row-number">1</td>
                <td class="cell-pad">
                  <select name="items[0][product_id]" class="form-select product-select mb-2">
                    <option value="">Select Product</option>
                  </select>

                  <input type="hidden" name="items[0][item_name]" class="item-name" value="">
                  <div class="stock-badge stock-display">Stock: 0</div>

                  <div class="item-meta-grid mt-2">
                    <div>
                      <div class="meta-label">HSN</div>
                      <input type="text" name="items[0][hsn_code]" class="form-control hsn-code" placeholder="HSN">
                    </div>
                    <div>
                      <div class="meta-label">Model No</div>
                      <input type="text" name="items[0][model_number]" class="form-control model-number"
                        placeholder="Model No">
                    </div>
                  </div>
                </td>

                <td class="cell-pad">
                  <div class="inline-box">
                    <input type="hidden" name="items[0][unit_name]" class="unit-name" value="PCS">
                    <input type="number" step="1" min="1" name="items[0][qty]" class="form-control qty"
                      value="1" required>
                    <span class="unit-badge">PCS</span>
                  </div>
                  <div class="mt-2">
                    <small class="text-muted">Unit Price</small>
                    <input type="number" step="0.01" min="0" name="items[0][unit_price]"
                      class="form-control unit-price" value="0">
                  </div>
                </td>

                <td class="cell-pad">
                  <input type="number" step="0.01" min="0" max="99"
                    name="items[0][discount_percent]" class="form-control discount-percent" value="0">
                </td>

                <td class="cell-pad">
                  <input type="number" step="0.01" min="0" name="items[0][discount_amount]"
                    class="form-control discount-amount" value="0">
                </td>

                <td class="cell-pad">
                  <input type="number" step="0.01" min="0" name="items[0][taxable_value]"
                    class="form-control taxable-value" value="0">
                </td>

                <td class="cell-pad">
                  <div class="stack-field">
                    <input type="hidden" name="items[0][tax_type]" class="tax-type"
                      value="{{ old('tax_label', 'IGST') }}">
                    <input type="number" step="0.01" min="0" max="100" name="items[0][tax_percent]"
                      class="form-control tax-percent" value="0">
                    <div class="tax-note">IGST: 0.00% | 0.00</div>
                  </div>
                </td>

                <td class="cell-pad">
                  <div class="inline-box">
                    <span class="amount-prefix">Rs</span>
                    <input type="text" class="form-control line-total" value="0.00" readonly>
                  </div>
                </td>

                <td class="cell-pad text-center">
                  <button type="button" class="action-btn action-btn-remove remove-row">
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
            <div class="mb-3">
              <label class="form-label">Courier Charge</label>
              <input type="number" step="0.01" min="0" name="courier_charge" id="courier_charge"
                class="form-control" value="{{ old('courier_charge', $prefillValue('courier_charge', 0)) }}">
            </div>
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
                  <th>Courier Charge</th>
                  <td class="text-end"><span id="courier_total">0.00</span></td>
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
      <a href="{{ route($rolePrefix . '.invoices.index', $routeParams) }}" class="btn btn-label-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary">Save Invoice</button>
    </div>
    </form>
  </div>
  </div>
@endsection

@section('page-script')
  <script>
    window.addEventListener('load', function() {
      const form = document.getElementById('invoiceForm');
      const itemsPayloadInput = document.getElementById('items_payload');
      const branchSelect = document.getElementById('branch_id');
      const taxSelect = document.getElementById('tax_label');
      const dealerSelect = document.getElementById('dealer_id');
      const courierInput = document.getElementById('courier_charge');
      const tbody = document.querySelector('#items-table tbody');
      if (!form || !tbody) return;
      const paymentModeSelect = form.querySelector('[name="payment_mode"]');
      const paidAmountInput = form.querySelector('[name="paid_amount"]');

      let rowIndex = tbody.querySelectorAll('tr').length;
      let branchProducts = @json($products ?? []);
      const initialItems = @json($prefillItems);
      const hasInitialItems = Array.isArray(initialItems) && initialItems.length > 0;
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
      const isDealerSale = () => Boolean(dealerSelect?.value);
      const isCreditMode = () => String(paymentModeSelect?.value || '').toUpperCase() === 'CREDIT';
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
      const normalizeInvoiceTaxLabel = label => String(label || '').toUpperCase() === 'GST' ? 'CGST/SGST' : (label || currentTaxLabel());

      function fillCustomerFromDealer(option) {
        if (!option || !option.value) return;

        const nameInput = document.querySelector('[name="customer_name"]');
        const emailInput = document.querySelector('[name="customer_email"]');
        const phoneInput = document.querySelector('[name="customer_phone"]');
        const gstinInput = document.querySelector('[name="customer_gstin"]');
        const stateInput = document.getElementById('customer_state');
        const billingInput = document.querySelector('[name="billing_address"]');
        const shippingInput = document.querySelector('[name="shipping_address"]');

        if (nameInput) nameInput.value = option.dataset.name || nameInput.value;
        if (emailInput) emailInput.value = option.dataset.email || emailInput.value;
        if (phoneInput) phoneInput.value = option.dataset.phone || phoneInput.value;
        if (gstinInput) gstinInput.value = option.dataset.gstin || gstinInput.value;
        if (stateInput) stateInput.value = option.dataset.state || stateInput.value;
        if (billingInput) billingInput.value = option.dataset.billing || billingInput.value;
        if (shippingInput && !shippingInput.value) {
          shippingInput.value = option.dataset.shipping || option.dataset.billing || '';
        }
      }

      function syncRowFieldNames() {
        const fields = {
          '.product-select': 'product_id',
          '.item-name': 'item_name',
          '.hsn-code': 'hsn_code',
          '.model-number': 'model_number',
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
          const unitName = product.unit_name || product.unit?.name || 'PCS';
          html += `
            <option value="${product.id}"
              data-name="${escapeHtml(product.name || '')}"
              data-selling-price="${product.sales_price || product.mrp || 0}"
              data-dealer-price="${product.dealer_price || 0}"
              data-tax="${product.tax_percent || 0}"
              data-hsn="${escapeHtml(product.hsn_sac_code || '')}"
              data-model="${escapeHtml(product.model_no || '')}"
              data-unit="${escapeHtml(unitName)}"
              data-stock="${product.current_stock || 0}"
              ${String(selectedId) === String(product.id) ? 'selected' : ''}>
              ${escapeHtml(product.name || '')} (${product.current_stock || 0})
            </option>
          `;
        });

        select.innerHTML = html;
      }

      function selectedPriceForOption(option) {
        if (!option) return 0;

        const sellingPrice = Number(option.dataset?.sellingPrice || 0);
        const dealerPrice = Number(option.dataset?.dealerPrice || 0);

        if (isDealerSale() && dealerPrice > 0) {
          return dealerPrice;
        }

        return sellingPrice;
      }

      function fillAllProductSelects() {
        tbody.querySelectorAll('.product-select').forEach(select => {
          renderProductOptions(select, select.value || '');
        });
      }

      function stockBadgeClass(stock) {
        const qty = Number(stock || 0);
        if (qty <= 0) return 'stock-badge stock-display out-stock';
        if (qty <= 5) return 'stock-badge stock-display low-stock';
        return 'stock-badge stock-display';
      }

      function updateStockDisplay(row, stock) {
        const badge = row.querySelector('.stock-display');
        if (!badge) return;

        const qty = Number(stock || 0);
        badge.className = stockBadgeClass(qty);
        badge.textContent = `Stock: ${qty}`;
      }

      function setUnitDetails(row, unitName = 'PCS') {
        const resolvedUnit = unitName || 'PCS';
        const unitInput = row.querySelector('.unit-name');
        const unitBadge = row.querySelector('.unit-badge');
        if (unitInput) unitInput.value = resolvedUnit;
        if (unitBadge) unitBadge.textContent = resolvedUnit;
      }

      function setTaxNote(row, taxPercent, taxAmount) {
        const note = row.querySelector('.tax-note');
        if (!note) return;

        if (currentTaxLabel() === 'CGST/SGST') {
          const halfPercent = taxPercent / 2;
          const halfAmount = taxAmount / 2;
          note.innerHTML =
            `CGST: ${money(halfPercent)}% | ${money(halfAmount)}<br>` +
            `SGST: ${money(halfPercent)}% | ${money(halfAmount)}`;
          return;
        }

        note.textContent = `IGST: ${money(taxPercent)}% | ${money(taxAmount)}`;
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
        row.querySelector('.unit-price').value = selectedPriceForOption(option);
        row.querySelector('.tax-percent').value = Number(option?.dataset?.tax || 0);
        row.querySelector('.hsn-code').value = option?.dataset?.hsn || '';
        row.querySelector('.model-number').value = option?.dataset?.model || '';
        setUnitDetails(row, option?.dataset?.unit || 'PCS');
        updateStockDisplay(row, option?.dataset?.stock || 0);
        recalcRow(row, 'percent');
      }

      function applyItemToRow(row, item) {
        const select = row.querySelector('.product-select');
        renderProductOptions(select, item.product_id || '');

        const option = select?.selectedOptions?.[0];
        row.querySelector('.item-name').value = item.item_name || option?.dataset?.name || '';
        row.querySelector('.hsn-code').value = item.hsn_code || option?.dataset?.hsn || '';
        row.querySelector('.model-number').value = item.model_number || option?.dataset?.model || '';
        row.querySelector('.qty').value = item.qty || 1;
        row.querySelector('.unit-price').value = item.unit_price ?? item.rate ?? 0;
        row.querySelector('.discount-percent').value = item.discount_percent ?? 0;
        row.querySelector('.discount-amount').value = item.discount_amount ?? 0;
        row.querySelector('.taxable-value').value = item.taxable_value ?? 0;
        row.querySelector('.tax-type').value = normalizeInvoiceTaxLabel(item.tax_type || item.tax_label);
        row.querySelector('.tax-percent').value = item.tax_percent ?? option?.dataset?.tax ?? 0;

        setUnitDetails(row, item.unit_name || option?.dataset?.unit || 'PCS');
        updateStockDisplay(row, option?.dataset?.stock || 0);
        recalcRow(row, num(item.discount_amount) > 0 ? 'discount_amount' : 'percent');
      }

      function applyInitialItems() {
        if (!hasInitialItems) return;

        while (tbody.querySelectorAll('tr').length < initialItems.length) {
          addRow();
        }

        tbody.querySelectorAll('tr').forEach((row, index) => {
          const item = initialItems[index];
          if (item) {
            applyItemToRow(row, item);
          }
        });

        syncRowFieldNames();
        renumberRows();
        calculateTotals();
      }

      function applyPricingModeToRows() {
        tbody.querySelectorAll('tr').forEach(row => {
          const select = row.querySelector('.product-select');
          const option = select?.selectedOptions?.[0];
          if (select?.value && option) {
            fillRowFromSelectedProduct(row, option);
          }
        });
      }

      function syncPaidAmountMode(forceTotal = false) {
        if (!paidAmountInput) return;

        if (isCreditMode()) {
          paidAmountInput.value = '0.00';
          paidAmountInput.readOnly = true;
          paidAmountInput.classList.add('bg-label-secondary');
          return;
        }

        paidAmountInput.readOnly = false;
        paidAmountInput.classList.remove('bg-label-secondary');

        if (forceTotal || paidAmountInput.value === '') {
          paidAmountInput.value = document.getElementById('grand_total')?.textContent || '0.00';
        }
      }

      function serializeRows() {
        return Array.from(tbody.querySelectorAll('tr')).map(row => ({
          product_id: row.querySelector('.product-select')?.value || null,
          item_name: row.querySelector('.item-name')?.value || '',
          hsn_code: row.querySelector('.hsn-code')?.value || '',
          model_number: row.querySelector('.model-number')?.value || '',
          unit_name: row.querySelector('.unit-name')?.value || 'PCS',
          qty: row.querySelector('.qty')?.value || 1,
          unit_price: row.querySelector('.unit-price')?.value || 0,
          discount_percent: row.querySelector('.discount-percent')?.value || 0,
          discount_amount: (row.dataset.discountAmount ?? row.querySelector('.discount-amount')?.value) || 0,
          taxable_value: (row.dataset.taxableValue ?? row.querySelector('.taxable-value')?.value) || 0,
          tax_type: row.querySelector('.tax-type')?.value || currentTaxLabel(),
          tax_percent: row.querySelector('.tax-percent')?.value || 0,
        })).filter(item => item.product_id || item.item_name);
      }

      async function loadBranchProducts(branchId) {
        if (!branchId) {
          branchProducts = [];
          fillAllProductSelects();
          tbody.querySelectorAll('tr').forEach(row => updateStockDisplay(row, 0));
          return;
        }

        const response = await fetch(
          `{{ route($rolePrefix . '.invoices.branch-products') }}?branch_id=${branchId}`, {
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
          const option = select?.selectedOptions?.[0];
          updateStockDisplay(row, option?.dataset?.stock || 0);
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
        const courierCharge = Math.max(0, num(courierInput?.value));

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

        const rawWithCourier = rawGrandTotal + courierCharge;
        const roundedGrandTotal = Math.round(rawWithCourier);
        const roundOff = roundedGrandTotal - rawWithCourier;

        document.getElementById('subtotal').textContent = money(subtotal);
        document.getElementById('discount_total').textContent = money(discountTotal);
        document.getElementById('taxable_total').textContent = money(taxableTotal);
        document.getElementById('tax_total').textContent = money(taxTotal);
        document.getElementById('courier_total').textContent = money(courierCharge);
        document.getElementById('round_off').textContent = money(roundOff);
        document.getElementById('grand_total').textContent = money(roundedGrandTotal);
        syncPaidAmountMode(false);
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
              <small class="text-muted">Unit Price</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][unit_price]" class="form-control unit-price" value="0">
            </div>
          </td>
          <td class="cell-pad">
            <input type="number" step="0.01" min="0" max="99" name="items[${rowIndex}][discount_percent]" class="form-control discount-percent" value="0" placeholder="%">
          </td>
          <td class="cell-pad">
            <input type="number" step="0.01" min="0" name="items[${rowIndex}][discount_amount]" class="form-control discount-amount" value="0">
          </td>
          <td class="cell-pad">
            <input type="number" step="0.01" min="0" name="items[${rowIndex}][taxable_value]" class="form-control taxable-value" value="0">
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

        taxSelect.value = isTamilNaduState(state) ? 'CGST/SGST' : 'IGST';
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

        if (e.target.id === 'dealer_id') {
          e.stopImmediatePropagation();
          fillCustomerFromDealer(e.target.selectedOptions[0]);
          updateTaxLabelByState();
          applyPricingModeToRows();
          if (e.target.value && !paymentModeSelect?.value) {
            paymentModeSelect.value = 'CREDIT';
          }
          syncPaidAmountMode(false);
          return;
        }

        if (e.target.id === 'customer_state') {
          e.stopImmediatePropagation();
          updateTaxLabelByState();
          return;
        }

        if (e.target.name === 'payment_mode') {
          e.stopImmediatePropagation();
          syncPaidAmountMode(true);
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
          return;
        }

        if (e.target.id === 'courier_charge') {
          e.stopImmediatePropagation();
          calculateTotals();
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

      courierInput?.addEventListener('blur', function() {
        this.value = money(this.value || 0);
        calculateTotals();
      });

      form.addEventListener('submit', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (isSubmitting || isConfirmingSubmit) {
          Swal.fire({
            icon: 'warning',
            title: 'Already saving',
            text: 'Please wait for the current invoice save to finish.'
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

        let stockError = null;
        tbody.querySelectorAll('tr').forEach((row, index) => {
          const select = row.querySelector('.product-select');
          const qty = Number(row.querySelector('.qty')?.value || 0);
          const stock = Number(select?.selectedOptions?.[0]?.dataset?.stock || 0);
          const productName = select?.selectedOptions?.[0]?.dataset?.name || `Row ${index + 1}`;

          if (select?.value && qty > stock) {
            stockError = `${productName} stock only ${stock}. Entered qty ${qty}.`;
          }
        });

        if (stockError) {
          Swal.fire({
            icon: 'error',
            title: 'Insufficient stock',
            text: stockError
          });
          return;
        }

        if (itemsPayloadInput) {
          itemsPayloadInput.value = JSON.stringify(serializeRows());
        }

        if (isCreditMode() && paidAmountInput) {
          paidAmountInput.value = '0.00';
        }

        isConfirmingSubmit = true;

        Swal.fire({
          title: 'Are you sure?',
          text: 'You want to save this invoice.',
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

            if (itemsPayloadInput) {
              itemsPayloadInput.value = JSON.stringify(serializeRows());
            }
            HTMLFormElement.prototype.submit.call(form);
          }
        });
      }, true);

      fillAllProductSelects();

      if (hasInitialItems) {
        applyInitialItems();
      } else {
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
      }

      syncRowFieldNames();
      if (dealerSelect?.selectedOptions?.[0]?.value) {
        fillCustomerFromDealer(dealerSelect.selectedOptions[0]);
      }
      updateTaxLabelByState();
      calculateTotals();
      syncPaidAmountMode(!paidAmountInput?.value);
    });
  </script>
@endsection
