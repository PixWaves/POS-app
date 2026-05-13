@php
  $isEdit = isset($proformaInvoice);

  $oldItems = old('items');
  $items = $oldItems ?? ($isEdit ? $proformaInvoice->items : collect());

  if (empty($items) || count($items) === 0) {
      $items = [
          [
              'product_id' => '',
              'item_name' => '',
              'description' => '',
              'model_number' => '',
              'hsn_code' => '',
              'qty' => 1,
              'unit_name' => 'NOS',
              'unit_price' => 0,
              'discount_percent' => 0,
              'tax_percent' => 18,
          ],
      ];
  }

  $selectedTaxLabel = old('tax_label', $proformaInvoice->tax_label ?? 'IGST');
@endphp

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header border-bottom">
        <h5 class="mb-0">Customer & Document Details</h5>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Document Date <span class="text-danger">*</span></label>
            <input type="date" name="document_date" class="form-control @error('document_date') is-invalid @enderror"
              value="{{ old('document_date', isset($proformaInvoice->document_date) ? \Carbon\Carbon::parse($proformaInvoice->document_date)->format('Y-m-d') : now()->format('Y-m-d')) }}">
            @error('document_date')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-4">
            <label class="form-label">Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control @error('expiry_date') is-invalid @enderror"
              value="{{ old('expiry_date', !empty($proformaInvoice->expiry_date) ? \Carbon\Carbon::parse($proformaInvoice->expiry_date)->format('Y-m-d') : '') }}">
            @error('expiry_date')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              @php
                $statusValue = old('status', $proformaInvoice->status ?? 'draft');
              @endphp
              <option value="draft" @selected($statusValue === 'draft')>Draft</option>
              <option value="sent" @selected($statusValue === 'sent')>Sent</option>
              <option value="accepted" @selected($statusValue === 'accepted')>Accepted</option>
              <option value="rejected" @selected($statusValue === 'rejected')>Rejected</option>
              <option value="expired" @selected($statusValue === 'expired')>Expired</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Customer Name <span class="text-danger">*</span></label>
            <input type="text" name="customer_name" class="form-control @error('customer_name') is-invalid @enderror"
              value="{{ old('customer_name', $proformaInvoice->customer_name ?? '') }}">
            @error('customer_name')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-6">
            <label class="form-label">Customer Email</label>
            <input type="email" name="customer_email"
              class="form-control @error('customer_email') is-invalid @enderror"
              value="{{ old('customer_email', $proformaInvoice->customer_email ?? '') }}">
            @error('customer_email')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-md-4">
            <label class="form-label">Phone</label>
            <input type="text" name="customer_phone" class="form-control"
              value="{{ old('customer_phone', $proformaInvoice->customer_phone ?? '') }}">
          </div>

          <div class="col-md-4">
            <label class="form-label">GSTIN</label>
            <input type="text" name="customer_gstin" class="form-control"
              value="{{ old('customer_gstin', $proformaInvoice->customer_gstin ?? '') }}">
          </div>

          <div class="col-md-4">
            <label class="form-label">PAN</label>
            <input type="text" name="customer_pan" class="form-control"
              value="{{ old('customer_pan', $proformaInvoice->customer_pan ?? '') }}">
          </div>

          <div class="col-md-6">
            <label class="form-label">Customer State</label>
            <input type="text" name="customer_state" class="form-control"
              value="{{ old('customer_state', $proformaInvoice->customer_state ?? '') }}">
          </div>

          <div class="col-md-6">
            <label class="form-label">Shipping Name</label>
            <input type="text" name="shipping_name" class="form-control"
              value="{{ old('shipping_name', $proformaInvoice->shipping_name ?? '') }}">
          </div>

          <div class="col-md-6">
            <label class="form-label">Billing Address</label>
            <textarea name="billing_address" rows="4" class="form-control">{{ old('billing_address', $proformaInvoice->billing_address ?? '') }}</textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label">Shipping Address</label>
            <textarea name="shipping_address" rows="4" class="form-control">{{ old('shipping_address', $proformaInvoice->shipping_address ?? '') }}</textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="card mt-4">
      <div class="card-header border-bottom d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Items</h5>
        <button type="button" class="btn btn-sm btn-primary" id="add-item-row">
          <i class="icon-base ti tabler-plus me-1"></i> Add Row
        </button>
      </div>

      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered align-middle" id="items-table">
            <thead class="table-light">
              <tr>
                <th style="width: 40px;">#</th>
                <th style="width: 200px;">Product</th>
                <th>Item Name <span class="text-danger">*</span></th>
                <th style="width: 140px;">Model No</th>
                <th style="width: 120px;">HSN/SAC</th>
                <th style="width: 80px;">Qty</th>
                <th style="width: 100px;">Unit</th>
                <th style="width: 120px;">Rate</th>
                <th style="width: 100px;">Disc %</th>
                <th style="width: 100px;">Tax %</th>
                <th style="width: 130px;">Amount</th>
                <th style="width: 50px;"></th>
              </tr>
            </thead>
            <tbody>
              @foreach ($items as $index => $item)
                @php
                  $itemData = is_array($item) ? $item : $item->toArray();
                  $amount =
                      ((float) ($itemData['qty'] ?? 0)) *
                      ((float) ($itemData['unit_price'] ?? ($itemData['rate'] ?? 0)));
                @endphp
                <tr>
                  <td class="row-no">{{ $index + 1 }}</td>
                  <td>
                    <select name="items[{{ $index }}][product_id]" class="form-select product-select">
                      <option value="">Select</option>
                      @foreach ($products as $product)
                        <option value="{{ $product->id }}" data-name="{{ $product->name }}"
                          data-description="{{ $product->sales_description ?? $product->description }}"
                          data-model="{{ $product->model_no }}" data-hsn="{{ $product->hsn_sac_code }}"
                          data-unit="{{ optional($product->unit)->name ?? 'NOS' }}"
                          data-rate="{{ $product->sales_price ?? ($product->price ?? 0) }}"
                          data-tax="{{ $product->tax_percent ?? 0 }}" @selected(($itemData['product_id'] ?? null) == $product->id)>
                          {{ $product->name }}
                        </option>
                      @endforeach
                    </select>
                  </td>
                  <td>
                    <input type="text" name="items[{{ $index }}][item_name]"
                      class="form-control item-name" value="{{ $itemData['item_name'] ?? '' }}">
                    <textarea name="items[{{ $index }}][description]" rows="2" class="form-control mt-1 item-description">{{ $itemData['description'] ?? '' }}</textarea>
                  </td>
                  <td>
                    <input type="text" name="items[{{ $index }}][model_number]"
                      class="form-control item-model" value="{{ $itemData['model_number'] ?? '' }}">
                  </td>
                  <td>
                    <input type="text" name="items[{{ $index }}][hsn_code]" class="form-control item-hsn"
                      value="{{ $itemData['hsn_code'] ?? '' }}">
                  </td>
                  <td>
                    <input type="number" step="1" min="1" name="items[{{ $index }}][qty]"
                      class="form-control item-qty calc-trigger" value="{{ $itemData['qty'] ?? 1 }}">
                  </td>
                  <td>
                    <input type="text" name="items[{{ $index }}][unit_name]"
                      class="form-control item-unit" value="{{ $itemData['unit_name'] ?? 'NOS' }}">
                  </td>
                  <td>
                    <input type="number" step="0.01" min="0"
                      name="items[{{ $index }}][unit_price]" class="form-control item-rate calc-trigger"
                      value="{{ $itemData['unit_price'] ?? ($itemData['rate'] ?? 0) }}">
                  </td>
                  <td>
                    <input type="number" step="0.01" min="0"
                      name="items[{{ $index }}][discount_percent]"
                      class="form-control item-discount calc-trigger"
                      value="{{ $itemData['discount_percent'] ?? 0 }}">
                  </td>
                  <td>
                    <input type="number" step="0.01" min="0"
                      name="items[{{ $index }}][tax_percent]" class="form-control item-tax calc-trigger"
                      value="{{ $itemData['tax_percent'] ?? 0 }}">
                    <input type="hidden" name="items[{{ $index }}][tax_type]"
                      value="{{ $selectedTaxLabel }}">
                  </td>
                  <td>
                    <input type="text" class="form-control item-amount"
                      value="{{ number_format($amount, 2, '.', '') }}" readonly>
                  </td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-label-danger remove-row">
                      <i class="icon-base ti tabler-trash"></i>
                    </button>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        @error('items')
          <div class="text-danger small mt-2">{{ $message }}</div>
        @enderror
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header border-bottom">
        <h5 class="mb-0">Tax / Payment / Notes</h5>
      </div>
      <div class="card-body">
        <div class="mb-3">
          <label class="form-label">Tax Label</label>
          <select name="tax_label" class="form-select" id="tax-label">
            <option value="IGST" @selected($selectedTaxLabel === 'IGST')>IGST</option>
            <option value="CGST/SGST" @selected($selectedTaxLabel === 'CGST/SGST')>CGST/SGST</option>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label">Overall Tax %</label>
          <input type="number" step="0.01" min="0" name="overall_tax_percent" class="form-control"
            value="{{ old('overall_tax_percent', $proformaInvoice->overall_tax_percent ?? 0) }}">
        </div>

        <div class="mb-3">
          <label class="form-label">Bank Name</label>
          <input type="text" name="bank_name" class="form-control"
            value="{{ old('bank_name', $proformaInvoice->bank_name ?? 'AXIS BANK - Chrompet') }}">
        </div>

        <div class="mb-3">
          <label class="form-label">Account Name</label>
          <input type="text" name="bank_account_name" class="form-control"
            value="{{ old('bank_account_name', $proformaInvoice->bank_account_name ?? 'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED') }}">
        </div>

        <div class="mb-3">
          <label class="form-label">Account No</label>
          <input type="text" name="bank_account_no" class="form-control"
            value="{{ old('bank_account_no', $proformaInvoice->bank_account_no ?? '925020009586482') }}">
        </div>

        <div class="mb-3">
          <label class="form-label">IFSC</label>
          <input type="text" name="bank_ifsc" class="form-control"
            value="{{ old('bank_ifsc', $proformaInvoice->bank_ifsc ?? 'UTIB0006049') }}">
        </div>

        <div class="mb-3">
          <label class="form-label">UPI ID</label>
          <input type="text" name="upi_id" class="form-control"
            value="{{ old('upi_id', $proformaInvoice->upi_id ?? '') }}">
        </div>

        <div class="mb-3">
          <label class="form-label">Notes</label>
          <textarea name="notes" rows="4" class="form-control">{{ old('notes', $proformaInvoice->notes ?? '') }}</textarea>
        </div>

        <div class="mb-3">
          <label class="form-label">Terms & Conditions</label>
          <textarea name="terms" rows="6" class="form-control">{{ old('terms', $proformaInvoice->terms ?? "❖ No warranty\n❖ Goods once sold will not be accepted for return under any circumstances.\n❖ Transportation charges are to be borne by the customer.\n❖ Any physical damage is not covered under company warranty.") }}</textarea>
        </div>

        <div class="border rounded p-3 bg-label-secondary">
          <div class="d-flex justify-content-between mb-2">
            <span>Subtotal</span>
            <strong id="summary-subtotal">0.00</strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span>Discount</span>
            <strong id="summary-discount">0.00</strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span>Tax</span>
            <strong id="summary-tax">0.00</strong>
          </div>
          <hr class="my-2">
          <div class="d-flex justify-content-between">
            <span>Grand Total</span>
            <strong id="summary-grand">0.00</strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<template id="item-row-template">
  <tr>
    <td class="row-no"></td>
    <td>
      <select class="form-select product-select">
        <option value="">Select</option>
        @foreach ($products as $product)
          <option value="{{ $product->id }}" data-name="{{ $product->name }}"
            data-description="{{ $product->sales_description ?? $product->description }}"
            data-model="{{ $product->model_no }}" data-hsn="{{ $product->hsn_sac_code }}"
            data-unit="{{ optional($product->unit)->name ?? 'NOS' }}"
            data-rate="{{ $product->sales_price ?? ($product->price ?? 0) }}"
            data-tax="{{ $product->tax_percent ?? 0 }}">
            {{ $product->name }}
          </option>
        @endforeach
      </select>
    </td>
    <td>
      <input type="text" class="form-control item-name">
      <textarea rows="2" class="form-control mt-1 item-description"></textarea>
    </td>
    <td><input type="text" class="form-control item-model"></td>
    <td><input type="text" class="form-control item-hsn"></td>
    <td><input type="number" step="1" min="1" class="form-control item-qty calc-trigger"
        value="1"></td>
    <td><input type="text" class="form-control item-unit" value="NOS"></td>
    <td><input type="number" step="0.01" min="0" class="form-control item-rate calc-trigger"
        value="0"></td>
    <td><input type="number" step="0.01" min="0" class="form-control item-discount calc-trigger"
        value="0"></td>
    <td>
      <input type="number" step="0.01" min="0" class="form-control item-tax calc-trigger"
        value="18">
      <input type="hidden" class="item-tax-type">
    </td>
    <td><input type="text" class="form-control item-amount" readonly></td>
    <td class="text-center">
      <button type="button" class="btn btn-sm btn-label-danger remove-row">
        <i class="icon-base ti tabler-trash"></i>
      </button>
    </td>
  </tr>
</template>

@push('scripts')
  <script>
    (() => {
      const tableBody = document.querySelector('#items-table tbody');
      const addRowBtn = document.getElementById('add-item-row');
      const taxLabel = document.getElementById('tax-label');

      function setNames() {
        [...tableBody.querySelectorAll('tr')].forEach((row, index) => {
          row.querySelector('.row-no').textContent = index + 1;

          const fields = {
            '.product-select': `items[${index}][product_id]`,
            '.item-name': `items[${index}][item_name]`,
            '.item-description': `items[${index}][description]`,
            '.item-model': `items[${index}][model_number]`,
            '.item-hsn': `items[${index}][hsn_code]`,
            '.item-qty': `items[${index}][qty]`,
            '.item-unit': `items[${index}][unit_name]`,
            '.item-rate': `items[${index}][unit_price]`,
            '.item-discount': `items[${index}][discount_percent]`,
            '.item-tax': `items[${index}][tax_percent]`,
            '.item-tax-type': `items[${index}][tax_type]`,
          };

          Object.entries(fields).forEach(([selector, name]) => {
            const el = row.querySelector(selector);
            if (el) el.name = name;
          });

          const taxType = row.querySelector('.item-tax-type');
          if (taxType) taxType.value = taxLabel.value;
        });
      }

      function fillFromProduct(row) {
        const select = row.querySelector('.product-select');
        const option = select.options[select.selectedIndex];
        if (!option || !option.value) return;

        row.querySelector('.item-name').value = option.dataset.name || '';
        row.querySelector('.item-description').value = option.dataset.description || '';
        row.querySelector('.item-model').value = option.dataset.model || '';
        row.querySelector('.item-hsn').value = option.dataset.hsn || '';
        row.querySelector('.item-unit').value = option.dataset.unit || 'NOS';
        row.querySelector('.item-rate').value = option.dataset.rate || 0;
        row.querySelector('.item-tax').value = option.dataset.tax || 0;

        calculateRow(row);
        calculateSummary();
      }

      function calculateRow(row) {
        const qty = parseInt(row.querySelector('.item-qty')?.value || 0, 10) || 0;
        const rate = parseFloat(row.querySelector('.item-rate')?.value || 0);
        const discount = parseFloat(row.querySelector('.item-discount')?.value || 0);
        const tax = parseFloat(row.querySelector('.item-tax')?.value || 0);

        const base = qty * rate;
        const discountAmt = (base * discount) / 100;
        const afterDiscount = base - discountAmt;
        const taxAmt = (afterDiscount * tax) / 100;
        const lineTotal = afterDiscount + taxAmt;

        const amount = row.querySelector('.item-amount');
        if (amount) amount.value = lineTotal.toFixed(2);
      }

      function calculateSummary() {
        let subtotal = 0;
        let discountTotal = 0;
        let taxTotal = 0;
        let grand = 0;

        [...tableBody.querySelectorAll('tr')].forEach(row => {
          const qty = parseInt(row.querySelector('.item-qty')?.value || 0, 10) || 0;
          const rate = parseFloat(row.querySelector('.item-rate')?.value || 0);
          const discount = parseFloat(row.querySelector('.item-discount')?.value || 0);
          const tax = parseFloat(row.querySelector('.item-tax')?.value || 0);

          const base = qty * rate;
          const discountAmt = (base * discount) / 100;
          const afterDiscount = base - discountAmt;
          const taxAmt = (afterDiscount * tax) / 100;
          const lineTotal = afterDiscount + taxAmt;

          subtotal += base;
          discountTotal += discountAmt;
          taxTotal += taxAmt;
          grand += lineTotal;
        });

        document.getElementById('summary-subtotal').textContent = subtotal.toFixed(2);
        document.getElementById('summary-discount').textContent = discountTotal.toFixed(2);
        document.getElementById('summary-tax').textContent = taxTotal.toFixed(2);
        document.getElementById('summary-grand').textContent = Math.round(grand).toFixed(2);
      }

      addRowBtn?.addEventListener('click', () => {
        const template = document.getElementById('item-row-template');
        const clone = template.content.cloneNode(true);
        tableBody.appendChild(clone);
        setNames();
        calculateSummary();
      });

      tableBody?.addEventListener('change', (e) => {
        const row = e.target.closest('tr');
        if (!row) return;

        if (e.target.classList.contains('product-select')) {
          fillFromProduct(row);
        }

        if (e.target.classList.contains('calc-trigger')) {
          calculateRow(row);
          calculateSummary();
        }
      });

      tableBody?.addEventListener('input', (e) => {
        const row = e.target.closest('tr');
        if (!row) return;

        if (e.target.classList.contains('calc-trigger')) {
          calculateRow(row);
          calculateSummary();
        }
      });

      tableBody?.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove-row');
        if (!btn) return;

        if (tableBody.querySelectorAll('tr').length > 1) {
          btn.closest('tr').remove();
          setNames();
          calculateSummary();
        }
      });

      taxLabel?.addEventListener('change', () => setNames());

      setNames();
      [...tableBody.querySelectorAll('tr')].forEach(calculateRow);
      calculateSummary();
    })();
  </script>
@endpush
