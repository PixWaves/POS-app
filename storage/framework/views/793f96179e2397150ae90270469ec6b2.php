<?php $__env->startSection('title', 'Pending Collections'); ?>

<?php $__env->startSection('content'); ?>
  <?php
    $money = fn ($value) => number_format((float) $value, 2);
    $invoiceRoute = fn ($invoice) => route(
        $rolePrefix . '.invoices.show',
        $routeParams + ['invoice' => $invoice->id],
    );
  ?>

  <div class="row g-4">
    <div class="col-12"><?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

    <div class="col-12">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <h4 class="mb-1">Pending Collections</h4>
          <p class="text-muted mb-0">Invoices stay here until their full pending amount is collected.</p>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card h-100"><div class="card-body">
        <div class="text-muted">Pending Invoices</div>
        <h3 class="mb-0"><?php echo e(number_format((int) ($summary['invoice_count'] ?? 0))); ?></h3>
      </div></div>
    </div>
    <div class="col-md-4">
      <div class="card h-100"><div class="card-body">
        <div class="text-muted">Pending Amount</div>
        <h3 class="mb-0 text-danger"><?php echo e($money($summary['pending_total'] ?? 0)); ?></h3>
      </div></div>
    </div>
    <div class="col-md-4">
      <div class="card h-100"><div class="card-body">
        <div class="text-muted">Overdue Invoices</div>
        <h3 class="mb-0 text-warning"><?php echo e(number_format((int) ($summary['overdue_count'] ?? 0))); ?></h3>
      </div></div>
    </div>

    <div class="col-12">
      <div class="card"><div class="card-body">
        <form method="GET" class="row g-3">
          <?php if(! $isBranchRestricted): ?>
            <div class="col-md-3">
              <label class="form-label">Branch</label>
              <select name="branch_id" class="form-select">
                <option value="">All Branches</option>
                <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($branch->id); ?>" <?php if((string) request('branch_id') === (string) $branch->id): echo 'selected'; endif; ?>><?php echo e($branch->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
          <?php endif; ?>
          <div class="col-md-5">
            <label class="form-label">Search</label>
            <input type="text" name="search" value="<?php echo e(request('search')); ?>" class="form-control"
              placeholder="Invoice no, customer, mobile, dealer code or name">
          </div>
          <div class="col-md-3 d-flex align-items-end gap-2">
            <button class="btn btn-primary" type="submit">Filter</button>
            <a href="<?php echo e(url()->current()); ?>" class="btn btn-label-secondary">Reset</a>
          </div>
        </form>
      </div></div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Invoice / Customer</th>
                <th>Due Details</th>
                <th class="text-end">Invoice</th>
                <th class="text-end">Received</th>
                <th class="text-end">Pending</th>
                <th>Latest Feedback</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                  $dueDate = $invoice->due_date;
                  $isOverdue = $dueDate?->isBefore(today()) ?? false;
                  $latest = $invoice->latestCollectionFollowup;
                  $paymentCreateRoute = \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoice-payments.create')
                    ? route($rolePrefix . '.invoice-payments.create', $routeParams + ['invoice_id' => $invoice->id])
                    : null;
                ?>
                <tr>
                  <td style="min-width:220px">
                    <a href="<?php echo e($invoiceRoute($invoice)); ?>" class="fw-semibold"><?php echo e($invoice->document_no); ?></a>
                    <div><?php echo e($invoice->dealer?->business_name ?: $invoice->customer_name); ?></div>
                    <small class="text-muted"><?php echo e($invoice->customer_phone ?: '-'); ?> · <?php echo e($invoice->branch?->name ?: '-'); ?></small>
                  </td>
                  <td style="min-width:145px">
                    <div>Invoice: <?php echo e(optional($invoice->document_date)->format('d-m-Y')); ?></div>
                    <?php if($dueDate): ?>
                      <div class="fw-semibold text-<?php echo e($isOverdue ? 'danger' : 'body'); ?>">Due: <?php echo e($dueDate->format('d-m-Y')); ?></div>
                      <span class="badge bg-label-<?php echo e($isOverdue ? 'danger' : 'info'); ?>"><?php echo e($isOverdue ? 'Overdue' : 'Credit'); ?></span>
                    <?php else: ?>
                      <span class="badge bg-label-secondary">No credit due date</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end"><?php echo e($money($invoice->grand_total)); ?></td>
                  <td class="text-end text-success"><?php echo e($money($invoice->paid_amount)); ?></td>
                  <td class="text-end text-danger fw-semibold"><?php echo e($money($invoice->pending_amount)); ?></td>
                  <td style="min-width:230px">
                    <?php if($latest): ?>
                      <div class="fw-semibold"><?php echo e(ucwords(str_replace('_', ' ', $latest->contact_status))); ?></div>
                      <div><?php echo e(\Illuminate\Support\Str::limit($latest->feedback, 100)); ?></div>
                      <small class="text-muted">
                        <?php echo e(optional($latest->contacted_at)->format('d-m-Y h:i A')); ?> by <?php echo e($latest->creator?->name ?: 'User'); ?>

                        <?php if($latest->next_follow_up_date): ?> · Next: <?php echo e($latest->next_follow_up_date->format('d-m-Y')); ?> <?php endif; ?>
                      </small>
                    <?php else: ?>
                      <span class="text-muted">No feedback yet</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end" style="min-width:185px">
                    <div class="d-flex flex-column gap-2 align-items-end">
                      <?php if($paymentCreateRoute): ?>
                        <a href="<?php echo e($paymentCreateRoute); ?>" class="btn btn-sm btn-success">Record Collection</a>
                      <?php endif; ?>
                      <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#feedback-<?php echo e($invoice->id); ?>">
                        Update Feedback
                      </button>
                      <?php if($invoice->collectionFollowups->isNotEmpty()): ?>
                        <button class="btn btn-sm btn-label-info" type="button" data-bs-toggle="collapse" data-bs-target="#history-<?php echo e($invoice->id); ?>">
                          History (<?php echo e($invoice->collectionFollowups->count()); ?>)
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
                <tr class="collapse" id="feedback-<?php echo e($invoice->id); ?>">
                  <td colspan="7" class="bg-light-subtle">
                    <form method="POST" action="<?php echo e(route($rolePrefix . '.pending-collections.feedback', $routeParams + ['invoice' => $invoice->id])); ?>" class="row g-3">
                      <?php echo csrf_field(); ?>
                      <div class="col-md-3">
                        <label class="form-label">Contact Result</label>
                        <select name="contact_status" class="form-select" required>
                          <?php $__currentLoopData = ['contacted' => 'Contacted', 'no_answer' => 'No Answer', 'promised' => 'Payment Promised', 'disputed' => 'Invoice Disputed', 'callback' => 'Call Back', 'other' => 'Other']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($value); ?>"><?php echo e($label); ?></option>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">Feedback</label>
                        <textarea name="feedback" class="form-control" rows="2" maxlength="3000" required placeholder="Contact result, payment promise, or reason for delay"></textarea>
                      </div>
                      <div class="col-md-2">
                        <label class="form-label">Next Follow-up</label>
                        <input type="date" name="next_follow_up_date" class="form-control">
                      </div>
                      <div class="col-md-1 d-flex align-items-end">
                        <button class="btn btn-primary w-100" type="submit">Save</button>
                      </div>
                    </form>
                  </td>
                </tr>
                <?php if($invoice->collectionFollowups->isNotEmpty()): ?>
                  <tr class="collapse" id="history-<?php echo e($invoice->id); ?>">
                    <td colspan="7" class="bg-light-subtle">
                      <div class="fw-semibold mb-2">Feedback History</div>
                      <?php $__currentLoopData = $invoice->collectionFollowups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $followup): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="border-start border-primary ps-3 mb-3">
                          <div class="fw-semibold"><?php echo e(ucwords(str_replace('_', ' ', $followup->contact_status))); ?> · <?php echo e(optional($followup->contacted_at)->format('d-m-Y h:i A')); ?></div>
                          <div><?php echo e($followup->feedback); ?></div>
                          <small class="text-muted">By <?php echo e($followup->creator?->name ?: 'User'); ?><?php if($followup->next_follow_up_date): ?> · Next follow-up <?php echo e($followup->next_follow_up_date->format('d-m-Y')); ?><?php endif; ?></small>
                        </div>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </td>
                  </tr>
                <?php endif; ?>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="text-center py-5 text-muted">No pending invoices. All collections are complete.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="card-body border-top"><?php echo e($invoices->links()); ?></div>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/pending-collections/index.blade.php ENDPATH**/ ?>