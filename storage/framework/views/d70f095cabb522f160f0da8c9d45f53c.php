<?php
  $isEdit = $challan->exists;
  $selectedBranch = old('branch_id', $challan->branch_id ?? $branches->first()?->id);
  $formItems = old('items');

  if ($formItems === null) {
      $formItems = $isEdit
           ? $challan->items->map(fn ($item) => $item->only([
              'invoice_item_id', 'product_id', 'is_manual', 'item_name', 'description', 'hsn_code', 'qty', 'unit_name', 'unit_price', 'tax_percent'
          ]))->all()
          : [[
              'product_id' => null,
              'invoice_item_id' => null,
              'is_manual' => true,
              'item_name' => '',
              'description' => '',
              'hsn_code' => '',
              'qty' => 1,
              'unit_name' => 'NOS',
              'unit_price' => 0,
              'tax_percent' => 0,
          ]];
  }
?>

<input type="hidden" name="submission_key" value="<?php echo e(old('submission_key', $challan->submission_key)); ?>">

<div class="row g-4">
  <div class="col-12"><?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

  <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <h4 class="mb-1"><?php echo e($isEdit ? 'Edit' : 'Create'); ?> Delivery Challan</h4>
      <p class="text-muted mb-0">Dispatch part or all of an invoice while tracking its remaining quantities.</p>
    </div>
    <a href="<?php echo e(route('delivery-challans.index')); ?>" class="btn btn-label-secondary">Back</a>
  </div>

  <div class="col-xl-8">
    <div class="card mb-4">
      <div class="card-header border-bottom"><h5 class="mb-0">Challan & recipient</h5></div>
      <div class="card-body pt-4">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Branch <span class="text-danger">*</span></label>
            <select name="branch_id" id="challan_branch_id" class="form-select" required>
              <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($branch->id); ?>" <?php if((string) $selectedBranch === (string) $branch->id): echo 'selected'; endif; ?>>
                  <?php echo e($branch->name); ?>

                </option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>
          <div class="col-md-8">
            <label class="form-label">Invoice Number <span class="text-danger">*</span></label>
            <select name="invoice_id" id="challan_invoice_id" class="form-select" required>
              <option value="">Select invoice</option>
              <?php $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($invoice->id); ?>" data-branch="<?php echo e($invoice->branch_id); ?>"
                  <?php if((string) old('invoice_id', $challan->invoice_id) === (string) $invoice->id): echo 'selected'; endif; ?>>
                  <?php echo e($invoice->document_no); ?> — <?php echo e($invoice->customer_name); ?>

                </option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <small class="text-muted">Selecting an invoice loads customer, address, item, and remaining dispatch details.</small>
          </div>
          <div class="col-md-4">
            <label class="form-label">Date <span class="text-danger">*</span></label>
            <input type="date" name="challan_date" class="form-control"
              value="<?php echo e(old('challan_date', optional($challan->challan_date)->format('Y-m-d') ?? now()->format('Y-m-d'))); ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Purpose <span class="text-danger">*</span></label>
            <select name="purpose" class="form-select" required>
              <?php $__currentLoopData = \App\Models\DeliveryChallan::PURPOSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($value); ?>" <?php if(old('purpose', $challan->purpose) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Existing customer</label>
            <select name="customer_id" id="challan_customer_id" class="form-select">
              <option value="">Manual recipient</option>
              <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($customer->id); ?>"
                  data-branch="<?php echo e($customer->branch_id); ?>"
                  data-name="<?php echo e($customer->company_name ?: $customer->name); ?>"
                  data-phone="<?php echo e($customer->phone); ?>"
                  data-gstin="<?php echo e($customer->gstin); ?>"
                  data-address="<?php echo e($customer->shipping_address ?: $customer->billing_address); ?>"
                  data-state="<?php echo e($customer->state); ?>"
                  <?php if((string) old('customer_id', $challan->customer_id) === (string) $customer->id): echo 'selected'; endif; ?>>
                  <?php echo e($customer->company_name ?: $customer->name); ?>

                </option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Recipient name <span class="text-danger">*</span></label>
            <input type="text" name="recipient_name" id="recipient_name" class="form-control"
              value="<?php echo e(old('recipient_name', $challan->recipient_name)); ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Phone</label>
            <input type="text" name="recipient_phone" id="recipient_phone" class="form-control"
              value="<?php echo e(old('recipient_phone', $challan->recipient_phone)); ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">GSTIN</label>
            <input type="text" name="recipient_gstin" id="recipient_gstin" class="form-control text-uppercase"
              maxlength="15" value="<?php echo e(old('recipient_gstin', $challan->recipient_gstin)); ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <?php $__currentLoopData = \App\Models\DeliveryChallan::STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($value); ?>" <?php if(old('status', $challan->status) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">Delivery address <span class="text-danger">*</span></label>
            <textarea name="delivery_address" id="delivery_address" class="form-control" rows="2" required><?php echo e(old('delivery_address', $challan->delivery_address)); ?></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">Bill To Address</label>
            <textarea name="billing_address" id="billing_address" class="form-control" rows="3"><?php echo e(old('billing_address', $challan->billing_address)); ?></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">Shipping Address</label>
            <textarea name="shipping_address" id="shipping_address" class="form-control" rows="3"><?php echo e(old('shipping_address', $challan->shipping_address)); ?></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">Dispatch Address</label>
            <textarea name="dispatch_address" id="dispatch_address" class="form-control" rows="3"><?php echo e(old('dispatch_address', $challan->dispatch_address)); ?></textarea>
          </div>
          <div class="col-md-4">
            <label class="form-label">Place / City <span class="text-danger">*</span></label>
            <input type="text" name="to_place" class="form-control" value="<?php echo e(old('to_place', $challan->to_place)); ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">State <span class="text-danger">*</span></label>
            <input type="text" name="to_state" id="to_state" class="form-control"
              value="<?php echo e(old('to_state', $challan->to_state)); ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label">State code</label>
            <input type="text" maxlength="2" name="to_state_code" class="form-control text-uppercase"
              placeholder="TN or 33" value="<?php echo e(old('to_state_code', $challan->to_state_code)); ?>">
          </div>
          <div class="col-md-2">
            <label class="form-label">PIN code</label>
            <input type="text" inputmode="numeric" maxlength="6" name="to_pincode" class="form-control"
              value="<?php echo e(old('to_pincode', $challan->to_pincode)); ?>">
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header border-bottom d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Items</h5>
        <button type="button" id="add_challan_item" class="btn btn-sm btn-primary">
          <i class="icon-base ti tabler-plus me-1"></i>Add item
        </button>
      </div>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="min-width: 180px;">Product</th>
              <th style="min-width: 180px;">Item name</th>
              <th>HSN</th>
              <th>Qty</th>
              <th>Unit</th>
              <th>Value</th>
              <th>Tax %</th>
              <th>Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="challan_items">
            <?php $__currentLoopData = $formItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <?php echo $__env->make('admin.delivery-challans._item-row', ['index' => $index, 'line' => $line], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </tbody>
          <tfoot>
            <tr>
              <th colspan="7" class="text-end">Grand Total</th>
              <th id="challan_grand_total">0.00</th>
              <th></th>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="card mb-4">
      <div class="card-header border-bottom"><h5 class="mb-0">Transport</h5></div>
      <div class="card-body pt-4">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Mode</label>
            <select name="transport_mode" class="form-select">
              <?php $__currentLoopData = ['road' => 'Road', 'rail' => 'Rail', 'air' => 'Air', 'ship' => 'Ship']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($value); ?>" <?php if(old('transport_mode', $challan->transport_mode) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Distance (km)</label>
            <input type="number" min="1" max="4000" name="distance_km" class="form-control"
              value="<?php echo e(old('distance_km', $challan->distance_km)); ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Transporter name</label>
            <input type="text" name="transporter_name" class="form-control"
              value="<?php echo e(old('transporter_name', $challan->transporter_name)); ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Transporter GSTIN / ID</label>
            <input type="text" name="transporter_id" class="form-control text-uppercase"
              value="<?php echo e(old('transporter_id', $challan->transporter_id)); ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Document no.</label>
            <input type="text" name="transport_document_no" class="form-control"
              value="<?php echo e(old('transport_document_no', $challan->transport_document_no)); ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Document date</label>
            <input type="date" name="transport_document_date" class="form-control"
              value="<?php echo e(old('transport_document_date', optional($challan->transport_document_date)->format('Y-m-d'))); ?>">
          </div>
          <div class="col-md-7">
            <label class="form-label">Vehicle no.</label>
            <input type="text" name="vehicle_no" class="form-control text-uppercase"
              value="<?php echo e(old('vehicle_no', $challan->vehicle_no)); ?>">
          </div>
          <div class="col-md-5">
            <label class="form-label">Vehicle type</label>
            <select name="vehicle_type" class="form-select">
              <option value="regular" <?php if(old('vehicle_type', $challan->vehicle_type) === 'regular'): echo 'selected'; endif; ?>>Regular</option>
              <option value="odc" <?php if(old('vehicle_type', $challan->vehicle_type) === 'odc'): echo 'selected'; endif; ?>>ODC</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-body">
        <label class="form-label">Notes</label>
        <textarea name="notes" class="form-control mb-3" rows="3"><?php echo e(old('notes', $challan->notes)); ?></textarea>
        <label class="form-label">Terms</label>
        <textarea name="terms" class="form-control" rows="3"><?php echo e(old('terms', $challan->terms)); ?></textarea>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-lg w-100">
      <?php echo e($isEdit ? 'Update Challan' : 'Save Challan'); ?>

    </button>
  </div>
</div>

<template id="challan_item_template">
  <?php echo $__env->make('admin.delivery-challans._item-row', [
      'index' => '__INDEX__',
      'line' => ['product_id' => null, 'item_name' => '', 'description' => '', 'hsn_code' => '', 'qty' => 1, 'unit_name' => 'NOS', 'unit_price' => 0, 'tax_percent' => 0],
  ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</template>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const body = document.getElementById('challan_items');
      const template = document.getElementById('challan_item_template');
      const branchSelect = document.getElementById('challan_branch_id');
      const customerSelect = document.getElementById('challan_customer_id');
      const invoiceSelect = document.getElementById('challan_invoice_id');
      const invoiceDataUrl = <?php echo json_encode(route('delivery-challans.invoice-data', ['invoice' => '__INVOICE__']), 512) ?>;

      const calculate = function() {
        let grandTotal = 0;
        body.querySelectorAll('.challan-item-row').forEach(function(row) {
          const qty = Number(row.querySelector('.item-qty').value || 0);
          const price = Number(row.querySelector('.item-price').value || 0);
          const tax = Number(row.querySelector('.item-tax').value || 0);
          const lineTotal = qty * price * (1 + tax / 100);
          row.querySelector('.item-total').textContent = lineTotal.toFixed(2);
          grandTotal += lineTotal;
        });
        document.getElementById('challan_grand_total').textContent = grandTotal.toFixed(2);
      };

      const configureRow = function(row) {
        const product = row.querySelector('.product-select');
        const syncProduct = function() {
          const option = product.options[product.selectedIndex];
          row.querySelector('.invoice-item-id').value = '';
          row.querySelector('.manual-item').value = '1';
          row.querySelector('.item-qty').removeAttribute('max');
          row.querySelector('.remaining-qty').textContent = 'Manual item';
          if (!option || !option.value) return;
          row.querySelector('.item-name').value = option.dataset.name || '';
          row.querySelector('.item-hsn').value = option.dataset.hsn || '';
          row.querySelector('.item-unit').value = option.dataset.unit || 'NOS';
          row.querySelector('.item-price').value = option.dataset.price || 0;
          row.querySelector('.item-tax').value = option.dataset.tax || 0;
          calculate();
        };

        product.addEventListener('change', syncProduct);
        row.querySelectorAll('input').forEach(input => input.addEventListener('input', calculate));
        row.querySelector('.remove-item').addEventListener('click', function() {
          if (body.querySelectorAll('.challan-item-row').length === 1) return;
          row.remove();
          calculate();
        });
      };

      const addInvoiceRow = function(item) {
        const index = `${Date.now()}${Math.floor(Math.random() * 1000)}`;
        body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
        const row = body.lastElementChild;
        configureRow(row);
        row.querySelector('.invoice-item-id').value = item.invoice_item_id || '';
        row.querySelector('.manual-item').value = item.invoice_item_id ? '0' : '1';
        row.querySelector('.product-select').value = item.product_id || '';
        row.querySelector('.item-name').value = item.item_name || '';
        row.querySelector('[name$="[description]"]').value = item.description || '';
        row.querySelector('.item-hsn').value = item.hsn_code || '';
        row.querySelector('.item-qty').value = item.remaining_qty || 0;
        if (item.invoice_item_id) {
          row.querySelector('.item-qty').max = item.remaining_qty || 0;
          row.querySelector('.remaining-qty').textContent = `Remaining: ${Number(item.remaining_qty || 0).toFixed(3)}`;
        } else {
          row.querySelector('.item-qty').removeAttribute('max');
          row.querySelector('.remaining-qty').textContent = 'Manual item';
        }
        row.querySelector('.item-unit').value = item.unit_name || 'NOS';
        row.querySelector('.item-price').value = item.unit_price || 0;
        row.querySelector('.item-tax').value = item.tax_percent || 0;
        calculate();
      };

      const loadInvoice = async function() {
        if (!invoiceSelect.value) return;
        const response = await fetch(invoiceDataUrl.replace('__INVOICE__', invoiceSelect.value), {
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!response.ok) throw new Error('Unable to load the selected invoice.');
        const invoice = await response.json();
        branchSelect.value = invoice.branch_id || '';
        customerSelect.value = invoice.customer_id || '';
        document.getElementById('recipient_name').value = invoice.customer_name || '';
        document.getElementById('recipient_phone').value = invoice.customer_phone || '';
        document.getElementById('recipient_gstin').value = invoice.customer_gstin || '';
        document.getElementById('billing_address').value = invoice.billing_address || '';
        document.getElementById('shipping_address').value = invoice.shipping_address || '';
        document.getElementById('dispatch_address').value = invoice.dispatch_address || '';
        document.getElementById('delivery_address').value = invoice.dispatch_address || invoice.shipping_address || invoice.billing_address || '';
        document.getElementById('to_state').value = invoice.customer_state || '';
        body.innerHTML = '';
        invoice.items.filter(item => Number(item.remaining_qty) > 0).forEach(addInvoiceRow);
        if (!body.children.length) addInvoiceRow({ is_manual: true, qty: 1, remaining_qty: 1 });
        filterByBranch();
        calculate();
      };

      const filterByBranch = function() {
        const branchId = branchSelect.value;
        invoiceSelect.querySelectorAll('option[data-branch]').forEach(function(option) {
          option.disabled = option.dataset.branch !== branchId;
        });
        document.querySelectorAll('.product-select option[data-branch]').forEach(function(option) {
          option.disabled = option.dataset.branch !== branchId;
        });
        customerSelect.querySelectorAll('option[data-branch]').forEach(function(option) {
          option.disabled = option.dataset.branch && option.dataset.branch !== branchId;
        });
      };

      body.querySelectorAll('.challan-item-row').forEach(configureRow);
      document.getElementById('add_challan_item').addEventListener('click', function() {
        const index = Date.now();
        body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
        configureRow(body.lastElementChild);
        filterByBranch();
      });

      branchSelect.addEventListener('change', filterByBranch);
      invoiceSelect.addEventListener('change', function() {
        loadInvoice().catch(error => window.alert(error.message));
      });
      customerSelect.addEventListener('change', function() {
        const option = customerSelect.options[customerSelect.selectedIndex];
        if (!option || !option.value) return;
        document.getElementById('recipient_name').value = option.dataset.name || '';
        document.getElementById('recipient_phone').value = option.dataset.phone || '';
        document.getElementById('recipient_gstin').value = option.dataset.gstin || '';
        document.getElementById('delivery_address').value = option.dataset.address || '';
        document.getElementById('to_state').value = option.dataset.state || '';
      });

      filterByBranch();
      calculate();
    });
  </script>
<?php $__env->stopSection(); ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/delivery-challans/_form.blade.php ENDPATH**/ ?>