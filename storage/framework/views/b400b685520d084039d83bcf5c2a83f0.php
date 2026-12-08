<script>
  window.PosInvoicePricing = window.PosInvoicePricing || (function() {
    const DOMESTIC_TYPES = [
      ['mrp', 'MRP'], ['price_55', '55%'], ['price_50', '50%'], ['price_40', '40%'],
      ['price_30', '30%'], ['price_25', '25%'], ['price_20', '20%']
    ];
    const PROFESSIONAL_TYPES = [
      ['dealer_price', 'Dealer'], ['reseller_price', 'Reseller'], ['price_15', '15%'],
      ['price_20', '20%'], ['price_25', '25%'], ['price_30', '30%']
    ];
    const ALLOTTED_TYPES = [...new Set([...DOMESTIC_TYPES, ...PROFESSIONAL_TYPES].map(([value]) => value))]
      .filter(value => value !== 'mrp');

    function num(value) {
      const parsed = parseFloat(String(value ?? '').replace(/,/g, ''));
      return Number.isNaN(parsed) ? 0 : parsed;
    }

    function round2(value) {
      return Math.round((num(value) + Number.EPSILON) * 100) / 100;
    }

    function groupFromOption(option) {
      return String(option?.dataset?.invoiceGroup || 'professional').toLowerCase() === 'domestic'
        ? 'domestic'
        : 'professional';
    }

    function isTradeParty(partyType) {
      const type = String(partyType || '').trim().toLowerCase();
      return type === 'dealer' || type === 'reseller';
    }

    function isAllottedPriceType(priceType) {
      return ALLOTTED_TYPES.includes(String(priceType || ''));
    }

    function defaultPriceType(partyType, customerAllottedPriceType) {
      const type = String(partyType || '').trim().toLowerCase();
      if (type === 'dealer') return 'dealer_price';
      if (type === 'reseller') return 'reseller_price';
      const allotted = String(customerAllottedPriceType || '').trim();
      return isAllottedPriceType(allotted) ? allotted : 'mrp';
    }

    function pricesFromOption(option) {
      return {
        mrp: num(option?.dataset?.mrp),
        listing_price: num(option?.dataset?.listingPrice ?? option?.dataset?.sellingPrice ?? option?.dataset?.price),
        dealer_price: num(option?.dataset?.dealerPrice),
        reseller_price: num(option?.dataset?.resellerPrice),
        price_15: num(option?.dataset?.price15),
        price_20: num(option?.dataset?.price20),
        price_25: num(option?.dataset?.price25),
        price_30: num(option?.dataset?.price30),
        price_40: num(option?.dataset?.price40),
        price_50: num(option?.dataset?.price50),
        price_55: num(option?.dataset?.price55)
      };
    }

    function mrpFromPrices(prices) {
      return prices.mrp > 0 ? prices.mrp : prices.listing_price;
    }

    function selectedPriceFrom(prices, priceType) {
      const type = String(priceType || 'mrp');
      const selected = num(prices[type]);
      if (selected > 0) return round2(selected);
      return type === 'mrp' ? round2(mrpFromPrices(prices)) : 0;
    }

    function domesticDiscountPercent(priceType) {
      const match = String(priceType || '').match(/^price_(\d{1,2})$/);
      if (!match) return null;
      const percent = num(match[1]);
      return percent > 0 && percent < 100 ? percent : null;
    }

    function pricingFor(option, priceType) {
      const prices = pricesFromOption(option);
      const mrp = mrpFromPrices(prices);
      const group = groupFromOption(option);
      const automaticDiscountPercent = group === 'domestic' ? domesticDiscountPercent(priceType) : null;
      const selectedPrice = automaticDiscountPercent !== null
        ? round2(mrp - (mrp * automaticDiscountPercent / 100))
        : selectedPriceFrom(prices, priceType);
      const unitPrice = automaticDiscountPercent !== null ? round2(mrp) : selectedPrice;
      const difference = automaticDiscountPercent !== null
        ? round2(mrp - selectedPrice)
        : 0;

      return {
        unitPrice,
        allottedPrice: selectedPrice,
        selectedPrice,
        perUnitDiscount: difference,
        discountPercent: automaticDiscountPercent || 0,
        automaticDiscount: automaticDiscountPercent !== null,
        mrp: round2(mrp),
        priceTypeDifference: difference,
        priceTypeDifferencePercent: mrp > 0 ? round2((difference / mrp) * 100) : 0
      };
    }

    function configurePriceTypes(select, group, preferredType, partyType) {
      if (!select) return '';
      const choices = group === 'domestic' ? DOMESTIC_TYPES : PROFESSIONAL_TYPES;
      const allowed = choices.map(([value]) => value);
      let selected = allowed.includes(String(preferredType || '')) ? String(preferredType) : '';
      if (!selected && group === 'professional') {
        selected = String(partyType || '').toLowerCase() === 'reseller' ? 'reseller_price' : 'dealer_price';
      }
      if (!selected) selected = 'mrp';

      select.innerHTML = choices.map(([value, label]) => `<option value="${value}">${label}</option>`).join('');
      select.value = selected;
      return selected;
    }

    function applyToRow(row, option, {
      partyType = '',
      customerAllottedPriceType = '',
      resetCustomerDiscount = true
    } = {}) {
      if (!row) return null;

      const group = groupFromOption(option);
      const priceTypeInput = row.querySelector('.price-type');
      const requestedType = priceTypeInput?.value || defaultPriceType(partyType, customerAllottedPriceType);
      const priceType = configurePriceTypes(priceTypeInput, group, requestedType, partyType);
      row.dataset.invoiceGroup = group;
      row.classList.toggle('professional-row', group === 'professional');
      row.classList.toggle('domestic-row', group === 'domestic');

      if (!option || !option.value) {
        if (row.querySelector('.unit-price')) row.querySelector('.unit-price').value = '0.00';
        return null;
      }

      const pricing = pricingFor(option, priceType);
      const unitPriceInput = row.querySelector('.unit-price');
      if (unitPriceInput) unitPriceInput.value = pricing.unitPrice.toFixed(2);

      const discountPercentInput = row.querySelector('.discount-percent');
      const discountAmountInput = row.querySelector('.discount-amount');
      const finalTotalInput = row.querySelector('.final-total');
      if (group === 'professional' || (resetCustomerDiscount && !pricing.automaticDiscount)) {
        if (discountPercentInput) discountPercentInput.value = '0.00';
        if (discountAmountInput) discountAmountInput.value = '0.00';
      }
      if (group === 'domestic' && pricing.automaticDiscount) {
        const qty = Math.max(1, num(row.querySelector('.qty')?.value || 1));
        if (discountPercentInput) discountPercentInput.value = pricing.discountPercent.toFixed(2);
        if (discountAmountInput) discountAmountInput.value = round2(pricing.perUnitDiscount * qty).toFixed(2);
      }
      if (discountPercentInput) discountPercentInput.readOnly = group === 'professional';
      if (discountAmountInput) discountAmountInput.readOnly = group === 'professional';
      if (finalTotalInput) {
        finalTotalInput.readOnly = group === 'professional';
        finalTotalInput.title = group === 'professional'
          ? 'Professional totals are calculated from Unit Price plus tax.'
          : '';
        if (group === 'professional') finalTotalInput.value = '';
      }

      let differenceNote = row.querySelector('.price-difference-note');
      if (!differenceNote && unitPriceInput) {
        differenceNote = document.createElement('small');
        differenceNote.className = 'price-difference-note text-muted d-block mt-1';
        unitPriceInput.insertAdjacentElement('afterend', differenceNote);
      }
      if (differenceNote) {
        differenceNote.textContent = group === 'domestic' && pricing.automaticDiscount && pricing.mrp > 0
          ? `MRP ${pricing.mrp.toFixed(2)} · ${pricing.discountPercent.toFixed(2)}% discount = ${pricing.priceTypeDifference.toFixed(2)} per unit`
          : '';
        differenceNote.classList.toggle('d-none', differenceNote.textContent === '');
      }

      return pricing;
    }

    function syncLineDiscountVisibility(table) {
      if (!table) return;
      const selectedRows = Array.from(table.querySelectorAll('tbody tr')).filter(row => row.querySelector('.product-select')?.value);
      const professionalOnly = selectedRows.length > 0
        && selectedRows.every(row => row.dataset.invoiceGroup === 'professional');
      table.classList.toggle('hide-line-discounts', professionalOnly);
    }

    return {
      DOMESTIC_TYPES,
      PROFESSIONAL_TYPES,
      ALLOTTED_TYPES,
      isTradeParty,
      isAllottedPriceType,
      defaultPriceType,
      pricesFromOption,
      selectedPriceFrom,
      pricingFor,
      domesticDiscountPercent,
      applyToRow,
      syncLineDiscountVisibility
    };
  })();
</script>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/partials/invoice-mrp-pricing-script.blade.php ENDPATH**/ ?>