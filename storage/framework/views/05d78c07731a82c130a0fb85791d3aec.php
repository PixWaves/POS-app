<script>
  document.addEventListener('DOMContentLoaded', function() {
    const dealerInput = document.getElementById('dealer_id');
    const invoiceSelect = document.getElementById('invoice_id');
    const partyDisplay = document.getElementById('payment_party_display');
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

      if (partyDisplay) {
        const customer = option?.dataset?.customer || '';
        const partyType = option?.dataset?.partyType || '';
        partyDisplay.value = customer
          ? `${customer} (${partyType.charAt(0).toUpperCase()}${partyType.slice(1)})`
          : '';
      }
      if (dealerInput) dealerInput.value = option?.dataset?.dealerId || '';

      if (pendingDisplay) {
        pendingDisplay.value = money(pending);
      }

      if (amountInput && (!amountInput.value || Number(amountInput.value) <= 0)) {
        amountInput.value = money(pending);
      }
    }

    async function loadPendingInvoices() {
      if (!invoiceSelect) return;
      const branchId = branchInput?.value || '';
      const params = new URLSearchParams();

      if (branchId) {
        params.set('branch_id', branchId);
      }
      if (invoiceSelect.value) {
        params.set('include_invoice_id', invoiceSelect.value);
      }

      const response = await fetch(`<?php echo e(route($rolePrefix . '.invoice-payments.dealer-invoices', $routeParams)); ?>?${params.toString()}`, {
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
        },
      });

      const data = await response.json();
      invoiceSelect.replaceChildren(new Option('Select Invoice', ''));

      (Array.isArray(data) ? data : []).forEach(invoice => {
        const option = new Option(
          `${invoice.document_no} | ${invoice.customer_name || 'Customer'} | Pending: ${money(invoice.pending_amount)}`,
          String(invoice.id),
          false,
          String(invoice.id) === String(<?php echo json_encode($selectedInvoiceId ?? old('invoice_id'), 15, 512) ?>)
        );
        option.dataset.pending = invoice.pending_amount;
        option.dataset.customer = invoice.customer_name || '';
        option.dataset.partyType = invoice.party_type || 'customer';
        option.dataset.dealerId = invoice.dealer_id || '';
        invoiceSelect.appendChild(option);
      });

      syncPending();
    }

    branchInput?.addEventListener('change', function() {
      loadPendingInvoices();
    });

    invoiceSelect?.addEventListener('change', syncPending);
    syncPending();

    const paymentEntryForm = document.getElementById('payment-entry-form');
    let isSubmitting = false;

    paymentEntryForm?.addEventListener('submit', function(event) {
      if (isSubmitting) {
        event.preventDefault();
        return;
      }

      if (typeof Swal === 'undefined') {
        if (!window.confirm('Confirm payment entry save?')) {
          event.preventDefault();
          return;
        }

        isSubmitting = true;
        return;
      }

      event.preventDefault();

      Swal.fire({
        title: 'Confirm payment entry',
        text: 'The invoice collection entry will be saved.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, save entry',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
        customClass: {
          confirmButton: 'btn btn-primary me-2',
          cancelButton: 'btn btn-label-secondary'
        },
        buttonsStyling: false
      }).then(result => {
        if (!result.isConfirmed) {
          return;
        }

        isSubmitting = true;
        HTMLFormElement.prototype.submit.call(paymentEntryForm);
      });
    });
  });
</script>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/invoice-payments/partials/form-script.blade.php ENDPATH**/ ?>