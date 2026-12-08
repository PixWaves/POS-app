<?php $__env->startSection('title', ($partyLabel ?? 'Dealer') . ' Details'); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1"><?php echo e($dealer->business_name); ?></h4>
          <p class="text-muted mb-0"><?php echo e($dealer->dealer_code); ?></p>
        </div>

        <div class="d-flex gap-2 flex-wrap">
          <a href="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.index', $routeParams)); ?>" class="btn btn-label-secondary">Back</a>
          <?php if(($partyType ?? 'dealer') === 'dealer' && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.create')): ?>
            <a href="<?php echo e(route($rolePrefix . '.invoice-payments.create', $routeParams + ['dealer_id' => $dealer->id])); ?>"
              class="btn btn-label-info">Add Collection</a>
          <?php endif; ?>
          <?php if($canManageDealers): ?>
            <a href="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.edit', $routeParams + ['dealer' => $dealer->id])); ?>"
              class="btn btn-primary">Edit</a>
            <form method="POST" action="<?php echo e(route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.destroy', $routeParams + ['dealer' => $dealer->id])); ?>"
              onsubmit="return confirm('Delete this <?php echo e(strtolower($partyLabel ?? 'dealer')); ?>?')">
              <?php echo csrf_field(); ?>
              <?php echo method_field('DELETE'); ?>
              <button type="submit" class="btn btn-label-danger">Delete</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header"><h5 class="mb-0"><?php echo e($partyLabel ?? 'Dealer'); ?> Info</h5></div>
        <div class="card-body">
          <div class="mb-2"><strong>Branch:</strong> <?php echo e($dealer->branch?->name ?: 'Shared'); ?></div>
          <div class="mb-2"><strong>Contact:</strong> <?php echo e($dealer->contact_person ?: '-'); ?></div>
          <div class="mb-2"><strong>Phone:</strong> <?php echo e($dealer->phone ?: '-'); ?></div>
          <div class="mb-2"><strong>Email:</strong> <?php echo e($dealer->email ?: '-'); ?></div>
          <div class="mb-2"><strong>GSTIN:</strong> <?php echo e($dealer->gstin ?: '-'); ?></div>
          <div class="mb-2"><strong>PAN:</strong> <?php echo e($dealer->pan_no ?: '-'); ?></div>
          <div class="mb-2"><strong>State:</strong> <?php echo e($dealer->state ?: '-'); ?></div>
          <div class="mb-2"><strong>City:</strong> <?php echo e($dealer->city ?: '-'); ?></div>
          <div class="mb-2"><strong>Status:</strong>
            <span class="badge bg-label-<?php echo e($dealer->status ? 'success' : 'danger'); ?>">
              <?php echo e($dealer->status ? 'Active' : 'Inactive'); ?>

            </span>
          </div>
          <?php if($dealer->application_path): ?>
            <div class="mt-3">
              <a href="<?php echo e(asset('storage/' . $dealer->application_path)); ?>" target="_blank" class="btn btn-sm btn-label-primary">
                View <?php echo e($partyLabel ?? 'Dealer'); ?> Application
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header"><h5 class="mb-0">Credit Details</h5></div>
        <div class="card-body">
          <div class="mb-2"><strong>Opening Balance:</strong> <?php echo e(number_format((float) $creditDetails['opening_balance'], 2)); ?></div>
          <div class="mb-2"><strong>Credit Limit:</strong> <?php echo e(number_format((float) $creditDetails['credit_limit'], 2)); ?></div>
          <div class="mb-2"><strong>Pending Invoices:</strong> <?php echo e(number_format((float) $creditDetails['invoice_pending'], 2)); ?></div>
          <div class="mb-2"><strong>Current Outstanding:</strong> <?php echo e(number_format((float) $creditDetails['current_outstanding'], 2)); ?></div>
          <div class="mb-2"><strong>Available Credit:</strong> <?php echo e(number_format((float) $creditDetails['available_credit'], 2)); ?></div>
          <div class="mb-2"><strong>Terms (Days):</strong> <?php echo e($dealer->payment_terms_days ?? 0); ?></div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header"><h5 class="mb-0"><?php echo e(($partyType ?? 'dealer') === 'vendor' ? 'Purchase Summary' : 'Sales Summary'); ?></h5></div>
        <div class="card-body">
          <div class="mb-2"><strong>Total Invoices:</strong> <?php echo e((int) ($salesSummary->invoice_count ?? 0)); ?></div>
          <div class="mb-2"><strong>Total Sales:</strong> <?php echo e(number_format((float) ($salesSummary->total_sales ?? 0), 2)); ?></div>
          <div class="mb-2"><strong>Total Paid:</strong> <?php echo e(number_format((float) ($salesSummary->total_paid ?? 0), 2)); ?></div>
          <div class="mb-2"><strong>Total Pending:</strong> <?php echo e(number_format((float) ($salesSummary->total_pending ?? 0), 2)); ?></div>
          <div class="mt-3">
            <strong>Billing Address</strong>
            <div class="text-muted"><?php echo nl2br(e($dealer->billing_address ?: '-')); ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h5 class="mb-0"><?php echo e(($partyType ?? 'dealer') === 'vendor' ? 'Purchase Details' : 'Sales Details'); ?></h5></div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Invoice No</th>
                <th>Date</th>
                <th>Branch</th>
                <th class="text-end">Grand Total</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Pending</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($invoice->document_no); ?></td>
                  <td><?php echo e(optional($invoice->document_date)->format('d-m-Y')); ?></td>
                  <td><?php echo e($invoice->branch?->name ?: '-'); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $invoice->grand_total, 2)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $invoice->paid_amount, 2)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $invoice->pending_amount, 2)); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">No invoice history found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">
          <?php echo e($invoices->links()); ?>

        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h5 class="mb-0">Stock Details</h5></div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Item</th>
                <th>Model</th>
                <th>HSN</th>
                <th class="text-end">Qty Sold</th>
                <th class="text-end">Taxable</th>
                <th class="text-end">Line Total</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $stockSummary; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($row->item_name); ?></td>
                  <td><?php echo e($row->model_number); ?></td>
                  <td><?php echo e($row->hsn_code); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $row->total_qty, 2)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $row->taxable_total, 2)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $row->line_total, 2)); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">No dealer stock movement from invoices yet.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header"><h5 class="mb-0">Payment History</h5></div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Date</th>
                <th>Invoice</th>
                <th>Branch</th>
                <th>Mode</th>
                <th class="text-end">Amount</th>
                <th>Reference</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $paymentHistory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e(optional($payment->payment_date)->format('d-m-Y')); ?></td>
                  <td><?php echo e($payment->invoice?->document_no ?: '-'); ?></td>
                  <td><?php echo e($payment->branch?->name ?: '-'); ?></td>
                  <td><?php echo e(strtoupper($payment->payment_mode ?: '-')); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $payment->amount, 2)); ?></td>
                  <td><?php echo e($payment->reference_number ?: '-'); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">No dealer payment history found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">
          <?php echo e($paymentHistory->links()); ?>

        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/dealers/show.blade.php ENDPATH**/ ?>