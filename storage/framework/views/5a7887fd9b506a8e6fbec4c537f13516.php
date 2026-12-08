<?php $__env->startSection('title', 'Customer Details'); ?>

<?php $__env->startSection('content'); ?>
  <?php
    if (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } else {
        $rolePrefix = 'admin';
    }

    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
  ?>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <h4 class="mb-3"><?php echo e($customer->name); ?></h4>
          <div class="mb-2"><strong>Phone:</strong> <?php echo e($customer->phone ?: '-'); ?></div>
          <div class="mb-2"><strong>Email:</strong> <?php echo e($customer->email ?: '-'); ?></div>
          <div class="mb-2"><strong>GSTIN:</strong> <?php echo e($customer->gstin ?: '-'); ?></div>
          <div class="mb-2"><strong>PAN:</strong> <?php echo e($customer->pan ?: '-'); ?></div>
          <div class="mb-2"><strong>State:</strong> <?php echo e($customer->state ?: '-'); ?></div>
          <div class="mb-2"><strong>Billing Address:</strong><br><?php echo e($customer->billing_address ?: '-'); ?></div>
          <div><strong>Shipping Address:</strong><br><?php echo e($customer->shipping_address ?: '-'); ?></div>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="card">
            <div class="card-body">
              <small>Total Purchase</small>
              <h5 class="mb-0"><?php echo e($currencySymbol); ?> <?php echo e(number_format($summary['total_purchase'], 2)); ?></h5>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card">
            <div class="card-body">
              <small>Total Paid</small>
              <h5 class="mb-0"><?php echo e($currencySymbol); ?> <?php echo e(number_format($summary['total_paid'], 2)); ?></h5>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card">
            <div class="card-body">
              <small>Pending</small>
              <h5 class="mb-0 text-danger"><?php echo e($currencySymbol); ?> <?php echo e(number_format($summary['total_pending'], 2)); ?></h5>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card">
            <div class="card-body">
              <small>Invoices</small>
              <h5 class="mb-0"><?php echo e($summary['invoice_count']); ?></h5>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="mb-0">Invoice History</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-bordered mb-0">
            <thead>
              <tr>
                <th>Invoice No</th>
                <th>Date</th>
                <th>Status</th>
                <th>Payment</th>
                <th>Total</th>
                <th>Pending</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $customer->invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($invoice->document_no); ?></td>
                  <td><?php echo e(optional($invoice->document_date)->format('d-m-Y')); ?></td>
                  <td><span class="badge bg-label-info"><?php echo e(ucfirst($invoice->status)); ?></span></td>
                  <td>
                    <span
                      class="badge bg-label-<?php echo e($invoice->payment_status === 'paid' ? 'success' : ($invoice->payment_status === 'partial' ? 'warning' : 'danger')); ?>">
                      <?php echo e(ucfirst($invoice->payment_status)); ?>

                    </span>
                  </td>
                  <td><?php echo e($currencySymbol); ?> <?php echo e(number_format($invoice->grand_total, 2)); ?></td>
                  <td><?php echo e($currencySymbol); ?> <?php echo e(number_format($invoice->pending_amount, 2)); ?></td>
                  <td>
                    <a href="<?php echo e(route($rolePrefix . '.invoices.show', $rolePrefix === 'admin' ? ['invoice' => $invoice->id] : ['branch' => $invoice->branch_id ?: request()->route('branch'), 'invoice' => $invoice->id])); ?>"
                      class="btn btn-sm btn-outline-primary">
                      View
                    </a>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="7" class="text-center py-4">No invoice history found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/customers/show.blade.php ENDPATH**/ ?>