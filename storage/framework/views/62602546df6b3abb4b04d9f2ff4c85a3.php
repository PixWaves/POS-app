<?php $__env->startSection('title', 'Invoice Details'); ?>

<?php $__env->startSection('content'); ?>
  <?php
    if (auth()->user()->hasRole('Auditor')) {
        $rolePrefix = 'auditor';
    } elseif (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } elseif (auth()->user()->hasRole('Directors')) {
        $rolePrefix = 'directors';
    } elseif (auth()->user()->hasRole('Accounts')) {
        $rolePrefix = 'accounts';
    } elseif (auth()->user()->hasRole('CRM')) {
        $rolePrefix = 'crm';
    } elseif (auth()->user()->hasRole('Delivery')) {
        $rolePrefix = 'delivery';
    } else {
        $rolePrefix = 'admin';
    }

    $isIntraState = strtoupper(trim($invoice->tax_label ?? 'IGST')) !== 'IGST';
    $money = fn ($value) => \App\Support\MoneyFormat::display($value);
    $isDomesticInvoice = $invoice->items->isNotEmpty() && $invoice->items->every(
        fn ($item) => strtolower((string) ($item->product_type ?: ($item->product?->invoice_group ?: 'professional'))) === 'domestic'
    );
    $displayPricing = $invoice->items->map(
        fn ($item) => \App\Support\InvoiceItemDisplay::pricing($item)
    );
    $displaySubtotal = $isDomesticInvoice
        ? (float) $displayPricing->sum('gross_amount')
        : (float) ($invoice->subtotal ?? 0);
    $displayDiscountTotal = $isDomesticInvoice
        ? (float) $displayPricing->sum('discount_amount')
        : (float) ($invoice->discount_total ?? 0);
    $routeBranch = request()->route('branch');
    $routeParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];
    $invoiceRouteParams = array_merge($routeParams, ['invoice' => $invoice->id]);
  ?>

  <div class="row">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
          <h4 class="mb-1">Invoice Details</h4>
          <p class="mb-0 text-body-secondary"><?php echo e($invoice->document_no); ?></p>
        </div>

        <div class="d-flex flex-wrap gap-2">
          <a href="<?php echo e(route($rolePrefix . '.invoices.index', $routeParams)); ?>" class="btn btn-label-secondary">Back</a>
          <a href="#edit-history" class="btn btn-label-secondary">Edit History</a>
          <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.edit')): ?>
            <a href="<?php echo e(route($rolePrefix . '.invoices.edit', $invoiceRouteParams)); ?>" class="btn btn-primary">Edit</a>
          <?php endif; ?>
          <?php if(!empty($linkedVoucher) && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.show')): ?>
            <a href="<?php echo e(route($rolePrefix . '.vouchers.show', array_merge($routeParams, ['voucher' => $linkedVoucher->id]))); ?>"
              class="btn btn-label-info">View Voucher</a>
          <?php endif; ?>
          <div class="input-group" style="width: auto;">
            <select class="form-select" id="invoice-print-type" aria-label="Invoice print type">
              <option value="a4" <?php if(($invoice->business?->invoice_print_type ?? 'a4') === 'a4'): echo 'selected'; endif; ?>>A4</option>
              <option value="thermal_58" <?php if(($invoice->business?->invoice_print_type ?? '') === 'thermal_58'): echo 'selected'; endif; ?>>Thermal 58mm</option>
              <option value="thermal_80" <?php if(($invoice->business?->invoice_print_type ?? '') === 'thermal_80'): echo 'selected'; endif; ?>>Thermal 80mm</option>
            </select>
            <button type="button" class="btn btn-label-dark" id="print-invoice-button">Print</button>
          </div>
          <a href="<?php echo e(route($rolePrefix . '.invoices.pdf', $invoiceRouteParams)); ?>" class="btn btn-label-secondary">PDF</a>

          <?php if(!empty($invoice->customer_email) && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.email')): ?>
            <form action="<?php echo e(route($rolePrefix . '.invoices.email', $invoiceRouteParams)); ?>" method="POST" class="d-inline">
              <?php echo csrf_field(); ?>
              <button type="submit" class="btn btn-label-success">Send Mail</button>
            </form>
          <?php endif; ?>

          <?php if(!empty($invoice->customer_phone) && $invoice->business?->whatsapp_enabled && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.whatsapp')): ?>
            <form action="<?php echo e(route($rolePrefix . '.invoices.whatsapp', $invoiceRouteParams)); ?>" method="POST" class="d-inline">
              <?php echo csrf_field(); ?>
              <button type="submit" class="btn btn-label-success">Send via WhatsApp</button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <div class="row g-6 mb-6">
        <div class="col-lg-4 col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Invoice Info</h5>
            </div>
            <div class="card-body">
              <table class="table table-borderless mb-0">
                <tr>
                  <th class="ps-0">Document No</th>
                  <td class="text-end pe-0"><?php echo e($invoice->document_no ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Invoice Date</th>
                  <td class="text-end pe-0">
                    <?php echo e($invoice->document_date ? \Carbon\Carbon::parse($invoice->document_date)->format('d-m-Y') : '-'); ?>

                  </td>
                </tr>
                <tr>
                  <th class="ps-0">Due / Expiry Date</th>
                  <td class="text-end pe-0">
                    <?php echo e($invoice->expiry_date ? \Carbon\Carbon::parse($invoice->expiry_date)->format('d-m-Y') : '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Payment Mode</th>
                  <td class="text-end pe-0"><?php echo e($invoice->payment_mode ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Sales Person</th>
                  <td class="text-end pe-0"><?php echo e($invoice->marketingPerson?->name ?: ($invoice->marketing_person_name ?: '-')); ?></td>
                </tr>
                <?php if(strtoupper((string) $invoice->payment_mode) === 'CREDIT'): ?>
                  <tr>
                    <th class="ps-0">Credit Period</th>
                    <td class="text-end pe-0"><?php echo e((int) $invoice->credit_period_days); ?> days</td>
                  </tr>
                  <tr>
                    <th class="ps-0">Due Date</th>
                    <td class="text-end pe-0"><?php echo e($invoice->due_date?->format('d-m-Y') ?: '-'); ?></td>
                  </tr>
                <?php endif; ?>
                <tr>
                  <th class="ps-0">Warranty Letter</th>
                  <td class="text-end pe-0"><?php echo e($invoice->attach_warranty_letter ? 'Master letter attached' : ($invoice->warrantyAttachments->isNotEmpty() ? $invoice->warrantyAttachments->count().' PDF file(s)' : 'Not attached')); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Tax Type</th>
                  <td class="text-end pe-0"><?php echo e($invoice->tax_label ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Status</th>
                  <td class="text-end pe-0">
                    <span class="badge bg-label-primary"><?php echo e(ucfirst($invoice->status ?? 'draft')); ?></span>
                  </td>
                </tr>
                <tr>
                  <th class="ps-0">Payment Status</th>
                  <td class="text-end pe-0">
                    <?php
                      $paymentStatus = strtolower($invoice->payment_status ?? 'unpaid');
                      $statusClass = match ($paymentStatus) {
                          'paid' => 'success',
                          'partial' => 'warning',
                          default => 'danger',
                      };
                    ?>
                    <span class="badge bg-label-<?php echo e($statusClass); ?>"><?php echo e(ucfirst($paymentStatus)); ?></span>
                  </td>
                </tr>
                <tr>
                  <th class="ps-0">Advance Applied</th>
                  <td class="text-end pe-0"><?php echo e(number_format((float) ($invoice->advance_applied_amount ?? 0), 2)); ?></td>
                </tr>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-4 col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Customer Info</h5>
            </div>
            <div class="card-body">
              <table class="table table-borderless mb-0">
                <tr>
                  <th class="ps-0">Dealer</th>
                  <td class="text-end pe-0">
                    <?php echo e($invoice->dealer?->business_name ? $invoice->dealer->dealer_code . ' - ' . $invoice->dealer->business_name : '-'); ?>

                  </td>
                </tr>
                <tr>
                  <th class="ps-0">Name</th>
                  <td class="text-end pe-0"><?php echo e($invoice->customer_name ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Email</th>
                  <td class="text-end pe-0"><?php echo e($invoice->customer_email ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Phone</th>
                  <td class="text-end pe-0"><?php echo e($invoice->customer_phone ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">GSTIN</th>
                  <td class="text-end pe-0"><?php echo e($invoice->customer_gstin ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">PAN</th>
                  <td class="text-end pe-0"><?php echo e($invoice->customer_pan ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">State</th>
                  <td class="text-end pe-0"><?php echo e($invoice->customer_state ?? '-'); ?></td>
                </tr>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-4 col-md-12">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Branch Info</h5>
            </div>
            <div class="card-body">
              <table class="table table-borderless mb-0">
                <tr>
                  <th class="ps-0">Branch</th>
                  <td class="text-end pe-0"><?php echo e($invoice->branch->name ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Phone</th>
                  <td class="text-end pe-0"><?php echo e($invoice->branch->phone ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Email</th>
                  <td class="text-end pe-0"><?php echo e($invoice->branch->email ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">Address</th>
                  <td class="text-end pe-0"><?php echo e($invoice->branch->address ?? '-'); ?></td>
                </tr>
                <tr>
                  <th class="ps-0">GST</th>
                  <td class="text-end pe-0"><?php echo e($invoice->branch->gst_no ?? '-'); ?></td>
                </tr>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-6 mb-6">
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Billing Address</h5>
            </div>
            <div class="card-body">
              <?php echo nl2br(e($invoice->billing_address ?: '-')); ?>

            </div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Shipping Address</h5>
            </div>
            <div class="card-body">
              <div class="mb-2"><strong>Shipping Name:</strong>
                <?php echo e($invoice->shipping_name ?: ($invoice->customer_name ?: '-')); ?></div>
              <?php echo nl2br(e($invoice->shipping_address ?: ($invoice->billing_address ?: '-'))); ?>

            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom"><h5 class="mb-0">Dispatch From</h5></div>
            <div class="card-body"><?php echo nl2br(e($invoice->dispatch_from_address ?: ($invoice->branch?->address ?: '-'))); ?></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom"><h5 class="mb-0">Dispatch To</h5></div>
            <div class="card-body"><?php echo nl2br(e($invoice->dispatch_address ?: ($invoice->shipping_address ?: ($invoice->billing_address ?: '-')))); ?></div>
          </div>
        </div>
      </div>

      <div class="card mb-6">
        <div class="card-header border-bottom">
          <h5 class="mb-0">Invoice Items</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Item Name</th>
                  <th>Model No</th>
                  <th>HSN</th>
                  <th class="text-end">Qty</th>
                  <th>Product Type</th>
                  <th>Price Type</th>
                  <?php if($isDomesticInvoice): ?><th class="text-end">MRP</th><?php endif; ?>
                  <th class="text-end">Unit Price</th>
                  <?php if($isDomesticInvoice): ?>
                    <th class="text-end">Discount %</th>
                    <th class="text-end">Discount Amt</th>
                  <?php endif; ?>
                  <th class="text-end">Taxable</th>
                  <th class="text-end">Tax %</th>
                  <th class="text-end">Tax Amt</th>
                  <th class="text-end">Line Total</th>
                </tr>
              </thead>
              <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $invoice->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                  <?php ($linePricing = \App\Support\InvoiceItemDisplay::pricing($item)); ?>
                  <tr>
                    <td><?php echo e($index + 1); ?></td>
                    <td><?php echo e($item->item_name ?? '-'); ?></td>
                    <td><?php echo e($item->model_number ?? '-'); ?></td>
                    <td><?php echo e($item->hsn_code ?? '-'); ?></td>
                    <td class="text-end"><?php echo e(number_format((float) $item->qty, 0)); ?></td>
                    <td><?php echo e(ucfirst($item->product_type ?: 'professional')); ?></td>
                    <td><?php echo e(\App\Services\ProductPriceService::TYPES[$item->price_type ?? 'listing_price'] ?? 'Listing Price'); ?></td>
                    <?php if($isDomesticInvoice): ?><td class="text-end"><?php echo e($money($linePricing['mrp'])); ?></td><?php endif; ?>
                    <td class="text-end"><?php echo e($money($linePricing['unit_price'])); ?></td>
                    <?php if($isDomesticInvoice): ?>
                      <td class="text-end"><?php echo e($money($linePricing['discount_percent'])); ?></td>
                      <td class="text-end"><?php echo e($money($linePricing['discount_amount'])); ?></td>
                    <?php endif; ?>
                    <td class="text-end"><?php echo e($money($item->taxable_value ?? 0)); ?></td>
                    <td class="text-end"><?php echo e($money($item->tax_percent ?? 0)); ?></td>
                    <td class="text-end"><?php echo e($money($item->tax_amount ?? 0)); ?></td>
                    <td class="text-end fw-semibold"><?php echo e($money($item->line_total ?? 0)); ?></td>
                  </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                  <tr>
                    <td colspan="<?php echo e($isDomesticInvoice ? 15 : 12); ?>" class="text-center text-muted">No items found.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <?php if($invoice->items->count()): ?>
            <div class="row justify-content-end mt-4">
              <div class="col-md-4">
                <table class="table table-bordered">
                  <tr>
                    <th>Subtotal</th>
                    <td class="text-end"><?php echo e($money($displaySubtotal)); ?></td>
                  </tr>
                  <?php if($isDomesticInvoice && $displayDiscountTotal > 0): ?>
                    <tr>
                      <th>Total Discount Amount</th>
                      <td class="text-end"><?php echo e($money($displayDiscountTotal)); ?></td>
                    </tr>
                  <?php endif; ?>
                  <tr>
                    <th>Taxable Amount</th>
                    <td class="text-end">
                      <?php echo e($money($invoice->items->sum(fn ($item) => (float) ($item->taxable_value ?? 0)))); ?></td>
                  </tr>

                  <?php if($isIntraState): ?>
                    <tr>
                      <th>CGST</th>
                      <td class="text-end"><?php echo e(number_format((float) $invoice->tax_total / 2, 2)); ?></td>
                    </tr>
                    <tr>
                      <th>SGST</th>
                      <td class="text-end"><?php echo e(number_format((float) $invoice->tax_total / 2, 2)); ?></td>
                    </tr>
                  <?php else: ?>
                    <tr>
                      <th>IGST</th>
                      <td class="text-end"><?php echo e(number_format((float) $invoice->tax_total, 2)); ?></td>
                    </tr>
                  <?php endif; ?>

                  <?php if((float) ($invoice->cash_discount ?? 0) > 0): ?>
                    <tr>
                      <th>Cash Discount</th>
                      <td class="text-end">-<?php echo e($money($invoice->cash_discount)); ?></td>
                    </tr>
                  <?php endif; ?>

                  <?php if((float) ($invoice->installation_charge ?? 0) > 0): ?>
                    <tr>
                      <th>Installation Charges</th>
                      <td class="text-end"><?php echo e(number_format((float) $invoice->installation_charge, 2)); ?></td>
                    </tr>
                  <?php endif; ?>
                  <?php if((float) ($invoice->transport_charge ?? 0) > 0): ?>
                    <tr>
                      <th>Transport Charges</th>
                      <td class="text-end"><?php echo e(number_format((float) $invoice->transport_charge, 2)); ?></td>
                    </tr>
                  <?php endif; ?>
                  <?php if((float) ($invoice->courier_charge ?? 0) > 0): ?>
                    <tr>
                      <th>Courier Charges</th>
                      <td class="text-end"><?php echo e(number_format((float) $invoice->courier_charge, 2)); ?></td>
                    </tr>
                  <?php endif; ?>
                  <?php if((float) ($invoice->freight_charge ?? 0) > 0): ?>
                    <tr><th>Freight Charges</th><td class="text-end"><?php echo e(number_format((float) $invoice->freight_charge, 2)); ?></td></tr>
                  <?php endif; ?>
                  <?php if((float) ($invoice->packing_charge ?? 0) > 0): ?>
                    <tr><th>Packing Charges</th><td class="text-end"><?php echo e(number_format((float) $invoice->packing_charge, 2)); ?></td></tr>
                  <?php endif; ?>
                  <tr>
                    <th>Round Off</th>
                    <td class="text-end"><?php echo e(number_format((float) $invoice->round_off, 2)); ?></td>
                  </tr>
                  <tr>
                    <th>Grand Total</th>
                    <td class="text-end fw-semibold"><?php echo e($money($invoice->grand_total)); ?></td>
                  </tr>
                  <tr>
                    <th>Received Amount</th>
                    <td class="text-end text-success"><?php echo e(number_format((float) $invoice->paid_amount, 2)); ?></td>
                  </tr>
                  <tr>
                    <th>Balance Amount</th>
                    <td class="text-end text-danger"><?php echo e(number_format((float) $invoice->pending_amount, 2)); ?></td>
                  </tr>
                </table>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if($invoice->warrantyAttachments->isNotEmpty()): ?>
        <div class="card mb-6">
          <div class="card-header border-bottom"><h5 class="mb-0">Warranty Attachments</h5></div>
          <div class="list-group list-group-flush">
            <?php $__currentLoopData = $invoice->warrantyAttachments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attachment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                <span><i class="icon-base ti tabler-file-type-pdf text-danger me-2"></i><?php echo e($attachment->original_name); ?></span>
                <span class="text-nowrap"><a class="me-3" target="_blank" href="<?php echo e(route('document-attachments.download', ['attachment' => $attachment->id, 'inline' => 1])); ?>">View</a><a href="<?php echo e(route('document-attachments.download', $attachment)); ?>">Download</a></span>
              </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="row g-6">
        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Notes</h5>
            </div>
            <div class="card-body">
              <?php echo nl2br(e($invoice->notes ?: '-')); ?>

            </div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="card h-100">
            <div class="card-header border-bottom">
              <h5 class="mb-0">Terms & Payment Details</h5>
            </div>
            <div class="card-body">
              <div class="mb-3">
                <strong>Terms:</strong><br>
                <?php echo nl2br(e($invoice->terms ?: '-')); ?>

              </div>

              <div class="mb-2"><strong>Bank Name:</strong> <?php echo e($invoice->bank_name ?: '-'); ?></div>
              <div class="mb-2"><strong>A/c Name:</strong> <?php echo e($invoice->bank_account_name ?: '-'); ?></div>
              <div class="mb-2"><strong>A/c Number:</strong> <?php echo e($invoice->bank_account_no ?: '-'); ?></div>
              <div class="mb-2"><strong>IFSC Code:</strong> <?php echo e($invoice->bank_ifsc ?: '-'); ?></div>
              <div><strong>UPI ID:</strong> <?php echo e($invoice->upi_id ?: '-'); ?></div>
            </div>
          </div>
        </div>
      </div>

      <?php echo $__env->make('admin.partials.document-edit-log', [
        'editLogs' => $editLogs ?? collect(),
      ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const button = document.getElementById('print-invoice-button');
      const select = document.getElementById('invoice-print-type');
      const baseUrl = <?php echo json_encode(route($rolePrefix . '.invoices.print', $invoiceRouteParams), 512) ?>;
      button?.addEventListener('click', () => {
        const separator = baseUrl.includes('?') ? '&' : '?';
        window.open(baseUrl + separator + 'print_type=' + encodeURIComponent(select?.value || 'a4'), '_blank', 'noopener');
      });
    });
  </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/invoices/show.blade.php ENDPATH**/ ?>