@extends('layouts/layoutMaster')

@section('title', 'Create Quotation')

@section('content')
  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')
      @php
        if (auth()->user()->hasRole('Auditor')) {
            $rolePrefix = 'auditor';
        } elseif (auth()->user()->hasRole('Billing')) {
            $rolePrefix = 'billing';
        } elseif (auth()->user()->hasRole('Sales')) {
            $rolePrefix = 'sales';
        } elseif (auth()->user()->hasRole('Store Manager')) {
            $rolePrefix = 'store-manager';
        } else {
            $rolePrefix = 'admin';
        }
        $routeBranch = request()->route('branch');
        $routeParams = $routeBranch
            ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
            : [];
      @endphp
      <form method="POST" action="{{ route($rolePrefix . '.quotations.store', $routeParams) }}" enctype="multipart/form-data">
        @csrf

        <div class="card mb-6">
          <div class="card-header border-bottom">
            <h4 class="mb-1">Quotation Details</h4>
          </div>
          <div class="card-body pt-5">
            <div class="row g-6">
              <div class="col-md-3">
                <label class="form-label">Quotation Date *</label>
                <input type="date" name="quotation_date" class="form-control"
                  value="{{ old('quotation_date', now()->format('Y-m-d')) }}" required>
              </div>

              <div class="col-md-3">
                <label class="form-label">Expiry Date</label>
                <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date') }}">
              </div>

              <div class="col-md-6">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                  <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                  <option value="sent" {{ old('status') == 'sent' ? 'selected' : '' }}>Sent</option>
                </select>
              </div>

              <div class="col-md-3">
                <label class="form-label">Invoice / Product Format</label>
                <select name="invoice_format" class="form-select" required>
                  <option value="professional" @selected(old('invoice_format', 'professional') === 'professional')>Professional</option>
                  <option value="domestic" @selected(old('invoice_format') === 'domestic')>Domestic</option>
                </select>
              </div>

              <div class="col-md-3">
                <label class="form-label">Payment Mode</label>
                <select name="payment_mode" class="form-select payment-mode-select">
                  <option value="">Select</option>
                  @foreach (['CASH', 'UPI', 'CARD', 'ONLINE', 'BANK_TRANSFER', 'CHEQUE', 'OTHER', 'CREDIT'] as $mode)
                    <option value="{{ $mode }}" @selected(old('payment_mode') === $mode)>{{ str_replace('_', ' ', $mode) }}</option>
                  @endforeach
                </select>
              </div>

              <div class="col-md-3 credit-period-field d-none">
                <label class="form-label">Credit Period Days *</label>
                <input type="number" min="1" name="credit_period_days" class="form-control"
                  value="{{ old('credit_period_days') }}">
              </div>

              <div class="col-md-3 d-flex align-items-end">
                <div class="form-check mb-2">
                  <input type="hidden" name="attach_warranty_letter" value="0">
                  <input class="form-check-input" type="checkbox" name="attach_warranty_letter" value="1"
                    id="attach-warranty-letter" @checked(old('attach_warranty_letter'))
                    @disabled(! auth()->user()->business?->warranty_letter_path)>
                  <label class="form-check-label" for="attach-warranty-letter">Attach master warranty PDF</label>
                  @if (! auth()->user()->business?->warranty_letter_path)
                    <div class="form-text">Upload the master PDF in Business Profile first.</div>
                  @endif
                </div>
              </div>

              <div class="col-md-4">
                <label class="form-label">Customer Name *</label>
                <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name') }}"
                  required>
              </div>

              <div class="col-md-4">
                <label class="form-label">Customer Email</label>
                <input type="email" name="customer_email" class="form-control" value="{{ old('customer_email') }}">
              </div>

              <div class="col-md-4">
                <label class="form-label">Customer Phone</label>
                <input type="text" name="customer_phone" class="form-control" value="{{ old('customer_phone') }}">
              </div>

              <div class="col-md-6">
                <label class="form-label">Billing Address</label>
                <textarea name="billing_address" class="form-control" rows="3">{{ old('billing_address') }}</textarea>
              </div>

              <div class="col-md-6">
                <label class="form-label">Shipping Address</label>
                <textarea name="shipping_address" class="form-control" rows="3">{{ old('shipping_address') }}</textarea>
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h4 class="mb-1">Quotation Items</h4>
            <button type="button" class="btn btn-sm btn-primary" id="add-row">Add Row</button>
          </div>
          <div class="card-body pt-5">
            <div class="table-responsive quotation-items-scroll">
              <table class="table table-bordered table-sm" id="items-table" style="min-width:1250px">
                <thead>
                  <tr>
                    <th width="18%">Product</th>
                    <th width="18%">Item Name</th>
                    <th>Description</th>
                    <th width="8%">Qty</th>
                    <th width="10%">Price Type</th>
                    <th width="10%">Unit Price</th>
                    <th width="6%">Disc %</th>
                    <th width="7%">Disc Amt</th>
                    <th width="6%">Tax %</th>
                    <th width="7%">Taxable</th>
                    <th width="10%">Total</th>
                    <th width="5%">#</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td>
                      <select name="items[0][product_id]" class="form-select product-select">
                        <option value="">Select</option>
                        @foreach ($products as $product)
                          <option value="{{ $product->id }}" data-name="{{ $product->name }}"
                            data-group="{{ $product->invoice_group ?: 'professional' }}"
                            data-mrp="{{ $product->mrp }}" data-dealer-price="{{ $product->dealer_price }}"
                            data-reseller-price="{{ $product->reseller_price }}" data-price-15="{{ $product->price_15 }}"
                            data-price-20="{{ $product->price_20 }}" data-price-25="{{ $product->price_25 }}"
                            data-price-30="{{ $product->price_30 }}" data-price-40="{{ $product->price_40 }}"
                            data-price-50="{{ $product->price_50 }}" data-price-55="{{ $product->price_55 }}"
                            data-tax="{{ $product->tax_percent }}">
                            {{ $product->name }}
                          </option>
                        @endforeach
                      </select>
                    </td>
                    <td><input type="text" name="items[0][item_name]" class="form-control item-name" required></td>
                    <td>
                      <textarea name="items[0][description]" class="form-control" rows="2"></textarea>
                    </td>
                    <td><input type="number" step="0.001" name="items[0][qty]" class="form-control qty" value="1"
                        required></td>
                    <td><select name="items[0][price_type]" class="form-select price-type" required></select></td>
                    <td><input type="number" step="0.01" name="items[0][unit_price]" class="form-control unit-price"
                        value="0" required></td>
                    <td><input type="number" step="0.01" name="items[0][discount_percent]"
                        class="form-control discount" value="0"></td>
                    <td><input type="number" step="0.01" min="0" name="items[0][discount_amount]"
                        class="form-control discount-amount" value="0"></td>
                    <td><input type="number" step="0.01" name="items[0][tax_percent]" class="form-control tax"
                        value="0"></td>
                    <td><input type="number" step="0.01" name="items[0][taxable_value]" class="form-control taxable"
                        value="0" readonly></td>
                    <td><input type="text" class="form-control line-total" value="0.00" readonly></td>
                    <td><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="row justify-content-end mt-4">
              <div class="col-md-4">
                <table class="table table-sm">
                  <tr>
                    <th>Subtotal</th>
                    <td><span id="subtotal">0.00</span></td>
                  </tr>
                  <tr>
                    <th>Discount</th>
                    <td><span id="discount_total">0.00</span></td>
                  </tr>
                  <tr>
                    <th>Tax</th>
                    <td><span id="tax_total">0.00</span></td>
                  </tr>
                  <tr>
                    <th>Grand Total</th>
                    <td><strong id="grand_total">0.00</strong></td>
                  </tr>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="card mb-6">
          <div class="card-header border-bottom">
            <h4 class="mb-1">Notes & Terms</h4>
          </div>
          <div class="card-body pt-5">
            <div class="row g-6">
              <div class="col-md-6">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="4">{{ old('notes') }}</textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label">Terms</label>
                <textarea name="terms" class="form-control" rows="4">{{ old('terms') }}</textarea>
              </div>
            </div>
          </div>
        </div>

        <div class="text-end">
          <a href="{{ route($rolePrefix . '.quotations.index', $routeParams) }}" class="btn btn-label-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary">Save Quotation</button>
        </div>
      </form>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('legacy-quotation-script-disabled', function() {
      let rowIndex = 1;

      function calculateRow(row) {
        const qty = parseFloat(row.querySelector('.qty')?.value || 0);
        const price = parseFloat(row.querySelector('.unit-price')?.value || 0);
        const discount = parseFloat(row.querySelector('.discount')?.value || 0);
        const tax = parseFloat(row.querySelector('.tax')?.value || 0);

        const base = qty * price;
        const discountAmount = (base * discount) / 100;
        const afterDiscount = base - discountAmount;
        const taxAmount = (afterDiscount * tax) / 100;
        const total = afterDiscount + taxAmount;

        row.querySelector('.line-total').value = total.toFixed(2);
        calculateTotals();
      }

      function calculateTotals() {
        let subtotal = 0;
        let discountTotal = 0;
        let taxTotal = 0;
        let grandTotal = 0;

        document.querySelectorAll('#items-table tbody tr').forEach(function(row) {
          const qty = parseFloat(row.querySelector('.qty')?.value || 0);
          const price = parseFloat(row.querySelector('.unit-price')?.value || 0);
          const discount = parseFloat(row.querySelector('.discount')?.value || 0);
          const tax = parseFloat(row.querySelector('.tax')?.value || 0);

          const base = qty * price;
          const discountAmount = (base * discount) / 100;
          const afterDiscount = base - discountAmount;
          const taxAmount = (afterDiscount * tax) / 100;
          const total = afterDiscount + taxAmount;

          subtotal += base;
          discountTotal += discountAmount;
          taxTotal += taxAmount;
          grandTotal += total;
        });

        document.getElementById('subtotal').textContent = subtotal.toFixed(2);
        document.getElementById('discount_total').textContent = discountTotal.toFixed(2);
        document.getElementById('tax_total').textContent = taxTotal.toFixed(2);
        document.getElementById('grand_total').textContent = grandTotal.toFixed(2);
      }

      document.getElementById('add-row').addEventListener('click', function() {
        const tbody = document.querySelector('#items-table tbody');
        const row = document.createElement('tr');

        row.innerHTML = `
      <td>
        <select name="items[${rowIndex}][product_id]" class="form-select product-select">
          <option value="">Select</option>
          @foreach ($products as $product)
            <option value="{{ $product->id }}"
                    data-name="{{ $product->name }}"
                    data-price="{{ $product->sales_price }}"
                    data-tax="{{ $product->tax_percent }}">
              {{ $product->name }}
            </option>
          @endforeach
        </select>
      </td>
      <td><input type="text" name="items[${rowIndex}][item_name]" class="form-control item-name" required></td>
      <td><textarea name="items[${rowIndex}][description]" class="form-control" rows="2"></textarea></td>
      <td><input type="number" step="0.001" name="items[${rowIndex}][qty]" class="form-control qty" value="1" required></td>
      <td><input type="number" step="0.01" name="items[${rowIndex}][unit_price]" class="form-control unit-price" value="0" required></td>
      <td><input type="number" step="0.01" name="items[${rowIndex}][discount_percent]" class="form-control discount" value="0"></td>
      <td><input type="number" step="0.01" name="items[${rowIndex}][tax_percent]" class="form-control tax" value="0"></td>
      <td><input type="text" class="form-control line-total" value="0.00" readonly></td>
      <td><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
    `;
        tbody.appendChild(row);
        rowIndex++;
      });

      document.addEventListener('change', function(e) {
        if (e.target.classList.contains('product-select')) {
          const option = e.target.selectedOptions[0];
          const row = e.target.closest('tr');
          row.querySelector('.item-name').value = option.dataset.name || '';
          row.querySelector('.unit-price').value = option.dataset.price || 0;
          row.querySelector('.tax').value = option.dataset.tax || 0;
          calculateRow(row);
        }
      });

      document.addEventListener('input', function(e) {
        if (
          e.target.classList.contains('qty') ||
          e.target.classList.contains('unit-price') ||
          e.target.classList.contains('discount') ||
          e.target.classList.contains('tax')
        ) {
          calculateRow(e.target.closest('tr'));
        }
      });

      document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-row')) {
          const rows = document.querySelectorAll('#items-table tbody tr');
          if (rows.length > 1) {
            e.target.closest('tr').remove();
            calculateTotals();
          }
        }
      });

      calculateTotals();
    });
  </script>
  @include('admin.quotations.partials.pricing-script')
@endsection
