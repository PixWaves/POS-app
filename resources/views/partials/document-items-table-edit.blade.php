<div class="card mb-6">
  <div class="card-header border-bottom d-flex justify-content-between align-items-center">
    <h4 class="mb-1">Items</h4>
    <button type="button" class="btn btn-sm btn-primary" id="add-row">Add Row</button>
  </div>
  <div class="card-body pt-5">
    <div class="table-responsive position-relative">
      <table class="table table-bordered" id="items-table">
        <thead>
          <tr>
            <th width="18%">Search</th>
            <th width="16%">Item Name</th>
            <th width="10%">HSN</th>
            <th width="12%">Model</th>
            <th width="8%">Qty</th>
            <th width="8%">Unit</th>
            <th width="10%">Rate</th>
            <th width="8%">Disc %</th>
            <th width="8%">Tax %</th>
            <th width="10%">Amount</th>
            <th width="5%">#</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($document->items as $i => $item)
            <tr>
              <td class="position-relative">
                <input type="text" class="form-control product-search" value="{{ $item->item_name }}"
                  placeholder="Product / Model / HSN">
                <input type="hidden" name="items[{{ $i }}][product_id]" class="product-id"
                  value="{{ $item->product_id }}">
                <div class="typeahead-list list-group position-absolute bg-white shadow w-100"></div>
              </td>
              <td><input type="text" name="items[{{ $i }}][item_name]" class="form-control item-name"
                  value="{{ $item->item_name }}" required></td>
              <td><input type="text" name="items[{{ $i }}][hsn_code]" class="form-control hsn-code"
                  value="{{ $item->hsn_code }}"></td>
              <td><input type="text" name="items[{{ $i }}][model_number]"
                  class="form-control model-number" value="{{ $item->model_number }}"></td>
              <td><input type="number" step="0.001" name="items[{{ $i }}][qty]" class="form-control qty"
                  value="{{ $item->qty }}" required></td>
              <td><input type="text" name="items[{{ $i }}][unit_name]" class="form-control unit-name"
                  value="{{ $item->unit_name }}"></td>
              <td><input type="number" step="0.01" name="items[{{ $i }}][unit_price]"
                  class="form-control unit-price" value="{{ $item->rate ?? $item->unit_price }}" required></td>
              <td><input type="number" step="0.01" name="items[{{ $i }}][discount_percent]"
                  class="form-control discount" value="{{ $item->discount_percent }}"></td>
              <td><input type="number" step="0.01" name="items[{{ $i }}][tax_percent]"
                  class="form-control tax" value="{{ $item->tax_percent }}"></td>
              <td><input type="text" class="form-control line-total"
                  value="{{ number_format($item->line_total, 2, '.', '') }}" readonly></td>
              <td><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="row justify-content-end mt-4">
      <div class="col-md-4">
        <table class="table table-sm">
          <tr>
            <th>Subtotal</th>
            <td><span id="subtotal">{{ number_format($document->subtotal, 2) }}</span></td>
          </tr>
          <tr>
            <th>Discount</th>
            <td><span id="discount_total">{{ number_format($document->discount_total, 2) }}</span></td>
          </tr>
          <tr>
            <th>Tax</th>
            <td><span id="tax_total">{{ number_format($document->tax_total, 2) }}</span></td>
          </tr>
          <tr>
            <th>Grand Total</th>
            <td><strong id="grand_total">{{ number_format($document->grand_total, 2) }}</strong></td>
          </tr>
        </table>
      </div>
    </div>
  </div>
</div>

@push('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      let rowIndex = {{ $document->items->count() }};
      const searchUrl = @json(route($rolePrefix . '.product.lookup.search'));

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
      <td class="position-relative">
        <input type="text" class="form-control product-search" placeholder="Product / Model / HSN">
        <input type="hidden" name="items[${rowIndex}][product_id]" class="product-id">
        <div class="typeahead-list list-group position-absolute bg-white shadow w-100"></div>
      </td>
      <td><input type="text" name="items[${rowIndex}][item_name]" class="form-control item-name" required></td>
      <td><input type="text" name="items[${rowIndex}][hsn_code]" class="form-control hsn-code"></td>
      <td><input type="text" name="items[${rowIndex}][model_number]" class="form-control model-number"></td>
      <td><input type="number" step="0.001" name="items[${rowIndex}][qty]" class="form-control qty" value="1" required></td>
      <td><input type="text" name="items[${rowIndex}][unit_name]" class="form-control unit-name"></td>
      <td><input type="number" step="0.01" name="items[${rowIndex}][unit_price]" class="form-control unit-price" value="0" required></td>
      <td><input type="number" step="0.01" name="items[${rowIndex}][discount_percent]" class="form-control discount" value="0"></td>
      <td><input type="number" step="0.01" name="items[${rowIndex}][tax_percent]" class="form-control tax" value="0"></td>
      <td><input type="text" class="form-control line-total" value="0.00" readonly></td>
      <td><button type="button" class="btn btn-sm btn-danger remove-row">X</button></td>
    `;
        tbody.appendChild(row);
        rowIndex++;
      });

      document.addEventListener('input', async function(e) {
        if (e.target.classList.contains('product-search')) {
          const input = e.target;
          const row = input.closest('tr');
          const list = row.querySelector('.typeahead-list');
          const q = input.value.trim();

          if (q.length < 2) {
            list.innerHTML = '';
            return;
          }

          const res = await fetch(searchUrl + '?q=' + encodeURIComponent(q));
          const items = await res.json();

          list.innerHTML = '';

          items.forEach(item => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'list-group-item list-group-item-action';
            option.textContent = `${item.name} | ${item.model_no ?? ''} | ${item.hsn_sac_code ?? ''}`;

            option.addEventListener('click', function() {
              row.querySelector('.product-search').value = item.name || '';
              row.querySelector('.product-id').value = item.id || '';
              row.querySelector('.item-name').value = item.name || '';
              row.querySelector('.hsn-code').value = item.hsn_sac_code || '';
              row.querySelector('.model-number').value = item.model_no || '';
              row.querySelector('.unit-price').value = item.sales_price || 0;
              row.querySelector('.tax').value = item.tax_percent || 0;
              list.innerHTML = '';
              calculateRow(row);
            });

            list.appendChild(option);
          });
        }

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

        document.querySelectorAll('.typeahead-list').forEach(list => {
          if (!list.contains(e.target) && !list.previousElementSibling?.contains(e.target)) {
            list.innerHTML = '';
          }
        });
      });

      calculateTotals();
    });
  </script>
@endpush
