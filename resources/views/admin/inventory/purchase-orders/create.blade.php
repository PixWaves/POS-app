@extends('layouts/layoutMaster')

@section('title', $purchaseOrder ? 'Edit Purchase Order' : 'Create Purchase Order')

@section('content')
  @php
    $productOptions = $availableProducts
        ->map(
            fn($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'item_code' => $product->item_code,
                'model_no' => $product->model_no,
                'purchase_price' => (float) ($product->purchase_price ?? 0),
            ],
        )
        ->values();
  @endphp

  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    @if ($setupRequired)
      <div class="col-12">
        <div class="alert alert-warning mb-0">
          Purchase order tables are not migrated yet. You can review this draft, but saving requires
          <code>php artisan migrate</code>.
        </div>
      </div>
    @endif

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <h4 class="mb-1">{{ $purchaseOrder ? 'Edit Purchase Order' : 'Create Purchase Order' }}</h4>
          <p class="text-muted mb-0">Prepare branch-wise purchase orders from low stock items.</p>
        </div>
        <a href="{{ route('admin.inventory.purchase-orders.index') }}" class="btn btn-label-secondary">Back</a>
      </div>
    </div>

    <div class="col-12">
      <form method="POST"
        action="{{ $purchaseOrder ? route('admin.inventory.purchase-orders.update', $purchaseOrder->id) : route('admin.inventory.purchase-orders.store') }}">
        @csrf
        @if ($purchaseOrder)
          @method('PUT')
        @endif

        <div class="card border shadow-none mb-4">
          <div class="card-header border-bottom">
            <h5 class="mb-0">Purchase Order Details</h5>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-3">
                <label class="form-label">PO Number</label>
                <input type="text" class="form-control" value="{{ $poNumber }}" readonly>
              </div>
              <div class="col-md-3">
                <label class="form-label">PO Date</label>
                <input type="date" name="po_date" class="form-control"
                  value="{{ old('po_date', optional($purchaseOrder?->po_date)->format('Y-m-d') ?: now()->toDateString()) }}" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select" required>
                  <option value="">Select Branch</option>
                  @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) $selectedBranchId === (string) $branch->id)>
                      {{ $branch->name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                  @foreach (['draft', 'ordered', 'received', 'cancelled'] as $status)
                    <option value="{{ $status }}"
                      @selected(old('status', $purchaseOrder?->status ?? 'ordered') === $status)>
                      {{ ucfirst($status) }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Vendor Name</label>
                <input type="text" name="vendor_name" class="form-control"
                  value="{{ old('vendor_name', $purchaseOrder?->vendor_name ?? '') }}" placeholder="Supplier / vendor">
              </div>
              <div class="col-md-6">
                <label class="form-label">Remarks</label>
                <input type="text" name="remarks" class="form-control"
                  value="{{ old('remarks', $purchaseOrder?->remarks ?? '') }}" placeholder="Notes for this purchase order">
              </div>
            </div>
          </div>
        </div>

        <div class="card border shadow-none">
          <div class="card-header border-bottom d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Purchase Items</h5>
            <button type="button" class="btn btn-sm btn-primary" id="addPoRowBtn">Add Item</button>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table align-middle" id="poItemsTable">
                <thead class="table-light">
                  <tr>
                    <th style="width: 32%">Product</th>
                    <th>Item Code</th>
                    <th>Model</th>
                    <th>Qty</th>
                    <th>Unit Cost</th>
                    <th>Amount</th>
                    <th class="text-center">#</th>
                  </tr>
                </thead>
                <tbody id="poItemsBody">
                  @foreach ($selectedItems as $index => $item)
                    <tr>
                      <td>
                        <select name="items[{{ $index }}][product_id]" class="form-select po-product-select" required>
                          <option value="">Select Product</option>
                          @foreach ($availableProducts as $product)
                            <option value="{{ $product->id }}" data-item-code="{{ $product->item_code }}"
                              data-model="{{ $product->model_no }}"
                              data-cost="{{ (float) ($product->purchase_price ?? 0) }}"
                              @selected((string) ($item['product_id'] ?? '') === (string) $product->id)>
                              {{ $product->name }}
                            </option>
                          @endforeach
                        </select>
                      </td>
                      <td><input type="text" class="form-control po-item-code-display" readonly></td>
                      <td><input type="text" class="form-control po-model-display" readonly></td>
                      <td><input type="number" step="1" min="1" name="items[{{ $index }}][qty]"
                          class="form-control po-qty-input" value="{{ $item['qty'] ?? 1 }}" required></td>
                      <td><input type="number" step="0.01" min="0" name="items[{{ $index }}][unit_cost]"
                          class="form-control po-cost-input" value="{{ $item['unit_cost'] ?? 0 }}" required></td>
                      <td><input type="text" class="form-control po-amount-display" readonly></td>
                      <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-po-row">&times;</button>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
                <tfoot>
                  <tr>
                    <th colspan="5" class="text-end">Subtotal</th>
                    <th><input type="text" class="form-control fw-semibold" id="poSubtotal" readonly></th>
                    <th></th>
                  </tr>
                </tfoot>
              </table>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
              <a href="{{ route('admin.inventory.purchase-orders.index') }}" class="btn btn-label-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary" @disabled($setupRequired)>
                {{ $purchaseOrder ? 'Update Purchase Order' : 'Save Purchase Order' }}
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const products = @json($productOptions);
      const itemsBody = document.getElementById('poItemsBody');
      const addRowBtn = document.getElementById('addPoRowBtn');
      const subtotalField = document.getElementById('poSubtotal');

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
              data-cost="${product.purchase_price}" ${selected}>${escapeHtml(product.name)}</option>
          `;
        });
        return html;
      }

      function createRow(index) {
        return `
          <tr>
            <td><select name="items[${index}][product_id]" class="form-select po-product-select" required>${buildOptions()}</select></td>
            <td><input type="text" class="form-control po-item-code-display" readonly></td>
            <td><input type="text" class="form-control po-model-display" readonly></td>
            <td><input type="number" step="1" min="1" name="items[${index}][qty]" class="form-control po-qty-input" value="1" required></td>
            <td><input type="number" step="0.01" min="0" name="items[${index}][unit_cost]" class="form-control po-cost-input" value="0" required></td>
            <td><input type="text" class="form-control po-amount-display" readonly></td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-po-row">&times;</button></td>
          </tr>
        `;
      }

      function reindexRows() {
        itemsBody.querySelectorAll('tr').forEach((row, index) => {
          row.querySelector('.po-product-select').name = `items[${index}][product_id]`;
          row.querySelector('.po-qty-input').name = `items[${index}][qty]`;
          row.querySelector('.po-cost-input').name = `items[${index}][unit_cost]`;
        });
      }

      function updateSubtotal() {
        let subtotal = 0;
        itemsBody.querySelectorAll('.po-amount-display').forEach(field => {
          subtotal += parseFloat(field.value || 0);
        });
        subtotalField.value = subtotal.toFixed(2);
      }

      function updateRow(row, forceCost = false) {
        const select = row.querySelector('.po-product-select');
        const option = select.options[select.selectedIndex];
        const itemCodeDisplay = row.querySelector('.po-item-code-display');
        const modelDisplay = row.querySelector('.po-model-display');
        const qtyInput = row.querySelector('.po-qty-input');
        const costInput = row.querySelector('.po-cost-input');
        const amountDisplay = row.querySelector('.po-amount-display');

        itemCodeDisplay.value = option?.dataset?.itemCode || '';
        modelDisplay.value = option?.dataset?.model || '';

        if (select.value && (forceCost || !costInput.value || parseFloat(costInput.value) === 0)) {
          costInput.value = Number(option?.dataset?.cost || 0).toFixed(2);
        }

        const qty = parseInt(qtyInput.value || 0, 10) || 0;
        const cost = parseFloat(costInput.value || 0);
        amountDisplay.value = (qty * cost).toFixed(2);
        updateSubtotal();
      }

      addRowBtn.addEventListener('click', function() {
        itemsBody.insertAdjacentHTML('beforeend', createRow(itemsBody.querySelectorAll('tr').length));
      });

      document.addEventListener('change', function(event) {
        if (event.target.classList.contains('po-product-select')) {
          updateRow(event.target.closest('tr'), true);
        }
      });

      document.addEventListener('input', function(event) {
        if (event.target.classList.contains('po-qty-input') || event.target.classList.contains('po-cost-input')) {
          updateRow(event.target.closest('tr'));
        }
      });

      document.addEventListener('click', function(event) {
        const removeButton = event.target.closest('.remove-po-row');
        if (!removeButton) {
          return;
        }

        if (itemsBody.querySelectorAll('tr').length <= 1) {
          alert('At least one item is required.');
          return;
        }

        removeButton.closest('tr').remove();
        reindexRows();
        updateSubtotal();
      });

      itemsBody.querySelectorAll('tr').forEach(row => updateRow(row));
      updateSubtotal();
    });
  </script>
@endsection
