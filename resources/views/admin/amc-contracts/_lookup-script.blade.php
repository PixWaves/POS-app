<script>
  (function () {
    const productSelect = document.getElementById('amc_product');
    const modelInput = document.getElementById('amc_model');
    const nameInput = document.getElementById('amc_product_name');
    if (!productSelect || !modelInput) return;

    const normalize = value => String(value || '').trim().toUpperCase().replace(/[\s\-_]/g, '');

    const applyProductOption = option => {
      if (!option || !option.value) return;
      if (option.dataset.model) modelInput.value = option.dataset.model;
      if (nameInput && option.dataset.name) nameInput.value = option.dataset.name;
    };

    const selectProductByModel = () => {
      const typed = normalize(modelInput.value);
      if (!typed) return;

      const match = Array.from(productSelect.options).find(option => {
        return option.value && normalize(option.dataset.model) === typed;
      }) || Array.from(productSelect.options).find(option => {
        return option.value && normalize(option.dataset.model).includes(typed);
      });

      if (!match) return;
      productSelect.value = match.value;
      applyProductOption(match);
    };

    productSelect.addEventListener('change', function () {
      applyProductOption(this.options[this.selectedIndex]);
    });

    modelInput.addEventListener('change', selectProductByModel);
    modelInput.addEventListener('blur', selectProductByModel);
    modelInput.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') {
        event.preventDefault();
        selectProductByModel();
      }
    });
  })();
</script>
