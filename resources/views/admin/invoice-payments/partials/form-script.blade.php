<script>
  document.addEventListener('DOMContentLoaded', function() {
    const dealerSelect = document.getElementById('dealer_id');
    const invoiceSelect = document.getElementById('invoice_id');
    const pendingDisplay = document.getElementById('pending_amount_display');
    const amountInput = document.getElementById('amount');
    const branchInput = document.querySelector('[name="branch_id"]');

    const money = value => {
      const parsed = parseFloat(value);
      return Number.isNaN(parsed) ? '0.00' : parsed.toFixed(2);
    };

    function syncPending() {
      const option = invoiceSelect?.selectedOptions?.[0];
      const pending = Number(option?.dataset?.pending || 0);

      if (pendingDisplay) {
        pendingDisplay.value = money(pending);
      }

      if (amountInput && (!amountInput.value || Number(amountInput.value) <= 0)) {
        amountInput.value = money(pending);
      }
    }

    async function loadDealerInvoices(dealerId) {
      if (!dealerId || !invoiceSelect) {
        invoiceSelect.innerHTML = '<option value="">Select Invoice</option>';
        syncPending();
        return;
      }

      const branchId = branchInput?.value || '';
      const params = new URLSearchParams({
        dealer_id: dealerId,
      });

      if (branchId) {
        params.set('branch_id', branchId);
      }

      const response = await fetch(`{{ route($rolePrefix . '.invoice-payments.dealer-invoices', $routeParams) }}?${params.toString()}`, {
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
        },
      });

      const data = await response.json();
      let html = '<option value="">Select Invoice</option>';

      (Array.isArray(data) ? data : []).forEach(invoice => {
        const selected = String(invoice.id) === String(@json($selectedInvoiceId ?? old('invoice_id'))) ? 'selected' : '';
        html += `<option value="${invoice.id}" data-pending="${invoice.pending_amount}" ${selected}>
          ${invoice.document_no} | Pending: ${money(invoice.pending_amount)}
        </option>`;
      });

      invoiceSelect.innerHTML = html;
      syncPending();
    }

    dealerSelect?.addEventListener('change', function() {
      loadDealerInvoices(this.value);
    });

    branchInput?.addEventListener('change', function() {
      if (dealerSelect?.value) {
        loadDealerInvoices(dealerSelect.value);
      }
    });

    invoiceSelect?.addEventListener('change', syncPending);
    syncPending();
  });
</script>
