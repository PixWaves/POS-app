<?php $__env->startSection('title', 'Proforma Invoice #<?php echo e($proformaInvoice->document_no); ?>'); ?>

<?php $__env->startSection('vendor-style'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
  <div class="row">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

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

        $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
        $status = strtolower($proformaInvoice->status ?? 'draft');
        $statusClass = match ($status) {
            'sent' => 'bg-label-info',
            'accepted' => 'bg-label-success',
            'rejected' => 'bg-label-danger',
            'expired' => 'bg-label-warning',
            'converted' => 'bg-label-primary',
            default => 'bg-label-secondary',
        };
        $routeBranch = request()->route('branch');
        $routeParams = $routeBranch
            ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
            : [];
        $proformaRouteParams = array_merge($routeParams, ['proformaInvoice' => $proformaInvoice->id]);
        $convertedInvoice = $proformaInvoice->convertedInvoice;
        $customerState = strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($proformaInvoice->customer_state ?? ''))));
        $storedTaxLabel = strtoupper(trim((string) ($proformaInvoice->tax_label ?? '')));
        $proformaTaxLabel =
            $customerState === 'TN' || $customerState === 'TAMILNADU' || str_contains($customerState, 'TAMIL NADU')
            || ($customerState === '' && in_array($storedTaxLabel, ['GST', 'CGST/SGST'], true))
                ? 'GST'
                : 'IGST';
        $money = fn ($value) => \App\Support\MoneyFormat::display($value);
        $isDomesticDocument = $proformaInvoice->items->isNotEmpty() && $proformaInvoice->items->every(
            fn ($item) => strtolower((string) ($item->product_type ?: ($item->product?->invoice_group ?: 'professional'))) === 'domestic'
        );
        $displayPricing = $proformaInvoice->items->map(
            fn ($item) => \App\Support\InvoiceItemDisplay::pricing($item, false)
        );
        $displaySubtotal = $isDomesticDocument
            ? (float) $displayPricing->sum('gross_amount')
            : (float) ($proformaInvoice->subtotal ?? 0);
        $displayDiscountTotal = $isDomesticDocument
            ? (float) $displayPricing->sum('discount_amount')
            : (float) ($proformaInvoice->discount_total ?? 0);
      ?>

      <div class="card mb-6">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div>
            <h4 class="mb-1">Proforma Invoice #<?php echo e($proformaInvoice->document_no); ?></h4>
            <span class="badge <?php echo e($statusClass); ?>"><?php echo e(ucfirst($proformaInvoice->status ?? 'draft')); ?></span>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <a href="<?php echo e(route($rolePrefix . '.proforma.print', $proformaRouteParams)); ?>" target="_blank"
              class="btn btn-sm btn-label-dark"><i class="icon-base ti tabler-printer me-1"></i>Print</a>

            <a href="<?php echo e(route($rolePrefix . '.proforma.pdf', $proformaRouteParams)); ?>"
              class="btn btn-sm btn-label-danger"><i class="icon-base ti tabler-file-type-pdf me-1"></i>PDF</a>

            <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.email')): ?>
              <form method="POST" action="<?php echo e(route($rolePrefix . '.proforma.email', $proformaRouteParams)); ?>"
                class="d-inline">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn btn-sm btn-label-warning">
                  <i class="icon-base ti tabler-mail me-1"></i>Email
                </button>
              </form>
            <?php endif; ?>

            <a href="#edit-history" class="btn btn-sm btn-label-secondary">
              <i class="icon-base ti tabler-history me-1"></i>Edit History
            </a>
            <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.edit')): ?>
              <a href="<?php echo e(route($rolePrefix . '.proforma.edit', $proformaRouteParams)); ?>"
                class="btn btn-sm btn-primary"><i class="icon-base ti tabler-edit me-1"></i>Edit</a>
            <?php endif; ?>

            <?php if($status !== 'converted' && \Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.move-to-invoice')): ?>
              <form method="POST" action="<?php echo e(route($rolePrefix . '.proforma.move-to-invoice', $proformaRouteParams)); ?>"
                class="move-to-invoice-form d-inline">
                <?php echo csrf_field(); ?>
                <button type="submit" class="btn btn-sm btn-success">
                  <i class="icon-base ti tabler-file-invoice me-1"></i>Move to Tax Invoice
                </button>
              </form>
            <?php endif; ?>

            <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.destroy')): ?>
              <form method="POST" action="<?php echo e(route($rolePrefix . '.proforma.destroy', $proformaRouteParams)); ?>"
                class="delete-proforma-form d-inline">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <button type="submit" class="btn btn-sm btn-danger">
                  <i class="icon-base ti tabler-trash me-1"></i>Delete
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <div class="card-body">
          <div class="row g-5 mb-5">
            <div class="col-md-4">
              <h6 class="mb-3">Document Details</h6>
              <p class="mb-1"><strong>Date:</strong>
                <?php echo e(\Carbon\Carbon::parse($proformaInvoice->document_date)->format('d/m/Y')); ?></p>
              <p class="mb-1"><strong>Validity:</strong>
                <?php echo e($proformaInvoice->expiry_date ? \Carbon\Carbon::parse($proformaInvoice->expiry_date)->format('d/m/Y') : '-'); ?>

              </p>
              <p class="mb-1"><strong>Place of Supply:</strong> <?php echo e($proformaInvoice->customer_state ?: 'Tamil Nadu'); ?>

              </p>
              <p class="mb-1"><strong>Created By:</strong> <?php echo e($proformaInvoice->creator?->name ?: '-'); ?></p>
              <p class="mb-1"><strong>Format:</strong> <?php echo e(ucfirst($proformaInvoice->invoice_format ?: 'professional')); ?></p>
              <p class="mb-1"><strong>Payment Mode:</strong> <?php echo e($proformaInvoice->payment_mode ?: '-'); ?></p>
              <?php if(strtoupper((string) $proformaInvoice->payment_mode) === 'CREDIT'): ?>
                <p class="mb-1"><strong>Credit Period:</strong> <?php echo e((int) $proformaInvoice->credit_period_days); ?> days</p>
              <?php endif; ?>
              <p class="mb-1"><strong>Warranty Letter:</strong> <?php echo e($proformaInvoice->attach_warranty_letter ? 'Master letter attached' : ($proformaInvoice->warrantyAttachments->isNotEmpty() ? $proformaInvoice->warrantyAttachments->count().' PDF file(s)' : 'Not attached')); ?></p>
              <p class="mb-1"><strong>Created At:</strong>
                <?php echo e($proformaInvoice->created_at ? $proformaInvoice->created_at->format('d/m/Y h:i A') : '-'); ?></p>
            </div>

            <div class="col-md-4">
              <h6 class="mb-3">Customer Details</h6>
              <p class="mb-1"><strong>Name:</strong> <?php echo e($proformaInvoice->customer_name ?: '-'); ?></p>
              <p class="mb-1"><strong>Phone:</strong> <?php echo e($proformaInvoice->customer_phone ?: '-'); ?></p>
              <p class="mb-1"><strong>Email:</strong> <?php echo e($proformaInvoice->customer_email ?: '-'); ?></p>
              <p class="mb-1"><strong>GSTIN:</strong> <?php echo e($proformaInvoice->customer_gstin ?: '-'); ?></p>
              <p class="mb-1"><strong>Marketer ID:</strong> <?php echo e($proformaInvoice->marketer_id ?: '-'); ?></p>
              <p class="mb-1"><strong>Sales Person:</strong> <?php echo e($proformaInvoice->marketingPerson?->name ?: ($proformaInvoice->marketing_person_name ?: '-')); ?></p>
              <p class="mb-1"><strong>Lead Source:</strong> <?php echo e($proformaInvoice->lead_source ?: '-'); ?></p>
            </div>

            <div class="col-md-4">
              <h6 class="mb-3">Addresses</h6>
              <p class="mb-2"><strong>Billing:</strong><br><?php echo e($proformaInvoice->billing_address ?: '-'); ?></p>
              <p class="mb-0"><strong>Shipping:</strong><br><?php echo e($proformaInvoice->shipping_address ?: '-'); ?></p>
              <?php if(filled($proformaInvoice->dispatch_from_address)): ?>
                <p class="mb-0 mt-3"><strong>Dispatch From:</strong><br><?php echo e($proformaInvoice->dispatch_from_address); ?></p>
              <?php endif; ?>
              <?php if(filled($proformaInvoice->dispatch_address)): ?>
                <p class="mb-0 mt-3"><strong>Dispatch To:</strong><br><?php echo e($proformaInvoice->dispatch_address); ?></p>
              <?php endif; ?>
              <p class="mb-0 mt-3"><strong>Converted Tax Invoice:</strong><br>
                <?php if($convertedInvoice && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.show')): ?>
                  <a href="<?php echo e(route($rolePrefix . '.invoices.show', array_merge($routeParams, ['invoice' => $convertedInvoice->id]))); ?>">
                    <?php echo e($convertedInvoice->document_no); ?>

                  </a>
                <?php else: ?>
                  -
                <?php endif; ?>
              </p>
              <div class="mt-3">
                <strong>Issuing Branch:</strong><br>
                <?php echo e($proformaInvoice->branch?->name ?: '-'); ?><br>
                <?php echo e($proformaInvoice->branch?->address ?: '-'); ?><br>
                Phone: <?php echo e($proformaInvoice->branch?->phone ?: '-'); ?><br>
                Email: <?php echo e($proformaInvoice->branch?->email ?: '-'); ?>

              </div>
            </div>
          </div>

          <?php if($proformaInvoice->warrantyAttachments->isNotEmpty()): ?>
            <div class="card border shadow-none mb-5">
              <div class="card-header border-bottom"><h5 class="mb-0">Warranty Attachments</h5></div>
              <div class="list-group list-group-flush">
                <?php $__currentLoopData = $proformaInvoice->warrantyAttachments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attachment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                    <span><i class="icon-base ti tabler-file-type-pdf text-danger me-2"></i><?php echo e($attachment->original_name); ?></span>
                    <span class="text-nowrap"><a class="me-3" target="_blank" href="<?php echo e(route('document-attachments.download', ['attachment' => $attachment->id, 'inline' => 1])); ?>">View</a><a href="<?php echo e(route('document-attachments.download', $attachment)); ?>">Download</a></span>
                  </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </div>
            </div>
          <?php endif; ?>

          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <thead class="table-light">
                <tr>
                  <th>#</th>
                  <th>Item</th>
                  <th>Model No</th>
                  <th>HSN</th>
                  <th class="text-end">Qty</th>
                  <th>Product Type</th>
                  <th>Price Type</th>
                  <?php if($isDomesticDocument): ?><th class="text-end">MRP</th><?php endif; ?>
                  <th class="text-end">Unit Price</th>
                  <?php if($isDomesticDocument): ?><th class="text-end">Discount %</th><?php endif; ?>
                  <th class="text-end">Taxable Value</th>
                  <th class="text-end">Tax %</th>
                  <th class="text-end">Amount</th>
                </tr>
              </thead>
              <tbody>
                <?php $__currentLoopData = $proformaInvoice->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <?php ($linePricing = \App\Support\InvoiceItemDisplay::pricing($item, false)); ?>
                  <tr>
                    <td><?php echo e($index + 1); ?></td>
                    <td>
                      <div class="fw-semibold"><?php echo e($item->item_name); ?></div>
                      <small class="text-muted">Unit Price: <?php echo e($money($linePricing['unit_price'])); ?></small>
                      <?php if($item->description): ?>
                        <br><small><?php echo e($item->description); ?></small>
                      <?php endif; ?>
                    </td>
                    <td><?php echo e($item->model_number ?: '-'); ?></td>
                    <td><?php echo e($item->hsn_code ?: '-'); ?></td>
                    <td class="text-end"><?php echo e(number_format((float) $item->qty, 0)); ?></td>
                    <td><?php echo e(ucfirst($item->product_type ?: 'professional')); ?></td>
                    <td><?php echo e(\App\Services\ProductPriceService::TYPES[$item->price_type ?? 'listing_price'] ?? 'Listing Price'); ?></td>
                    <?php if($isDomesticDocument): ?><td class="text-end"><?php echo e($money($linePricing['mrp'])); ?></td><?php endif; ?>
                    <td class="text-end"><?php echo e($money($linePricing['unit_price'])); ?></td>
                    <?php if($isDomesticDocument): ?><td class="text-end"><?php echo e($money($linePricing['discount_percent'])); ?>%</td><?php endif; ?>
                    <td class="text-end"><?php echo e($money($item->taxable_value)); ?></td>
                    <td class="text-end"><?php echo e(number_format((float) $item->tax_percent, 0)); ?>%</td>
                    <td class="text-end"><?php echo e($money($item->line_total)); ?></td>
                  </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </tbody>
            </table>
          </div>

          <div class="row justify-content-end mt-4">
            <div class="col-md-5">
              <table class="table table-sm">
                <tr>
                  <th>Subtotal</th>
                  <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format($displaySubtotal, 2)); ?></td>
                </tr>
                <tr>
                  <th>Total Discount Amount</th>
                  <td class="text-end">- <?php echo e($currencySymbol); ?> <?php echo e(number_format($displayDiscountTotal, 2)); ?></td>
                </tr>
                <tr>
                  <th>Taxable Amount</th>
                  <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format($proformaInvoice->items->sum(fn ($item) => (float) ($item->taxable_value ?? 0)), 2)); ?></td>
                </tr>
                <?php if((float) ($proformaInvoice->cash_discount ?? 0) > 0): ?>
                  <tr>
                    <th class="fw-normal">Cash Discount</th>
                    <td class="text-end">- <?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $proformaInvoice->cash_discount, 2)); ?></td>
                  </tr>
                <?php endif; ?>
                <tr>
                  <th><?php echo e($proformaTaxLabel); ?> Total</th>
                  <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $proformaInvoice->tax_total, 2)); ?></td>
                </tr>
                <?php if((float) ($proformaInvoice->installation_charge ?? 0) > 0): ?>
                  <tr>
                    <th>Installation Charges</th>
                    <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $proformaInvoice->installation_charge, 2)); ?></td>
                  </tr>
                <?php endif; ?>
                <?php if((float) ($proformaInvoice->transport_charge ?? 0) > 0): ?>
                  <tr>
                    <th>Transport Charges</th>
                    <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $proformaInvoice->transport_charge, 2)); ?></td>
                  </tr>
                <?php endif; ?>
                <?php if((float) ($proformaInvoice->courier_charge ?? 0) > 0): ?>
                  <tr>
                    <th>Courier Charges</th>
                    <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $proformaInvoice->courier_charge, 2)); ?></td>
                  </tr>
                <?php endif; ?>
                <?php if((float) ($proformaInvoice->freight_charge ?? 0) > 0): ?>
                  <tr><th>Freight Charges</th><td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $proformaInvoice->freight_charge, 2)); ?></td></tr>
                <?php endif; ?>
                <?php if((float) ($proformaInvoice->packing_charge ?? 0) > 0): ?>
                  <tr><th>Packing Charges</th><td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $proformaInvoice->packing_charge, 2)); ?></td></tr>
                <?php endif; ?>
                <tr>
                  <th>Round Off</th>
                  <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $proformaInvoice->round_off, 2)); ?></td>
                </tr>
                <tr>
                  <th>Grand Total</th>
                  <td class="text-end"><strong><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $proformaInvoice->grand_total, 2)); ?></strong>
                  </td>
                </tr>
                <tr><th>Received Amount</th><td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) ($proformaInvoice->paid_amount ?? 0), 2)); ?></td></tr>
                <tr><th>Balance Amount</th><td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e(number_format(max((float) $proformaInvoice->grand_total - (float) ($proformaInvoice->paid_amount ?? 0), 0), 2)); ?></td></tr>
                <tr>
                  <th>Amount in Words</th>
                  <td class="text-end"><?php echo e($proformaInvoice->amount_in_words ?: '-'); ?></td>
                </tr>
              </table>
            </div>
          </div>

          <div class="mt-5">
            <h5>Terms and Conditions</h5>
            <?php echo nl2br(e($proformaInvoice->terms ?: 'No terms added.')); ?>

          </div>

          <div class="mt-4">
            <h5>Bank Details</h5>
            <p class="mb-0">
              <strong>Name:</strong> <?php echo e($proformaInvoice->bank_account_name ?: '-'); ?><br>
              <strong>Bank:</strong> <?php echo e($proformaInvoice->bank_name ?: '-'); ?><br>
              <strong>A/c No:</strong> <?php echo e($proformaInvoice->bank_account_no ?: '-'); ?><br>
              <strong>IFSC:</strong> <?php echo e($proformaInvoice->bank_ifsc ?: '-'); ?><br>
              <strong>UPI:</strong> <?php echo e($proformaInvoice->upi_id ?: '-'); ?>

            </p>
          </div>
        </div>
      </div>

      <?php echo $__env->make('admin.partials.document-edit-log', [
        'editLogs' => $editLogs ?? collect(),
        'currencySymbol' => $currencySymbol,
      ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const pendingForms = new WeakSet();

      function submitOnce(form) {
        if (pendingForms.has(form)) {
          Swal.fire({
            icon: 'warning',
            title: 'Already processing',
            text: 'Please wait for the current action to finish.'
          });
          return;
        }

        pendingForms.add(form);
        form.querySelectorAll('button[type="submit"]').forEach(button => {
          button.disabled = true;
        });
        HTMLFormElement.prototype.submit.call(form);
      }

      document.querySelectorAll('.move-to-invoice-form').forEach(form => {
        form.addEventListener('submit', function(e) {
          e.preventDefault();
          Swal.fire({
            title: 'Move to tax invoice?',
            text: 'This will open invoice create page with customer and items prefilled. Stock will reduce only after invoice save.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, continue',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-success me-2',
              cancelButton: 'btn btn-label-secondary'
            },
            buttonsStyling: false,
          }).then((result) => {
            if (result.isConfirmed) submitOnce(form);
          });
        });
      });

      document.querySelectorAll('.delete-proforma-form').forEach(form => {
        form.addEventListener('submit', function(e) {
          e.preventDefault();
          Swal.fire({
            title: 'Delete this proforma?',
            text: 'This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-danger me-2',
              cancelButton: 'btn btn-label-secondary'
            },
            buttonsStyling: false,
          }).then((result) => {
            if (result.isConfirmed) submitOnce(form);
          });
        });
      });
    });
  </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/proforma/show.blade.php ENDPATH**/ ?>