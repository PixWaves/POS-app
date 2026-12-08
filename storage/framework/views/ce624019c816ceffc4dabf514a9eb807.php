<?php $__env->startSection('title', 'Payment Entries'); ?>

<?php $__env->startSection('content'); ?>
  <?php
    $money = fn ($value) => number_format((float) $value, 2);
  ?>

  <div class="row g-4">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <h4 class="mb-1">Payment Entries</h4>
          <p class="text-muted mb-0">Customer, dealer, and reseller payment history with pending dues.</p>
        </div>

        <?php if($canManagePayments): ?>
          <a href="<?php echo e(route($rolePrefix . '.invoice-payments.create', $routeParams)); ?>" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i>
            Add Payment Entry
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Entries</div>
          <h3 class="mb-0"><?php echo e(number_format((int) ($summary->total_entries ?? 0))); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Total Collection</div>
          <h3 class="mb-0"><?php echo e($money($summary->total_amount ?? 0)); ?></h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Pending Invoices</div>
          <h3 class="mb-0"><?php echo e(number_format((int) ($pendingInvoiceCount ?? 0))); ?></h3>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <?php if(!$isBranchRestricted): ?>
              <div class="col-md-2">
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select">
                  <option value="">All Branches</option>
                  <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($branch->id); ?>" <?php if((string) request('branch_id') === (string) $branch->id): echo 'selected'; endif; ?>>
                      <?php echo e($branch->name); ?>

                    </option>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
              </div>
            <?php endif; ?>

            <div class="col-md-3">
              <label class="form-label">Dealer / Reseller Filter</label>
              <select name="dealer_id" class="form-select">
                <option value="">All Parties</option>
                <?php $__currentLoopData = $dealers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dealer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($dealer->id); ?>" <?php if((string) request('dealer_id') === (string) $dealer->id): echo 'selected'; endif; ?>>
                    <?php echo e($dealer->dealer_code); ?> - <?php echo e($dealer->business_name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>

            <div class="col-md-2">
              <label class="form-label">Mode</label>
              <select name="payment_mode" class="form-select">
                <option value="">All</option>
                <?php $__currentLoopData = ['CASH', 'UPI', 'BANK', 'ONLINE', 'CARD', 'CHEQUE']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mode): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($mode); ?>" <?php if(request('payment_mode') === $mode): echo 'selected'; endif; ?>><?php echo e($mode); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>

            <div class="col-md-2">
              <label class="form-label">From</label>
              <input type="date" name="from_date" class="form-control" value="<?php echo e(request('from_date')); ?>">
            </div>

            <div class="col-md-2">
              <label class="form-label">To</label>
              <input type="date" name="to_date" class="form-control" value="<?php echo e(request('to_date')); ?>">
            </div>

            <div class="col-md-3">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control"
                value="<?php echo e(request('search')); ?>" placeholder="Invoice no / customer / dealer / reference">
            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary w-100">Filter</button>
              <a href="<?php echo e(url()->current()); ?>" class="btn btn-label-secondary">Reset</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h5 class="mb-0">Payment History</h5>
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Date</th>
                <th>Invoice</th>
                <th>Customer / Dealer</th>
                <th>Branch</th>
                <th>Mode</th>
                <th class="text-end">Amount</th>
                <th>Reference</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $payments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $payment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e(optional($payment->payment_date)->format('d-m-Y')); ?></td>
                  <td><?php echo e($payment->invoice?->document_no ?: '-'); ?></td>
                  <td><?php echo e($payment->dealer?->business_name ?: ($payment->invoice?->customer_name ?: '-')); ?></td>
                  <td><?php echo e($payment->branch?->name ?: '-'); ?></td>
                  <td><?php echo e(strtoupper($payment->payment_mode ?: '-')); ?></td>
                  <td class="text-end"><?php echo e($money($payment->amount)); ?></td>
                  <td><?php echo e($payment->reference_number ?: '-'); ?></td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.show')): ?>
                        <a href="<?php echo e(route($rolePrefix . '.invoice-payments.show', $routeParams + ['invoice_payment' => $payment->id])); ?>"
                          class="btn btn-sm btn-label-info"><i class="icon-base ti tabler-eye me-1"></i>View</a>
                      <?php endif; ?>
                      <?php if($canManagePayments && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.edit')): ?>
                        <a href="<?php echo e(route($rolePrefix . '.invoice-payments.edit', $routeParams + ['invoice_payment' => $payment->id])); ?>"
                          class="btn btn-sm btn-primary"><i class="icon-base ti tabler-edit me-1"></i>Edit</a>
                      <?php endif; ?>
                      <?php if($canManagePayments && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.destroy')): ?>
                        <form method="POST"
                          action="<?php echo e(route($rolePrefix . '.invoice-payments.destroy', $routeParams + ['invoice_payment' => $payment->id])); ?>"
                          onsubmit="return confirm('Delete this payment entry?')">
                          <?php echo csrf_field(); ?>
                          <?php echo method_field('DELETE'); ?>
                          <button type="submit" class="btn btn-sm btn-label-danger">
                            <i class="icon-base ti tabler-trash me-1"></i>Delete
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">No payment entries found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">
          <?php echo e($payments->links()); ?>

        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <h5 class="mb-0">Pending Dues List</h5>
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Invoice</th>
                <th>Date</th>
                <th>Due Date</th>
                <th>Customer / Dealer</th>
                <th>Branch</th>
                <th class="text-end">Grand Total</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Pending</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $pendingInvoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($invoice->document_no); ?></td>
                  <td><?php echo e(optional($invoice->document_date)->format('d-m-Y')); ?></td>
                  <td class="<?php echo e($invoice->due_date?->isBefore(today()) ? 'text-danger fw-semibold' : ''); ?>"><?php echo e($invoice->due_date?->format('d-m-Y') ?: '-'); ?></td>
                  <td><?php echo e($invoice->dealer?->business_name ?: ($invoice->customer_name ?: '-')); ?></td>
                  <td><?php echo e($invoice->branch?->name ?: '-'); ?></td>
                  <td class="text-end"><?php echo e($money($invoice->grand_total)); ?></td>
                  <td class="text-end text-success"><?php echo e($money($invoice->paid_amount)); ?></td>
                  <td class="text-end text-danger"><?php echo e($money($invoice->pending_amount)); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">No pending invoices found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/invoice-payments/index.blade.php ENDPATH**/ ?>