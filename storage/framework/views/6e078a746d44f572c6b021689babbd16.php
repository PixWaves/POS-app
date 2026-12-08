<?php
  $rolePrefix = 'admin';

  if (auth()->user()->hasRole('Directors')) {
      $rolePrefix = 'directors';
  } elseif (auth()->user()->hasRole('Accounts')) {
      $rolePrefix = 'accounts';
  } elseif (auth()->user()->hasRole('Store Manager')) {
      $rolePrefix = 'store-manager';
  } elseif (auth()->user()->hasRole('Billing')) {
      $rolePrefix = 'billing';
  } elseif (auth()->user()->hasRole('Sales')) {
      $rolePrefix = 'sales';
  } elseif (auth()->user()->hasRole('CRM')) {
      $rolePrefix = 'crm';
  } elseif (auth()->user()->hasRole('Delivery')) {
      $rolePrefix = 'delivery';
  }

  $branchParam = request()->route('branch') ? ['branch' => request()->route('branch')] : [];
  $oldItems = old('items', [['product_id' => '', 'qty' => 1, 'unit_cost' => 0]]);
?>

<?php $__env->startSection('title', 'Create Stock Transfer'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h4 class="mb-1">Create Stock Transfer</h4>
          <p class="text-muted mb-0">Move stock from one branch to another.</p>
        </div>
        <a href="<?php echo e(route($rolePrefix . '.inventory.transfers.index', $branchParam)); ?>"
          class="btn btn-label-secondary">Back</a>
      </div>
    </div>

    <div class="col-12">
      <form method="POST" action="<?php echo e(route($rolePrefix . '.inventory.transfers.store', $branchParam)); ?>"
        id="transferForm">
        <?php echo csrf_field(); ?>

        <div class="card border shadow-none mb-4">
          <div class="card-header border-bottom">
            <h5 class="mb-0">Transfer Details</h5>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-3">
                <label class="form-label">Transfer No</label>
                <input type="text" class="form-control" value="<?php echo e($transferNo); ?>" readonly>
              </div>
              <div class="col-md-3">
                <label class="form-label">Transfer Date & Time</label>
                <input type="datetime-local" name="transfer_at" class="form-control"
                  value="<?php echo e(old('transfer_at', now()->format('Y-m-d\TH:i'))); ?>">
              </div>
              <div class="col-md-3">
                <label class="form-label">From Branch</label>
                <select name="from_branch_id" id="from_branch_id" class="form-select" required>
                  <option value="">Select Source Branch</option>
                  <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($branch->id); ?>" <?php if((string) $defaultFromBranchId === (string) $branch->id): echo 'selected'; endif; ?>>
                      <?php echo e($branch->name); ?>

                    </option>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">To Branch</label>
                <select name="to_branch_id" id="to_branch_id" class="form-select" required>
                  <option value="">Select Destination Branch</option>
                  <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($branch->id); ?>" <?php if((string) $defaultToBranchId === (string) $branch->id): echo 'selected'; endif; ?>>
                      <?php echo e($branch->name); ?>

                    </option>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Remarks</label>
                <textarea name="remarks" rows="3" class="form-control"><?php echo e(old('remarks')); ?></textarea>
              </div>
            </div>
          </div>
        </div>

        <div class="card border shadow-none">
          <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Transfer Items</h5>
            <button type="button" class="btn btn-sm btn-primary" id="addRowBtn">Add Item</button>
          </div>

          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-striped align-middle" id="itemsTable">
                <thead class="table-light">
                  <tr>
                    <th style="width:34%">Product</th>
                    <th>Item Code</th>
                    <th>Model</th>
                    <th>Qty</th>
                    <th>Unit Cost</th>
                    <th>Amount</th>
                    <th class="text-center">#</th>
                  </tr>
                </thead>
                <tbody id="itemsBody">
                  <?php $__currentLoopData = $oldItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                      <td>
                        <select name="items[<?php echo e($index); ?>][product_id]" class="form-select product-select" required>
                          <option value="">Select Product</option>
                          <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($product['id']); ?>" data-item-code="<?php echo e($product['item_code']); ?>"
                              data-model="<?php echo e($product['model_no']); ?>"
                              data-cost="<?php echo e($product['purchase_price']); ?>" data-stock="<?php echo e($product['current_stock']); ?>"
                              <?php if((string) ($item['product_id'] ?? '') === (string) $product['id']): echo 'selected'; endif; ?>>
                              <?php echo e($product['name']); ?> (Stock: <?php echo e(number_format((float) $product['current_stock'], 0)); ?>)
                            </option>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                      </td>
                      <td><input type="text" class="form-control item-code-display" readonly></td>
                      <td><input type="text" class="form-control model-display" readonly></td>
                      <td><input type="number" step="1" min="1" name="items[<?php echo e($index); ?>][qty]"
                          class="form-control qty-input" value="<?php echo e($item['qty'] ?? 1); ?>" required></td>
                      <td><input type="number" step="0.01" min="0" name="items[<?php echo e($index); ?>][unit_cost]"
                          class="form-control cost-input" value="<?php echo e($item['unit_cost'] ?? 0); ?>"></td>
                      <td><input type="text" class="form-control amount-display" readonly></td>
                      <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button>
                      </td>
                    </tr>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
                <tfoot>
                  <tr>
                    <th colspan="5" class="text-end">Total</th>
                    <th><input type="text" class="form-control fw-semibold" id="grandTotal" readonly></th>
                    <th></th>
                  </tr>
                </tfoot>
              </table>
            </div>

            <div class="mt-3 d-flex justify-content-end gap-2">
              <a href="<?php echo e(route($rolePrefix . '.inventory.transfers.index', $branchParam)); ?>"
                class="btn btn-label-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary">Save Transfer</button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const itemsBody = document.getElementById('itemsBody');
      const addRowBtn = document.getElementById('addRowBtn');
      const grandTotal = document.getElementById('grandTotal');
      const fromBranchSelect = document.getElementById('from_branch_id');
      const toBranchSelect = document.getElementById('to_branch_id');
      const branchProductsUrl = <?php echo json_encode($branchProductsUrl, 15, 512) ?>;
      let products = <?php echo json_encode($products, 15, 512) ?>;

      function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function(char) {
          return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
          }[char];
        });
      }

      function buildOptions(selectedValue = '') {
        let html = '<option value="">Select Product</option>';
        products.forEach(product => {
          const selected = String(selectedValue) === String(product.id) ? 'selected' : '';
          html += `
            <option value="${product.id}" data-item-code="${escapeHtml(product.item_code)}" data-model="${escapeHtml(product.model_no)}"
              data-cost="${product.purchase_price}" data-stock="${product.current_stock}" ${selected}>
              ${escapeHtml(product.name)} (Stock: ${Math.round(Number(product.current_stock || 0))})
            </option>
          `;
        });
        return html;
      }

      function createRow(index) {
        return `
          <tr>
            <td><select name="items[${index}][product_id]" class="form-select product-select" required>${buildOptions()}</select></td>
            <td><input type="text" class="form-control item-code-display" readonly></td>
            <td><input type="text" class="form-control model-display" readonly></td>
            <td><input type="number" step="1" min="1" name="items[${index}][qty]" class="form-control qty-input" value="1" required></td>
            <td><input type="number" step="0.01" min="0" name="items[${index}][unit_cost]" class="form-control cost-input" value="0"></td>
            <td><input type="text" class="form-control amount-display" readonly></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button></td>
          </tr>
        `;
      }

      function reindexRows() {
        itemsBody.querySelectorAll('tr').forEach((row, index) => {
          row.querySelector('.product-select').name = `items[${index}][product_id]`;
          row.querySelector('.qty-input').name = `items[${index}][qty]`;
          row.querySelector('.cost-input').name = `items[${index}][unit_cost]`;
        });
      }

      function updateGrandTotal() {
        let total = 0;
        itemsBody.querySelectorAll('.amount-display').forEach(field => {
          total += parseFloat(field.value || 0);
        });
        grandTotal.value = total.toFixed(2);
      }

      function updateRow(row, forceCost = false) {
        const select = row.querySelector('.product-select');
        const option = select.options[select.selectedIndex];
        const itemCodeDisplay = row.querySelector('.item-code-display');
        const modelDisplay = row.querySelector('.model-display');
        const qtyInput = row.querySelector('.qty-input');
        const costInput = row.querySelector('.cost-input');
        const amountDisplay = row.querySelector('.amount-display');

        itemCodeDisplay.value = option?.dataset?.itemCode || '';
        modelDisplay.value = option?.dataset?.model || '';

        if (select.value && (forceCost || !costInput.value || parseFloat(costInput.value) === 0)) {
          costInput.value = Number(option?.dataset?.cost || 0).toFixed(2);
        }

        const qty = parseInt(qtyInput.value || 0, 10) || 0;
        const cost = parseFloat(costInput.value || 0);
        amountDisplay.value = (qty * cost).toFixed(2);
        updateGrandTotal();
      }

      function refreshRowProductOptions() {
        itemsBody.querySelectorAll('tr').forEach(row => {
          const select = row.querySelector('.product-select');
          const currentValue = select.value;
          select.innerHTML = buildOptions(currentValue);
          if (!products.some(product => String(product.id) === String(currentValue))) {
            select.value = '';
          }
          updateRow(row, !select.value);
        });
      }

      async function loadProductsForBranch(branchId) {
        if (!branchId) {
          products = [];
          refreshRowProductOptions();
          return;
        }

        try {
          const response = await fetch(`${branchProductsUrl}?branch_id=${encodeURIComponent(branchId)}`, {
            headers: {
              'X-Requested-With': 'XMLHttpRequest'
            }
          });

          if (!response.ok) {
            throw new Error('Unable to load products.');
          }

          const payload = await response.json();
          products = Array.isArray(payload.products) ? payload.products : [];
          refreshRowProductOptions();
        } catch (error) {
          console.error(error);
          alert('Unable to fetch products for the selected source branch.');
        }
      }

      addRowBtn.addEventListener('click', function() {
        itemsBody.insertAdjacentHTML('beforeend', createRow(itemsBody.querySelectorAll('tr').length));
      });

      document.addEventListener('change', function(event) {
        if (event.target.classList.contains('product-select')) {
          updateRow(event.target.closest('tr'), true);
        }
      });

      document.addEventListener('input', function(event) {
        if (event.target.classList.contains('qty-input') || event.target.classList.contains('cost-input')) {
          updateRow(event.target.closest('tr'));
        }
      });

      document.addEventListener('click', function(event) {
        const removeButton = event.target.closest('.remove-row');
        if (!removeButton) {
          return;
        }

        if (itemsBody.querySelectorAll('tr').length <= 1) {
          alert('At least one item is required.');
          return;
        }

        removeButton.closest('tr').remove();
        reindexRows();
        updateGrandTotal();
      });

      fromBranchSelect.addEventListener('change', function() {
        if (this.value && this.value === toBranchSelect.value) {
          toBranchSelect.value = '';
        }
        loadProductsForBranch(this.value);
      });

      toBranchSelect.addEventListener('change', function() {
        if (this.value && this.value === fromBranchSelect.value) {
          alert('Destination branch must be different from source branch.');
          this.value = '';
        }
      });

      itemsBody.querySelectorAll('tr').forEach(row => updateRow(row, false));
      updateGrandTotal();

      if (fromBranchSelect.value) {
        loadProductsForBranch(fromBranchSelect.value);
      }
    });
  </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/transfers/create.blade.php ENDPATH**/ ?>