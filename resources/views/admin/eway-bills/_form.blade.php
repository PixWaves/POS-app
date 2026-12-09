@php
  $isEdit = $ewayBill->exists;
  $selectedBranch = old('branch_id', $ewayBill->branch_id ?? $branches->first()?->id);
  $formItems = old('items');
  if ($formItems === null) {
      $formItems = $isEdit
          ? $ewayBill->items->map(fn ($item) => $item->only(['invoice_item_id', 'product_id', 'is_manual', 'item_name', 'description', 'hsn_code', 'qty', 'unit_name', 'unit_price', 'taxable_value', 'tax_percent']))->all()
          : [['invoice_item_id' => null, 'product_id' => null, 'is_manual' => true, 'item_name' => '', 'description' => '', 'hsn_code' => '', 'qty' => 1, 'unit_name' => 'NOS', 'unit_price' => 0, 'taxable_value' => 0, 'tax_percent' => 0]];
  }
@endphp

<input type="hidden" name="submission_key" value="{{ old('submission_key', $ewayBill->submission_key) }}">
<div class="row g-4">
  <div class="col-12">@include('components.app-alerts')</div>
  <div class="col-12 d-flex justify-content-between align-items-center">
    <div><h4 class="mb-1">{{ $isEdit ? 'Edit' : 'Create' }} E-Way Bill</h4><p class="text-muted mb-0">Prepare a shipment from a tax invoice.</p></div>
    <a href="{{ route('eway-bills.index') }}" class="btn btn-label-secondary">Back</a>
  </div>

  <div class="col-xl-8">
    <div class="card mb-4"><div class="card-header border-bottom"><h5 class="mb-0">Invoice & recipient</h5></div><div class="card-body pt-4"><div class="row g-3">
      <div class="col-md-4"><label class="form-label">Branch</label><select name="branch_id" id="eway_branch_id" class="form-select" required>
        @foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected((string) $selectedBranch === (string) $branch->id)>{{ $branch->name }}</option>@endforeach
      </select></div>
      <div class="col-md-8"><label class="form-label">Invoice Number <span class="text-danger">*</span></label><select name="invoice_id" id="eway_invoice_id" class="form-select" required>
        <option value="">Select invoice</option>@foreach ($invoices as $invoice)<option value="{{ $invoice->id }}" data-branch="{{ $invoice->branch_id }}" @selected((string) old('invoice_id', $ewayBill->invoice_id) === (string) $invoice->id)>{{ $invoice->document_no }} — {{ $invoice->customer_name }}</option>@endforeach
      </select></div>
      <div class="col-md-4"><label class="form-label">Document Date</label><input type="date" name="document_date" class="form-control" value="{{ old('document_date', optional($ewayBill->document_date)->format('Y-m-d') ?: now()->format('Y-m-d')) }}" required></div>
      <div class="col-md-4"><label class="form-label">Customer</label><input name="customer_name" id="eway_customer_name" class="form-control" value="{{ old('customer_name', $ewayBill->customer_name) }}" required></div>
      <div class="col-md-4"><label class="form-label">Phone</label><input name="customer_phone" id="eway_customer_phone" class="form-control" value="{{ old('customer_phone', $ewayBill->customer_phone) }}"></div>
      <div class="col-md-4"><label class="form-label">GSTIN</label><input name="customer_gstin" id="eway_customer_gstin" class="form-control text-uppercase" value="{{ old('customer_gstin', $ewayBill->customer_gstin) }}"></div>
      <div class="col-md-4"><label class="form-label">Place / City</label><input name="to_place" id="eway_to_place" class="form-control" value="{{ old('to_place', $ewayBill->to_place) }}" required></div>
      <div class="col-md-4"><label class="form-label">State</label><input name="to_state" id="eway_to_state" class="form-control" value="{{ old('to_state', $ewayBill->to_state) }}" required></div>
      <div class="col-md-3"><label class="form-label">State Code</label><input name="to_state_code" id="eway_to_state_code" maxlength="2" class="form-control" value="{{ old('to_state_code', $ewayBill->to_state_code) }}" required></div>
      <div class="col-md-3"><label class="form-label">PIN Code</label><input name="to_pincode" id="eway_to_pincode" maxlength="6" class="form-control" value="{{ old('to_pincode', $ewayBill->to_pincode) }}" required></div>
      <div class="col-md-4"><label class="form-label">Bill To Address</label><textarea name="billing_address" id="eway_billing_address" class="form-control" rows="3">{{ old('billing_address', $ewayBill->billing_address) }}</textarea></div>
      <div class="col-md-4"><label class="form-label">Shipping Address</label><textarea name="shipping_address" id="eway_shipping_address" class="form-control" rows="3">{{ old('shipping_address', $ewayBill->shipping_address) }}</textarea></div>
      <div class="col-md-4"><label class="form-label">Dispatch Address</label><textarea name="dispatch_address" id="eway_dispatch_address" class="form-control" rows="3">{{ old('dispatch_address', $ewayBill->dispatch_address) }}</textarea></div>
    </div></div></div>

    <div class="card"><div class="card-header border-bottom d-flex justify-content-between"><h5 class="mb-0">Shipment items</h5><button type="button" id="add_eway_item" class="btn btn-sm btn-primary">Add item</button></div>
      <div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Product</th><th>Item</th><th>HSN</th><th>Qty</th><th>Unit</th><th>Rate</th><th>Tax %</th><th>Total</th><th></th></tr></thead>
      <tbody id="eway_items">@foreach ($formItems as $index => $line) @include('admin.eway-bills._item-row', compact('index', 'line')) @endforeach</tbody>
      <tfoot><tr><th colspan="7" class="text-end">Invoice value</th><th id="eway_total">0.00</th><th></th></tr></tfoot></table></div>
    </div>
  </div>

  <div class="col-xl-4"><div class="card mb-4"><div class="card-header border-bottom"><h5 class="mb-0">Transport</h5></div><div class="card-body"><div class="row g-3">
    <div class="col-md-6"><label class="form-label">Mode</label><select name="transport_mode" class="form-select">@foreach (['road'=>'Road','rail'=>'Rail','air'=>'Air','ship'=>'Ship'] as $value=>$label)<option value="{{ $value }}" @selected(old('transport_mode', $ewayBill->transport_mode) === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-6"><label class="form-label">Distance (km)</label><input type="number" min="1" max="4000" name="distance_km" class="form-control" value="{{ old('distance_km', $ewayBill->distance_km) }}" required></div>
    <div class="col-12"><label class="form-label">Transporter Name</label><input name="transporter_name" class="form-control" value="{{ old('transporter_name', $ewayBill->transporter_name) }}"></div>
    <div class="col-12"><label class="form-label">Transporter GSTIN / ID</label><input name="transporter_id" class="form-control text-uppercase" value="{{ old('transporter_id', $ewayBill->transporter_id) }}"></div>
    <div class="col-md-6"><label class="form-label">Document No.</label><input name="transport_document_no" class="form-control" value="{{ old('transport_document_no', $ewayBill->transport_document_no) }}"></div>
    <div class="col-md-6"><label class="form-label">Document Date</label><input type="date" name="transport_document_date" class="form-control" value="{{ old('transport_document_date', optional($ewayBill->transport_document_date)->format('Y-m-d')) }}"></div>
    <div class="col-md-7"><label class="form-label">Vehicle No.</label><input name="vehicle_no" class="form-control text-uppercase" value="{{ old('vehicle_no', $ewayBill->vehicle_no) }}"></div>
    <div class="col-md-5"><label class="form-label">Vehicle Type</label><select name="vehicle_type" class="form-select"><option value="regular" @selected(old('vehicle_type', $ewayBill->vehicle_type)==='regular')>Regular</option><option value="odc" @selected(old('vehicle_type', $ewayBill->vehicle_type)==='odc')>ODC</option></select></div>
  </div></div></div><button class="btn btn-primary btn-lg w-100">{{ $isEdit ? 'Update E-Way Bill' : 'Save E-Way Bill' }}</button></div>
</div>

<template id="eway_item_template">@include('admin.eway-bills._item-row', ['index'=>'__INDEX__','line'=>['invoice_item_id'=>null,'product_id'=>null,'is_manual'=>true,'item_name'=>'','description'=>'','hsn_code'=>'','qty'=>1,'unit_name'=>'NOS','unit_price'=>0,'taxable_value'=>0,'tax_percent'=>0]])</template>

@section('page-script')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const body = document.getElementById('eway_items'); const template = document.getElementById('eway_item_template');
  const invoiceSelect = document.getElementById('eway_invoice_id'); const branchSelect = document.getElementById('eway_branch_id');
  const isEdit = @json($isEdit); const url = @json(route('eway-bills.invoice-data', ['invoice'=>'__INVOICE__']));
  const filterByBranch = () => {
    const branchId = String(branchSelect.value || '');
    invoiceSelect.querySelectorAll('option[data-branch]').forEach(option => {
      option.disabled = Boolean(branchId) && option.dataset.branch !== branchId;
    });
    document.querySelectorAll('.product-select option[data-branch]').forEach(option => {
      option.disabled = Boolean(branchId) && option.dataset.branch !== branchId;
    });
  };
  const syncLinkedPricing = row => {
    const invoiceItemId = row.querySelector('.invoice-item-id').value;
    const qty = Number(row.querySelector('.item-qty').value || 0);
    const taxable = Number(row.querySelector('.item-taxable').value || 0);
    const linked = Boolean(invoiceItemId) && qty > 0;
    row.dataset.invoicePricing = linked ? '1' : '0';
    row.dataset.taxablePerUnit = linked ? String(taxable / qty) : '';
    row.querySelector('.item-price').readOnly = linked;
    row.querySelector('.item-tax').readOnly = linked;
  };
  const calculate = () => {
    let total = 0;
    body.querySelectorAll('.eway-item-row').forEach(row => {
      const qty = Number(row.querySelector('.item-qty').value || 0);
      const rate = Number(row.querySelector('.item-price').value || 0);
      const tax = Number(row.querySelector('.item-tax').value || 0);
      const linkedTaxable = Number(row.dataset.taxablePerUnit || 0);
      const taxable = row.dataset.invoicePricing === '1' ? qty * linkedTaxable : qty * rate;
      const line = taxable * (1 + tax / 100);
      row.querySelector('.item-taxable').value = taxable.toFixed(2);
      row.querySelector('.item-total').textContent = line.toFixed(2);
      total += line;
    });
    document.getElementById('eway_total').textContent = total.toFixed(2);
  };
  const configure = row => {
    const product = row.querySelector('.product-select');
    syncLinkedPricing(row);
    product.addEventListener('change', () => {
      const option = product.selectedOptions[0];
      row.querySelector('.invoice-item-id').value = '';
      row.querySelector('.manual-item').value = '1';
      row.dataset.invoicePricing = '0';
      row.dataset.taxablePerUnit = '';
      row.querySelector('.item-price').readOnly = false;
      row.querySelector('.item-tax').readOnly = false;
      if (!option?.value) {
        calculate();
        return;
      }
      row.querySelector('.item-name').value = option.dataset.name || '';
      row.querySelector('.item-hsn').value = option.dataset.hsn || '';
      row.querySelector('.item-unit').value = option.dataset.unit || 'NOS';
      row.querySelector('.item-price').value = option.dataset.price || 0;
      row.querySelector('.item-tax').value = option.dataset.tax || 0;
      calculate();
    });
    row.querySelectorAll('input').forEach(input => input.addEventListener('input', calculate));
    row.querySelector('.remove-item').addEventListener('click', () => {
      if (body.children.length > 1) {
        row.remove();
        calculate();
      }
    });
  };
  const add = item => {
    const index = `${Date.now()}${Math.floor(Math.random() * 1000)}`;
    body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
    const row = body.lastElementChild;
    row.querySelector('.invoice-item-id').value = item.invoice_item_id || '';
    row.querySelector('.manual-item').value = item.invoice_item_id ? '0' : '1';
    row.querySelector('.product-select').value = item.product_id || '';
    row.querySelector('.item-name').value = item.item_name || '';
    row.querySelector('.item-description').value = item.description || '';
    row.querySelector('.item-hsn').value = item.hsn_code || '';
    row.querySelector('.item-qty').value = item.qty || 1;
    row.querySelector('.item-unit').value = item.unit_name || 'NOS';
    row.querySelector('.item-price').value = item.unit_price || 0;
    row.querySelector('.item-taxable').value = item.taxable_value || 0;
    row.querySelector('.item-tax').value = item.tax_percent || 0;
    configure(row);
    calculate();
  };
  const loadInvoice = async () => {
    if (!invoiceSelect.value) return;
    const response = await fetch(url.replace('__INVOICE__', invoiceSelect.value), {headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
    if (!response.ok) throw new Error('Unable to load invoice.');
    const invoice = await response.json();
    branchSelect.value = invoice.branch_id || '';
    filterByBranch();
    document.getElementById('eway_customer_name').value = invoice.customer_name || '';
    document.getElementById('eway_customer_phone').value = invoice.customer_phone || '';
    document.getElementById('eway_customer_gstin').value = invoice.customer_gstin || '';
    document.getElementById('eway_to_state').value = invoice.customer_state || '';
    document.getElementById('eway_to_state_code').value = String(invoice.customer_gstin || '').slice(0, 2);
    document.getElementById('eway_billing_address').value = invoice.billing_address || '';
    document.getElementById('eway_shipping_address').value = invoice.shipping_address || '';
    document.getElementById('eway_dispatch_address').value = invoice.dispatch_address || '';
    const address = invoice.dispatch_address || invoice.shipping_address || invoice.billing_address || '';
    const pincode = String(address).match(/\b[1-9][0-9]{5}\b/);
    document.getElementById('eway_to_pincode').value = pincode ? pincode[0] : '';
    body.innerHTML = '';
    if (invoice.items.length) invoice.items.forEach(add); else add({});
    filterByBranch();
    calculate();
  };
  body.querySelectorAll('.eway-item-row').forEach(configure); document.getElementById('add_eway_item').addEventListener('click',()=>{add({});filterByBranch();}); invoiceSelect.addEventListener('change',()=>loadInvoice().catch(error=>window.alert(error.message))); branchSelect.addEventListener('change', filterByBranch); filterByBranch(); calculate();
});
</script>
@endsection
