<style>
  .quotation-items-scroll { position: relative; overscroll-behavior-x: contain; }
  #items-table th, #items-table td { padding: .4rem; vertical-align: middle; }
  #items-table thead th { position: sticky; top: 0; z-index: 3; background: var(--bs-body-bg); white-space: nowrap; }
  #items-table th:first-child, #items-table td:first-child { position: sticky; left: 0; z-index: 2; background: var(--bs-body-bg); }
  #items-table th:last-child, #items-table td:last-child { position: sticky; right: 0; z-index: 2; background: var(--bs-body-bg); }
  #items-table .form-control, #items-table .form-select { min-width: 90px; padding: .35rem .5rem; }
  #items-table .product-select, #items-table .item-name { min-width: 190px; }
  #items-table.hide-professional-discounts th:nth-child(7),
  #items-table.hide-professional-discounts td:nth-child(7),
  #items-table.hide-professional-discounts th:nth-child(8),
  #items-table.hide-professional-discounts td:nth-child(8) { display: none; }
  #items-table tr.professional-row .discount,
  #items-table tr.professional-row .discount-amount { visibility: hidden; pointer-events: none; }
</style>

@php
  $quotationPricingProducts = $products->map(fn ($product) => [
    'id' => $product->id,
    'name' => $product->name,
    'group' => $product->invoice_group ?: 'professional',
    'mrp' => (float) $product->mrp,
    'dealerPrice' => (float) $product->dealer_price,
    'resellerPrice' => (float) $product->reseller_price,
    'price15' => (float) $product->price_15,
    'price20' => (float) $product->price_20,
    'price25' => (float) $product->price_25,
    'price30' => (float) $product->price_30,
    'price40' => (float) $product->price_40,
    'price50' => (float) $product->price_50,
    'price55' => (float) $product->price_55,
    'tax' => (float) $product->tax_percent,
  ])->values();
@endphp

<script>
  document.addEventListener('DOMContentLoaded', function() {
    const products = @json($quotationPricingProducts);
    const groups = {
      domestic: [
        ['mrp', 'MRP'], ['price_55', '55%'], ['price_50', '50%'],
        ['price_40', '40%'], ['price_30', '30%'], ['price_25', '25%'], ['price_20', '20%']
      ],
      professional: [
        ['dealer_price', 'Dealer'], ['reseller_price', 'Reseller'], ['price_15', '15%'],
        ['price_20', '20%'], ['price_25', '25%'], ['price_30', '30%']
      ]
    };
    const priceKeys = {
      mrp: 'mrp', dealer_price: 'dealerPrice', reseller_price: 'resellerPrice',
      price_15: 'price15', price_20: 'price20', price_25: 'price25', price_30: 'price30',
      price_40: 'price40', price_50: 'price50', price_55: 'price55'
    };
    let rowIndex = document.querySelectorAll('#items-table tbody tr').length;
    const displayNumber = value => Number(value || 0).toFixed(2).replace(/\.00$/, '');

    function productById(id) {
      return products.find(product => String(product.id) === String(id));
    }

    function fillProductSelect(select) {
      const selected = select.value;
      select.innerHTML = '<option value="">Select</option>';
      products.forEach(product => {
        const option = document.createElement('option');
        option.value = product.id;
        option.textContent = product.name;
        option.selected = String(product.id) === String(selected);
        select.appendChild(option);
      });
    }

    function configurePriceType(row, loadConfiguredPrice) {
      const product = productById(row.querySelector('.product-select')?.value);
      const select = row.querySelector('.price-type');
      if (!select) return;
      const requested = select.dataset.selected || select.value;
      const group = product?.group === 'domestic' ? 'domestic' : 'professional';
      row.dataset.invoiceGroup = group;
      row.classList.toggle('professional-row', group === 'professional');
      row.classList.toggle('domestic-row', group === 'domestic');
      const formatSelect = document.querySelector('[name="invoice_format"]');
      if (product && formatSelect) formatSelect.value = group;
      const allowed = product ? groups[group] : [];
      select.innerHTML = product ? '' : '<option value="">Select product</option>';
      allowed.forEach(([value, label], index) => {
        const option = document.createElement('option');
        option.value = value;
        option.textContent = label;
        option.selected = value === requested || (!allowed.some(item => item[0] === requested) && index === 0);
        select.appendChild(option);
      });
      delete select.dataset.selected;

      const discountPercent = row.querySelector('.discount');
      const discountAmount = row.querySelector('.discount-amount');
      const professional = group === 'professional';
      [discountPercent, discountAmount].forEach(input => {
        if (!input) return;
        input.readOnly = professional;
        input.title = professional ? 'Discount is not available for Professional products.' : '';
        if (professional) input.value = '0';
      });

      if (product && loadConfiguredPrice) {
        const priceType = select.value;
        row.querySelector('.unit-price').value = displayNumber(product[priceKeys[priceType]] || 0);
      }
      syncDiscountColumns();
    }

    function syncDiscountColumns() {
      const table = document.getElementById('items-table');
      if (!table) return;
      const selectedRows = Array.from(table.querySelectorAll('tbody tr'))
        .filter(row => row.querySelector('.product-select')?.value);
      table.classList.toggle(
        'hide-professional-discounts',
        selectedRows.length > 0 && selectedRows.every(row => row.dataset.invoiceGroup === 'professional')
      );
    }

    function calculateRow(row, changedField = null) {
      const qty = Math.max(0, Number(row.querySelector('.qty')?.value || 0));
      const price = Math.max(0, Number(row.querySelector('.unit-price')?.value || 0));
      const gross = qty * price;
      const percentInput = row.querySelector('.discount');
      const amountInput = row.querySelector('.discount-amount');
      let discountPercent = Math.max(0, Math.min(99, Number(percentInput?.value || 0)));
      let discountAmount = Math.max(0, Number(amountInput?.value || 0));

      if (changedField === 'amount') {
        discountAmount = Math.min(gross, discountAmount);
        discountPercent = gross > 0 ? discountAmount / gross * 100 : 0;
        if (percentInput) percentInput.value = displayNumber(discountPercent);
      } else if (changedField === 'percent' || row.dataset.discountMode !== 'amount') {
        discountAmount = gross * discountPercent / 100;
        if (amountInput) amountInput.value = displayNumber(discountAmount);
      } else {
        discountAmount = Math.min(gross, discountAmount);
      }

      const netAmount = Math.max(0, gross - discountAmount);
      const taxPercent = Math.max(0, Math.min(100, Number(row.querySelector('.tax')?.value || 0)));
      const product = productById(row.querySelector('.product-select')?.value);
      const domestic = product?.group === 'domestic';
      const taxable = domestic && taxPercent > 0
        ? netAmount * 100 / (100 + taxPercent)
        : netAmount;
      const taxAmount = domestic
        ? Math.max(0, netAmount - taxable)
        : taxable * taxPercent / 100;
      const lineTotal = domestic ? netAmount : taxable + taxAmount;
      row.querySelector('.taxable').value = displayNumber(taxable);
      row.querySelector('.line-total').value = displayNumber(lineTotal);
      calculateTotals();
    }

    function calculateTotals() {
      let subtotal = 0;
      let discountTotal = 0;
      let taxTotal = 0;
      let grandTotal = 0;
      document.querySelectorAll('#items-table tbody tr').forEach(row => {
        const qty = Math.max(0, Number(row.querySelector('.qty')?.value || 0));
        const price = Math.max(0, Number(row.querySelector('.unit-price')?.value || 0));
        const discount = Math.max(0, Number(row.querySelector('.discount-amount')?.value || 0));
        const taxable = Math.max(0, Number(row.querySelector('.taxable')?.value || 0));
        const lineTotal = Math.max(0, Number(row.querySelector('.line-total')?.value || 0));
        const tax = Math.max(0, lineTotal - taxable);
        subtotal += qty * price;
        discountTotal += discount;
        taxTotal += tax;
        grandTotal += lineTotal;
      });
      document.getElementById('subtotal').textContent = displayNumber(subtotal);
      document.getElementById('discount_total').textContent = displayNumber(discountTotal);
      document.getElementById('tax_total').textContent = displayNumber(taxTotal);
      document.getElementById('grand_total').textContent = displayNumber(Math.round(grandTotal));
    }

    function newRow(index) {
      const row = document.createElement('tr');
      row.innerHTML = `
        <td><select name="items[${index}][product_id]" class="form-select product-select" required></select></td>
        <td><input type="text" name="items[${index}][item_name]" class="form-control item-name" required></td>
        <td><textarea name="items[${index}][description]" class="form-control" rows="1"></textarea></td>
        <td><input type="number" step="0.001" min="0.001" name="items[${index}][qty]" class="form-control qty" value="1" required></td>
        <td><select name="items[${index}][price_type]" class="form-select price-type" required><option value="">Select product</option></select></td>
        <td><input type="number" step="0.01" min="0" name="items[${index}][unit_price]" class="form-control unit-price" value="0" required></td>
        <td><input type="number" step="0.01" min="0" name="items[${index}][discount_percent]" class="form-control discount" value="0"></td>
        <td><input type="number" step="0.01" min="0" name="items[${index}][discount_amount]" class="form-control discount-amount" value="0"></td>
        <td><input type="number" step="0.01" min="0" name="items[${index}][tax_percent]" class="form-control tax" value="0"></td>
        <td><input type="number" step="0.01" name="items[${index}][taxable_value]" class="form-control taxable" value="0" readonly></td>
        <td><input type="text" class="form-control line-total" value="0.00" readonly></td>
        <td><button type="button" class="btn btn-sm btn-danger remove-row" aria-label="Remove item">X</button></td>`;
      fillProductSelect(row.querySelector('.product-select'));
      return row;
    }

    document.querySelectorAll('#items-table tbody tr').forEach(row => {
      configurePriceType(row, false);
      calculateRow(row);
    });

    document.getElementById('add-row')?.addEventListener('click', function() {
      document.querySelector('#items-table tbody').appendChild(newRow(rowIndex++));
    });

    document.addEventListener('change', function(event) {
      const row = event.target.closest('#items-table tbody tr');
      if (event.target.classList.contains('product-select') && row) {
        const product = productById(event.target.value);
        row.querySelector('.item-name').value = product?.name || '';
        row.querySelector('.tax').value = product?.tax || 0;
        configurePriceType(row, true);
        calculateRow(row, 'percent');
      }
      if (event.target.classList.contains('price-type') && row) {
        configurePriceType(row, true);
        calculateRow(row, 'percent');
      }
    });

    document.addEventListener('input', function(event) {
      const row = event.target.closest('#items-table tbody tr');
      if (!row) return;
      if (event.target.classList.contains('discount-amount')) row.dataset.discountMode = 'amount';
      if (event.target.classList.contains('discount')) row.dataset.discountMode = 'percent';
      if (event.target.matches('.qty, .unit-price, .discount, .discount-amount, .tax')) {
        calculateRow(row, event.target.classList.contains('discount-amount') ? 'amount' :
          (event.target.classList.contains('discount') ? 'percent' : null));
      }
    });

    document.addEventListener('click', function(event) {
      if (!event.target.classList.contains('remove-row')) return;
      if (document.querySelectorAll('#items-table tbody tr').length > 1) {
        event.target.closest('tr').remove();
        syncDiscountColumns();
        calculateTotals();
      }
    });

    const paymentMode = document.querySelector('.payment-mode-select');
    const creditField = document.querySelector('.credit-period-field');
    const creditInput = creditField?.querySelector('input');
    function toggleCreditPeriod() {
      const credit = paymentMode?.value === 'CREDIT';
      creditField?.classList.toggle('d-none', !credit);
      if (creditInput) {
        creditInput.required = credit;
        if (!credit) creditInput.value = '';
      }
    }
    paymentMode?.addEventListener('change', toggleCreditPeriod);
    toggleCreditPeriod();
    calculateTotals();
  });
</script>
