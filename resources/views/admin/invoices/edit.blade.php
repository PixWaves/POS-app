@extends('layouts/layoutMaster')

@section('title', 'Edit Invoice')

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
      width: 360px;
    }

    .col-qty {
      width: 180px;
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
    $invoiceRouteParams = array_merge($routeParams, ['invoice' => $invoice->id]);

    $oldItems = old('items');
    $invoiceItems =
        $oldItems ??
        $invoice->items
            ->map(function ($item) {
                $amount = (int) ($item->amount ?? (int) $item->qty * (int) $item->unit_price);
                $discountAmount = (int) ($item->discount_amount ?? 0);
                $discountPercent = (float) ($item->discount_percent ?? 0);
                $taxableValue = max(0, $amount - $discountAmount);

                return [
                    'product_id' => $item->product_id,
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'hsn_code' => $item->hsn_code,
                    'model_number' => $item->model_number,
                    'qty' => (int) $item->qty,
                    'unit_name' => $item->unit_name,
                    'unit_price' => (int) ($item->unit_price ?? ($item->rate ?? 0)),
                    'discount_percent' => (int) $discountPercent,
                    'discount_amount' => $discountAmount,
                    'taxable_value' => $taxableValue,
                    'tax_type' => $item->tax_type ?? 'IGST',
                    'tax_percent' => (int) ($item->tax_percent ?? 0),
                ];
            })
            ->toArray();

    if (empty($invoiceItems)) {
        $invoiceItems = [
            [
                'product_id' => '',
                'item_name' => '',
                'description' => '',
                'hsn_code' => '',
                'model_number' => '',
                'qty' => 1,
                'unit_name' => '',
                'unit_price' => 0,
                'discount_percent' => 0,
                'discount_amount' => 0,
                'taxable_value' => 0,
                'tax_type' => old('tax_label', $invoice->tax_label ?? 'IGST'),
                'tax_percent' => 0,
            ],
        ];
    }
  @endphp

  <div class="row invoice-like-table">
    <div class="col-12">
      @include('components.app-alerts')

      <form method="POST" action="{{ route($rolePrefix . '.invoices.update', $invoiceRouteParams) }}" id="invoiceForm">
        @csrf
        @method('PUT')

        <div class="card mb-6">
          <div class="card-body p-6 p-md-8">
            <div class="d-flex flex-column flex-xl-row justify-content-between gap-6">
              <div>
                <h4 class="mb-2">Edit Tax Invoice</h4>
                <p class="mb-0 text-body-secondary">Invoice No: <strong>{{ $invoice->document_no }}</strong></p>
              </div>

              <div class="row g-4" style="min-width: 420px;">
                <div class="col-md-6">
                  <label class="form-label required-label">Branch <span class="star">*</span></label>
                  <select name="branch_id" class="form-select" required>
                    <option value="">Select Branch</option>
                    @foreach ($branches as $branch)
                      <option value="{{ $branch->id }}"
                        {{ (string) old('branch_id', $selectedBranchId) === (string) $branch->id ? 'selected' : '' }}>
                        {{ $branch->name }}
                      </option>
                    @endforeach
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label required-label">Invoice Date <span class="star">*</span></label>
                  <input type="date" name="document_date" class="form-control"
                    value="{{ old('document_date', \Illuminate\Support\Carbon::parse($invoice->document_date)->format('Y-m-d')) }}"
                    required>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Due / Expiry Date</label>
                  <input type="date" name="expiry_date" class="form-control"
                    value="{{ old('expiry_date', $invoice->expiry_date ? \Illuminate\Support\Carbon::parse($invoice->expiry_date)->format('Y-m-d') : '') }}">
                </div>

                <div class="col-md-6">
                  <label class="form-label required-label">Payment Mode <span class="star">*</span></label>
                  <select name="payment_mode" class="form-select" required>
                    <option value="">Select Payment Mode</option>
                    <option value="CASH" {{ old('payment_mode', $invoice->payment_mode) == 'CASH' ? 'selected' : '' }}>
                      CASH</option>
                    <option value="UPI" {{ old('payment_mode', $invoice->payment_mode) == 'UPI' ? 'selected' : '' }}>
                      UPI</option>
                    <option value="CARD" {{ old('payment_mode', $invoice->payment_mode) == 'CARD' ? 'selected' : '' }}>
                      CARD</option>
                    <option value="ONLINE"
                      {{ old('payment_mode', $invoice->payment_mode) == 'ONLINE' ? 'selected' : '' }}>ONLINE</option>
                    <option value="CHEQUE"
                      {{ old('payment_mode', $invoice->payment_mode) == 'CHEQUE' ? 'selected' : '' }}>CHEQUE</option>
                    <option value="CREDIT"
                      {{ old('payment_mode', $invoice->payment_mode) == 'CREDIT' ? 'selected' : '' }}>CREDIT</option>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select">
                    <option value="draft" {{ old('status', $invoice->status) == 'draft' ? 'selected' : '' }}>Draft
                    </option>
                    <option value="sent" {{ old('status', $invoice->status) == 'sent' ? 'selected' : '' }}>Sent
                    </option>
                    <option value="paid" {{ old('status', $invoice->status) == 'paid' ? 'selected' : '' }}>Paid
                    </option>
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
                              {{ (string) old('dealer_id', $invoice->dealer_id) === (string) $dealer->id ? 'selected' : '' }}>
                              {{ $dealer->dealer_code }} - {{ $dealer->business_name }}
                            </option>
                          @endforeach
                        </select>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label required-label">Customer Name <span class="star">*</span></label>
                        <input type="text" name="customer_name" class="form-control"
                          value="{{ old('customer_name', $invoice->customer_name) }}" required>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label required-label">Customer Phone <span class="star">*</span></label>
                        <input type="text" name="customer_phone" class="form-control fw-semibold"
                          value="{{ old('customer_phone', $invoice->customer_phone) }}" required>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Customer Email</label>
                        <input type="email" name="customer_email" class="form-control"
                          value="{{ old('customer_email', $invoice->customer_email) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">GSTIN</label>
                        <input type="text" name="customer_gstin" class="form-control fw-semibold"
                          value="{{ old('customer_gstin', $invoice->customer_gstin) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label required-label">State <span class="star">*</span></label>
                        <input type="text" name="customer_state" id="customer_state" class="form-control fw-semibold"
                          value="{{ old('customer_state', $invoice->customer_state) }}" required>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">PAN</label>
                        <input type="text" name="customer_pan" class="form-control"
                          value="{{ old('customer_pan', $invoice->customer_pan) }}">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Tax Type</label>
                        <select name="tax_label" class="form-select" id="tax_label">
                          <option value="IGST"
                            {{ old('tax_label', $invoice->tax_label) == 'IGST' ? 'selected' : '' }}>IGST</option>
                          <option value="CGST/SGST"
                            {{ old('tax_label', $invoice->tax_label) == 'CGST/SGST' ? 'selected' : '' }}>CGST/SGST
                          </option>
                        </select>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Billing Address</label>
                        <textarea name="billing_address" class="form-control" rows="3">{{ old('billing_address', $invoice->billing_address) }}</textarea>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Shipping Name</label>
                        <input type="text" name="shipping_name" class="form-control"
                          value="{{ old('shipping_name', $invoice->shipping_name) }}">
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Shipping Address</label>
                        <textarea name="shipping_address" class="form-control" rows="3">{{ old('shipping_address', $invoice->shipping_address) }}</textarea>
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
                        <input type="number" step="1" min="0" name="overall_tax_percent"
                          class="form-control"
                          value="{{ old('overall_tax_percent', (int) ($invoice->overall_tax_percent ?? 0)) }}">
                      </div>

                      <div class="col-md-12">
                        <div class="highlight-box">
                          <h6>Bank Details</h6>
                          <div class="row g-4">
                            <div class="col-md-12">
                              <label class="form-label">Bank Name</label>
                              <input type="text" name="bank_name" class="form-control"
                                value="{{ old('bank_name', $invoice->bank_name) }}">
                            </div>

                            <div class="col-md-12">
                              <label class="form-label">Account Name</label>
                              <input type="text" name="bank_account_name" class="form-control"
                                value="{{ old('bank_account_name', $invoice->bank_account_name) }}">
                            </div>

                            <div class="col-md-6">
                              <label class="form-label">Account No</label>
                              <input type="text" name="bank_account_no" class="form-control"
                                value="{{ old('bank_account_no', $invoice->bank_account_no) }}">
                            </div>

                            <div class="col-md-6">
                              <label class="form-label">IFSC</label>
                              <input type="text" name="bank_ifsc" class="form-control"
                                value="{{ old('bank_ifsc', $invoice->bank_ifsc) }}">
                            </div>

                            <div class="col-md-12">
                              <label class="form-label">UPI ID</label>
                              <input type="text" name="upi_id" class="form-control"
                                value="{{ old('upi_id', $invoice->upi_id) }}">
                            </div>
                          </div>
                        </div>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $invoice->notes) }}</textarea>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Terms & Conditions</label>
                        <textarea name="terms" class="form-control" rows="4">{{ old('terms', $invoice->terms) }}</textarea>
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
              <small class="text-body-secondary">Integer rate, discount amount, taxable value and round off</small>
            </div>

            <div class="d-flex align-items-center gap-3 flex-wrap">
              <div class="paid-box">
                <div class="label">Initial Paid Amount</div>
                <input type="number" step="1" min="0" name="paid_amount" class="form-control"
                  value="{{ old('paid_amount', (int) ($invoice->paid_amount ?? 0)) }}">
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
                  @foreach ($invoiceItems as $index => $item)
                    @php
                      $selectedProduct = $products->firstWhere('id', $item['product_id'] ?? null);
                      $rowTaxType = $item['tax_type'] ?? old('tax_label', $invoice->tax_label ?? 'IGST');
                    @endphp
                    <tr>
                      <td class="row-no row-number">{{ $loop->iteration }}</td>

                      <td class="cell-pad">
                        <select name="items[{{ $index }}][product_id]" class="form-select product-select mb-2">
                          <option value="">Select Product</option>
                          @foreach ($products as $product)
                            <option value="{{ $product->id }}" data-name="{{ $product->name }}"
                              data-selling-price="{{ (int) ($product->mrp ?? $product->sales_price ?? 0) }}"
                              data-dealer-price="{{ (int) ($product->dealer_price ?? 0) }}"
                              data-tax="{{ (int) ($product->tax_percent ?? 0) }}"
                              data-hsn="{{ $product->hsn_sac_code ?? '' }}"
                              data-model="{{ $product->model_no ?? '' }}"
                              {{ (string) old("items.$index.product_id", $item['product_id'] ?? '') === (string) $product->id ? 'selected' : '' }}>
                              {{ $product->name }}
                            </option>
                          @endforeach
                        </select>

                        <input type="hidden" name="items[{{ $index }}][item_name]" class="item-name"
                          value="{{ old("items.$index.item_name", $item['item_name'] ?? ($selectedProduct->name ?? '')) }}">

                        <div class="item-meta-grid">
                          <div>
                            <div class="meta-label">HSN</div>
                            <input type="text" name="items[{{ $index }}][hsn_code]"
                              class="form-control hsn-code"
                              value="{{ old("items.$index.hsn_code", $item['hsn_code'] ?? ($selectedProduct->hsn_sac_code ?? '')) }}"
                              placeholder="HSN">
                          </div>
                          <div>
                            <div class="meta-label">Model No</div>
                            <input type="text" name="items[{{ $index }}][model_number]"
                              class="form-control model-number"
                              value="{{ old("items.$index.model_number", $item['model_number'] ?? ($selectedProduct->model_no ?? '')) }}"
                              placeholder="Model No">
                          </div>
                        </div>
                      </td>

                      <td class="cell-pad">
                        <div class="inline-box">
                          <input type="number" step="1" min="1" name="items[{{ $index }}][qty]"
                            class="form-control qty" value="{{ old("items.$index.qty", $item['qty'] ?? 1) }}" required>
                          <span class="unit-badge">PCS</span>
                        </div>
                        <div class="mt-2">
                          <small class="text-muted">Unit Price</small>
                          <input type="number" step="1" min="0"
                            name="items[{{ $index }}][unit_price]" class="form-control unit-price"
                            value="{{ old("items.$index.unit_price", $item['unit_price'] ?? 0) }}">
                        </div>
                      </td>

                      <td class="cell-pad">
                        <input type="number" step="1" min="0" max="99"
                          name="items[{{ $index }}][discount_percent]" class="form-control discount-percent"
                          value="{{ old("items.$index.discount_percent", $item['discount_percent'] ?? 0) }}">
                      </td>

                      <td class="cell-pad">
                        <input type="number" step="1" min="0"
                          name="items[{{ $index }}][discount_amount]" class="form-control discount-amount"
                          value="{{ old("items.$index.discount_amount", $item['discount_amount'] ?? 0) }}">
                      </td>

                      <td class="cell-pad">
                        <input type="number" step="1" min="0"
                          name="items[{{ $index }}][taxable_value]" class="form-control taxable-value"
                          value="{{ old("items.$index.taxable_value", $item['taxable_value'] ?? 0) }}">
                      </td>

                      <td class="cell-pad">
                        <div class="stack-field">
                          <input type="hidden" name="items[{{ $index }}][tax_type]" class="tax-type"
                            value="{{ old("items.$index.tax_type", $rowTaxType) }}">
                          <input type="number" step="1" min="0" max="100"
                            name="items[{{ $index }}][tax_percent]" class="form-control tax-percent"
                            value="{{ old("items.$index.tax_percent", $item['tax_percent'] ?? 0) }}">
                          <div class="tax-note">Tax Amt: <span class="tax-amount-display">0</span></div>
                        </div>
                      </td>

                      <td class="cell-pad">
                        <div class="inline-box">
                          <span class="amount-prefix">Rs</span>
                          <input type="text" class="form-control line-total" value="0" readonly>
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
                <div class="mb-3">
                  <label class="form-label">Courier Charge</label>
                  <input type="number" step="0.01" min="0" name="courier_charge" id="courier_charge"
                    class="form-control" value="{{ old('courier_charge', $invoice->courier_charge ?? 0) }}">
                </div>
                <div class="summary-card">
                  <table class="table mb-0">
                    <tr>
                      <th>Subtotal</th>
                      <td class="text-end"><span id="subtotal">0</span></td>
                    </tr>
                    <tr>
                      <th>Discount</th>
                      <td class="text-end"><span id="discount_total">0</span></td>
                    </tr>
                    <tr>
                      <th>Taxable Total</th>
                      <td class="text-end"><span id="taxable_total">0</span></td>
                    </tr>
                    <tr>
                      <th>Tax Total</th>
                      <td class="text-end"><span id="tax_total">0</span></td>
                    </tr>
                    <tr>
                      <th>Courier Charge</th>
                      <td class="text-end"><span id="courier_total">0</span></td>
                    </tr>
                    <tr>
                      <th>Round Off</th>
                      <td class="text-end"><span id="round_off">0</span></td>
                    </tr>
                    <tr>
                      <th>Grand Total</th>
                      <td class="text-end fw-bold"><span id="grand_total">0</span></td>
                    </tr>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-8">
          <a href="{{ route($rolePrefix . '.invoices.show', $invoiceRouteParams) }}"
            class="btn btn-label-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Update Invoice</button>
        </div>
      </form>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      let rowIndex = document.querySelectorAll('#items-table tbody tr').length;
      const form = document.getElementById('invoiceForm');
      const dealerSelect = document.getElementById('dealer_id');
      const courierInput = document.getElementById('courier_charge');
      if (!form) return;
      const paymentModeSelect = form.querySelector('[name="payment_mode"]');
      const paidAmountInput = form.querySelector('[name="paid_amount"]');
      let isConfirmingSubmit = false;
      let isSubmitting = false;

      function num(val) {
        const n = parseFloat(val);
        return isNaN(n) ? 0 : n;
      }

      function intVal(val) {
        return Math.max(0, Math.round(num(val)));
      }

      function percentVal(val, max = 100) {
        let n = num(val);
        if (n < 0) n = 0;
        if (n > max) n = max;
        return Math.round(n);
      }

      function setInt(input, value) {
        if (input) input.value = intVal(value);
      }

      function currentTaxLabel() {
        return document.querySelector('#tax_label')?.value || 'IGST';
      }

      function isDealerSale() {
        return Boolean(dealerSelect?.value);
      }

      function isCreditMode() {
        return String(paymentModeSelect?.value || '').toUpperCase() === 'CREDIT';
      }

      function isTamilNaduState(state) {
        const value = String(state || '').trim().toUpperCase().replace(/\s+/g, ' ');
        return value === 'TN' || value === 'TAMILNADU' || value.includes('TAMIL NADU');
      }

      function lockSubmitButtons() {
        form.querySelectorAll('button[type="submit"]').forEach(button => {
          button.disabled = true;
          button.dataset.originalText = button.dataset.originalText || button.innerHTML;
          button.innerHTML = 'Saving...';
        });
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

      function renumberRows() {
        document.querySelectorAll('#items-table tbody tr').forEach((row, i) => {
          row.querySelector('.row-number').textContent = i + 1;
        });
      }

      function recalcFromPercent(row) {
        const qty = intVal(row.querySelector('.qty')?.value);
        const rate = intVal(row.querySelector('.unit-price')?.value);
        const amount = qty * rate;

        const discountPercent = percentVal(row.querySelector('.discount-percent')?.value, 99);
        const discountAmount = Math.round((amount * discountPercent) / 100);
        const taxableValue = Math.max(0, amount - discountAmount);
        const taxPercent = percentVal(row.querySelector('.tax-percent')?.value, 100);
        const taxAmount = Math.round((taxableValue * taxPercent) / 100);
        const lineTotal = taxableValue + taxAmount;

        setInt(row.querySelector('.qty'), qty);
        setInt(row.querySelector('.unit-price'), rate);
        row.querySelector('.discount-percent').value = discountPercent;
        row.querySelector('.discount-amount').value = discountAmount;
        row.querySelector('.taxable-value').value = taxableValue;
        row.querySelector('.tax-percent').value = taxPercent;
        row.querySelector('.tax-amount-display').textContent = taxAmount;
        row.querySelector('.line-total').value = lineTotal;
      }

      function recalcFromDiscountAmount(row) {
        const qty = intVal(row.querySelector('.qty')?.value);
        const rate = intVal(row.querySelector('.unit-price')?.value);
        const amount = qty * rate;

        let discountAmount = intVal(row.querySelector('.discount-amount')?.value);
        if (discountAmount > amount) discountAmount = amount;

        const discountPercent = amount > 0 ? Math.round((discountAmount / amount) * 100) : 0;
        const taxableValue = Math.max(0, amount - discountAmount);
        const taxPercent = percentVal(row.querySelector('.tax-percent')?.value, 100);
        const taxAmount = Math.round((taxableValue * taxPercent) / 100);
        const lineTotal = taxableValue + taxAmount;

        setInt(row.querySelector('.qty'), qty);
        setInt(row.querySelector('.unit-price'), rate);
        row.querySelector('.discount-percent').value = discountPercent;
        row.querySelector('.discount-amount').value = discountAmount;
        row.querySelector('.taxable-value').value = taxableValue;
        row.querySelector('.tax-percent').value = taxPercent;
        row.querySelector('.tax-amount-display').textContent = taxAmount;
        row.querySelector('.line-total').value = lineTotal;
      }

      function recalcFromTaxable(row) {
        const qty = intVal(row.querySelector('.qty')?.value);
        const rate = intVal(row.querySelector('.unit-price')?.value);
        const amount = qty * rate;

        let taxableValue = intVal(row.querySelector('.taxable-value')?.value);
        if (taxableValue > amount) taxableValue = amount;

        const discountAmount = Math.max(0, amount - taxableValue);
        const discountPercent = amount > 0 ? Math.round((discountAmount / amount) * 100) : 0;
        const taxPercent = percentVal(row.querySelector('.tax-percent')?.value, 100);
        const taxAmount = Math.round((taxableValue * taxPercent) / 100);
        const lineTotal = taxableValue + taxAmount;

        setInt(row.querySelector('.qty'), qty);
        setInt(row.querySelector('.unit-price'), rate);
        row.querySelector('.discount-percent').value = discountPercent;
        row.querySelector('.discount-amount').value = discountAmount;
        row.querySelector('.taxable-value').value = taxableValue;
        row.querySelector('.tax-percent').value = taxPercent;
        row.querySelector('.tax-amount-display').textContent = taxAmount;
        row.querySelector('.line-total').value = lineTotal;
      }

      function recalcRow(row, source = 'percent') {
        if (source === 'discount_amount') recalcFromDiscountAmount(row);
        else if (source === 'taxable') recalcFromTaxable(row);
        else recalcFromPercent(row);

        calculateTotals();
      }

      function syncPaidAmountMode(forceTotal = false) {
        if (!paidAmountInput) return;

        if (isCreditMode()) {
          paidAmountInput.value = '0';
          paidAmountInput.readOnly = true;
          paidAmountInput.classList.add('bg-label-secondary');
          return;
        }

        paidAmountInput.readOnly = false;
        paidAmountInput.classList.remove('bg-label-secondary');

        if (forceTotal || paidAmountInput.value === '') {
          paidAmountInput.value = document.getElementById('grand_total')?.textContent || '0';
        }
      }

      function calculateTotals() {
        let subtotal = 0;
        let discountTotal = 0;
        let taxableTotal = 0;
        let taxTotal = 0;
        let rawGrandTotal = 0;
        const courierCharge = Math.max(0, num(courierInput?.value));

        document.querySelectorAll('#items-table tbody tr').forEach(row => {
          const qty = intVal(row.querySelector('.qty')?.value);
          const rate = intVal(row.querySelector('.unit-price')?.value);
          const amount = qty * rate;
          const discountAmount = intVal(row.querySelector('.discount-amount')?.value);
          const taxableValue = intVal(row.querySelector('.taxable-value')?.value);
          const taxPercent = percentVal(row.querySelector('.tax-percent')?.value, 100);
          const taxAmount = Math.round((taxableValue * taxPercent) / 100);
          const lineTotal = taxableValue + taxAmount;

          subtotal += amount;
          discountTotal += discountAmount;
          taxableTotal += taxableValue;
          taxTotal += taxAmount;
          rawGrandTotal += lineTotal;
        });

        const rawWithCourier = rawGrandTotal + courierCharge;
        const grandTotal = Math.round(rawWithCourier);
        const roundOff = grandTotal - rawWithCourier;

        document.getElementById('subtotal').textContent = subtotal;
        document.getElementById('discount_total').textContent = discountTotal;
        document.getElementById('taxable_total').textContent = taxableTotal;
        document.getElementById('tax_total').textContent = taxTotal;
        document.getElementById('courier_total').textContent = courierCharge.toFixed(2);
        document.getElementById('round_off').textContent = roundOff.toFixed(2);
        document.getElementById('grand_total').textContent = grandTotal;
        syncPaidAmountMode(false);
      }

      function addRow() {
        const tbody = document.querySelector('#items-table tbody');
        const row = document.createElement('tr');

        row.innerHTML = `
          <td class="row-no row-number">${tbody.querySelectorAll('tr').length + 1}</td>
          <td class="cell-pad">
            <select name="items[${rowIndex}][product_id]" class="form-select product-select mb-2">
              <option value="">Select Product</option>
              @foreach ($products as $product)
                <option value="{{ $product->id }}"
                  data-name="{{ $product->name }}"
                  data-selling-price="{{ (int) ($product->mrp ?? $product->sales_price ?? 0) }}"
                  data-dealer-price="{{ (int) ($product->dealer_price ?? 0) }}"
                  data-tax="{{ (int) ($product->tax_percent ?? 0) }}"
                  data-hsn="{{ $product->hsn_sac_code ?? '' }}"
                  data-model="{{ $product->model_no ?? '' }}">
                  {{ $product->name }}
                </option>
              @endforeach
            </select>
            <input type="hidden" name="items[${rowIndex}][item_name]" class="item-name" value="">
            <div class="item-meta-grid">
              <div>
                <div class="meta-label">HSN</div>
                <input type="text" name="items[${rowIndex}][hsn_code]" class="form-control hsn-code" placeholder="HSN">
              </div>
              <div>
                <div class="meta-label">Model No</div>
                <input type="text" name="items[${rowIndex}][model_number]" class="form-control model-number" placeholder="Model No">
              </div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <input type="number" step="1" min="1" name="items[${rowIndex}][qty]" class="form-control qty" value="1" required>
              <span class="unit-badge">PCS</span>
            </div>
            <div class="mt-2">
              <small class="text-muted">Unit Price</small>
              <input type="number" step="1" min="0" name="items[${rowIndex}][unit_price]" class="form-control unit-price" value="0">
            </div>
          </td>
          <td class="cell-pad">
            <input type="number" step="1" min="0" max="99" name="items[${rowIndex}][discount_percent]" class="form-control discount-percent" value="0">
          </td>
          <td class="cell-pad">
            <input type="number" step="1" min="0" name="items[${rowIndex}][discount_amount]" class="form-control discount-amount" value="0">
          </td>
          <td class="cell-pad">
            <input type="number" step="1" min="0" name="items[${rowIndex}][taxable_value]" class="form-control taxable-value" value="0">
          </td>
          <td class="cell-pad">
            <div class="stack-field">
              <input type="hidden" name="items[${rowIndex}][tax_type]" class="tax-type" value="${currentTaxLabel()}">
              <input type="number" step="1" min="0" max="100" name="items[${rowIndex}][tax_percent]" class="form-control tax-percent" value="0">
              <div class="tax-note">Tax Amt: <span class="tax-amount-display">0</span></div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <span class="amount-prefix">Rs</span>
              <input type="text" class="form-control line-total" value="0" readonly>
            </div>
          </td>
          <td class="cell-pad text-center">
            <button type="button" class="action-btn action-btn-remove remove-row"><i class="icon-base ti tabler-trash"></i></button>
          </td>
        `;

        tbody.appendChild(row);
        rowIndex++;
        renumberRows();
        recalcRow(row, 'percent');
      }

      document.getElementById('add-row')?.addEventListener('click', addRow);
      document.getElementById('add-row-bottom')?.addEventListener('click', addRow);

      function updateTaxLabelByState() {
        const state = (document.getElementById('customer_state')?.value || '').trim().toUpperCase();
        const taxSelect = document.getElementById('tax_label');
        if (!taxSelect) return;

        taxSelect.value = isTamilNaduState(state) ? 'CGST/SGST' : 'IGST';
        document.querySelectorAll('.tax-type').forEach(input => input.value = taxSelect.value);
      }

      document.addEventListener('change', function(e) {
        if (e.target.classList.contains('product-select')) {
          const row = e.target.closest('tr');
          const opt = e.target.selectedOptions[0];

          row.querySelector('.item-name').value = opt.dataset.name || '';
          row.querySelector('.unit-price').value = Math.round(selectedPriceForOption(opt));
          row.querySelector('.tax-percent').value = Math.round(Number(opt.dataset.tax || 0));
          row.querySelector('.hsn-code').value = opt.dataset.hsn || '';
          row.querySelector('.model-number').value = opt.dataset.model || '';

          recalcRow(row, 'percent');
        }

        if (e.target.id === 'tax_label') {
          document.querySelectorAll('.tax-type').forEach(input => input.value = e.target.value);
        }

        if (e.target.id === 'dealer_id') {
          fillCustomerFromDealer(e.target.selectedOptions[0]);
          updateTaxLabelByState();
          document.querySelectorAll('#items-table tbody tr').forEach(row => {
            const select = row.querySelector('.product-select');
            const opt = select?.selectedOptions?.[0];

            if (select?.value && opt) {
              row.querySelector('.unit-price').value = Math.round(selectedPriceForOption(opt));
              recalcRow(row, 'percent');
            }
          });

          if (e.target.value && !paymentModeSelect?.value) {
            paymentModeSelect.value = 'CREDIT';
          }

          syncPaidAmountMode(false);
        }

        if (e.target.id === 'customer_state') {
          updateTaxLabelByState();
        }

        if (e.target.name === 'payment_mode') {
          syncPaidAmountMode(true);
        }
      });

      document.addEventListener('input', function(e) {
        const row = e.target.closest('tr');
        if (!row) {
          if (e.target.id === 'customer_state') updateTaxLabelByState();
          return;
        }

        if (
          e.target.classList.contains('qty') ||
          e.target.classList.contains('unit-price') ||
          e.target.classList.contains('discount-percent') ||
          e.target.classList.contains('tax-percent')
        ) {
          recalcRow(row, 'percent');
        }

        if (e.target.classList.contains('discount-amount')) {
          recalcRow(row, 'discount_amount');
        }

        if (e.target.classList.contains('taxable-value')) {
          recalcRow(row, 'taxable');
        }

        if (e.target.id === 'courier_charge') {
          calculateTotals();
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

        if (isSubmitting || isConfirmingSubmit) {
          Swal.fire({
            icon: 'warning',
            title: 'Already saving',
            text: 'Please wait for the current invoice save to finish.'
          });
          return;
        }

        if (isCreditMode() && paidAmountInput) {
          paidAmountInput.value = '0';
        }

        isConfirmingSubmit = true;

        Swal.fire({
          title: 'Are you sure?',
          text: 'You want to update this invoice.',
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
          isConfirmingSubmit = false;

          if (result.isConfirmed) {
            isSubmitting = true;
            lockSubmitButtons();
            HTMLFormElement.prototype.submit.call(form);
          }
        });
      });

      courierInput?.addEventListener('blur', function() {
        this.value = num(this.value).toFixed(2);
        calculateTotals();
      });

      document.querySelectorAll('#items-table tbody tr').forEach(row => recalcRow(row, 'percent'));
      if (dealerSelect?.selectedOptions?.[0]?.value) {
        fillCustomerFromDealer(dealerSelect.selectedOptions[0]);
      }
      updateTaxLabelByState();
      syncPaidAmountMode(!paidAmountInput?.value);
    });
  </script>
@endsection
