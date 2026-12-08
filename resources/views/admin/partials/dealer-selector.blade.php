@php
  $selectedDealerId = old('dealer_id', $selectedDealerId ?? null);
  $dealers = $dealers ?? collect();
@endphp

<div data-dealer-selector>
  <label class="form-label">Dealer Code</label>
  <input type="text" class="form-control text-uppercase mb-3 dealer-code-lookup"
    list="dealer-code-list-{{ $dealerSelectorId ?? 'default' }}" placeholder="Enter dealer code">
  <datalist id="dealer-code-list-{{ $dealerSelectorId ?? 'default' }}">
    @foreach ($dealers as $dealer)
      <option value="{{ $dealer->dealer_code }}">{{ $dealer->business_name }}</option>
    @endforeach
  </datalist>

  <label class="form-label">Dealer</label>
  <select name="dealer_id" id="dealer_id" class="form-select dealer-id">
    <option value="">Select Dealer</option>
    @foreach ($dealers as $dealer)
      <option value="{{ $dealer->id }}"
        data-code="{{ $dealer->dealer_code }}"
        data-party-type="{{ $dealer->party_type }}"
        data-name="{{ $dealer->business_name }}"
        data-email="{{ $dealer->email }}"
        data-phone="{{ $dealer->phone }}"
        data-gstin="{{ $dealer->gstin }}"
        data-state="{{ $dealer->state }}"
        data-billing="{{ $dealer->billing_address }}"
        data-shipping="{{ $dealer->shipping_address }}"
        @selected((string) $selectedDealerId === (string) $dealer->id)>
        {{ $dealer->dealer_code }} - {{ $dealer->business_name }}
      </option>
    @endforeach
  </select>
</div>

@once
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('[data-dealer-selector]').forEach(function (wrapper) {
        const codeInput = wrapper.querySelector('.dealer-code-lookup');
        const dealerSelect = wrapper.querySelector('.dealer-id');
        const form = wrapper.closest('form');

        if (!dealerSelect || !form) return;

        const fillInput = function (name, value) {
          const input = form.querySelector('[name="' + name + '"]');
          if (input && value !== undefined && value !== null && value !== '') {
            input.value = value;
          }
        };

        const applyDealer = function () {
          const option = dealerSelect.selectedOptions[0];
          if (!option || !option.value) return;

          if (codeInput) codeInput.value = option.dataset.code || '';
          fillInput('customer_name', option.dataset.name || '');
          fillInput('customer_email', option.dataset.email || '');
          fillInput('customer_phone', option.dataset.phone || '');
          fillInput('customer_gstin', option.dataset.gstin || '');
          fillInput('customer_state', option.dataset.state || '');
          fillInput('billing_address', option.dataset.billing || '');
          fillInput('shipping_address', option.dataset.shipping || '');

          const stateInput = form.querySelector('[name="customer_state"]');
          if (stateInput) stateInput.dispatchEvent(new Event('change', { bubbles: true }));
        };

        dealerSelect.addEventListener('change', applyDealer);

        if (codeInput) {
          codeInput.addEventListener('change', function () {
            const code = String(codeInput.value || '').trim().toUpperCase();
            const option = Array.from(dealerSelect.options).find(function (dealerOption) {
              return String(dealerOption.dataset.code || '').trim().toUpperCase() === code;
            });

            if (option) {
              dealerSelect.value = option.value;
              dealerSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
          });
        }

        const selectedOption = dealerSelect.selectedOptions[0];
        if (selectedOption && selectedOption.value) {
          if (codeInput) codeInput.value = selectedOption.dataset.code || '';
          applyDealer();
        }
      });
    });
  </script>
@endonce
