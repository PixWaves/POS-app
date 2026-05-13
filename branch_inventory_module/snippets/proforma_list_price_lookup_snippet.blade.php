<script>
document.addEventListener('DOMContentLoaded', function () {
  const searchInputs = document.querySelectorAll('.js-product-search');

  searchInputs.forEach(function (input) {
    input.addEventListener('change', async function () {
      const term = this.value.trim();
      if (!term) return;

      const url = `{{ route($rolePrefix . '.inventory.items.price-lookup') }}?q=${encodeURIComponent(term)}`;
      const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const items = await response.json();

      if (!items.length) return;

      const first = items[0];
      const row = this.closest('tr');
      if (!row) return;

      const listPriceElement = row.querySelector('.js-list-price');
      const modelElement = row.querySelector('.js-model-no');
      const hsnElement = row.querySelector('.js-hsn-code');

      if (listPriceElement) listPriceElement.value = first.list_price ?? 0;
      if (modelElement) modelElement.value = first.model_no ?? '';
      if (hsnElement) hsnElement.value = first.hsn_sac_code ?? '';

      const info = row.querySelector('.js-price-preview');
      if (info) {
        info.innerHTML = `List Price: ₹ ${Number(first.list_price || 0).toFixed(2)} | Stock: ${Number(first.current_stock || 0).toFixed(0)}`;
      }
    });
  });
});
</script>
