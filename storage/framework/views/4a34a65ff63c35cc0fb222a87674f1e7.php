<?php $__env->startSection('title', 'Vouchers'); ?>

<?php $__env->startSection('vendor-style'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
  <?php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . number_format((float) $value, 2);
    $badgeClass = fn ($type) => match ($type) {
        'asset' => 'info',
        'liability' => 'warning',
        'income' => 'success',
        'expense' => 'danger',
        'equity' => 'primary',
        default => 'secondary',
    };
  ?>

  <div class="container-fluid">
    <?php if(session('success')): ?>
      <div class="alert alert-success alert-dismissible mb-3" role="alert">
        <?php echo e(session('success')); ?>

        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if($errors->any()): ?>
      <div class="alert alert-danger mb-3">
        <ul class="mb-0 ps-3">
          <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li><?php echo e($error); ?></li>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="row g-3 mb-3">
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Income</div>
            <h4 class="mb-0 text-success"><?php echo e($money($totals['income'])); ?></h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Expense</div>
            <h4 class="mb-0 text-danger"><?php echo e($money($totals['expense'])); ?></h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Taxable</div>
            <h4 class="mb-0"><?php echo e($money($totals['taxable'])); ?></h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">GST</div>
            <h4 class="mb-0 text-warning"><?php echo e($money($totals['gst'])); ?></h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Current Cash</div>
            <h4 class="mb-0"><?php echo e($money($balances['current_cash_balance'] ?? 0)); ?></h4>
          </div>
        </div>
      </div>
      <?php if($rolePrefix !== 'billing'): ?>
        <div class="col-md-6 col-xl-2">
          <div class="card h-100">
            <div class="card-body">
              <div class="text-muted">Current Online</div>
              <h4 class="mb-0"><?php echo e($money($balances['current_online_balance'] ?? 0)); ?></h4>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-6 col-xl-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Received GST</div>
            <h4 class="mb-0 text-success"><?php echo e($money($totals['income_gst'] ?? 0)); ?></h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Paid GST</div>
            <h4 class="mb-0 text-danger"><?php echo e($money($totals['expense_gst'] ?? 0)); ?></h4>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">Filing GST Amount</div>
            <h4 class="mb-0 <?php echo e(($totals['filing_gst'] ?? 0) >= 0 ? 'text-warning' : 'text-success'); ?>"><?php echo e($money($totals['filing_gst'] ?? 0)); ?></h4>
            <div class="small text-muted">Voucher entries only</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-4">
        <div class="card h-100">
          <div class="card-body">
            <div class="text-muted">TDS Held / Deducted</div>
            <h4 class="mb-0 text-warning"><?php echo e($money($totals['tds'] ?? 0)); ?></h4>
            <div class="small text-muted"><?php echo e(number_format((int) ($totals['tds_count'] ?? 0))); ?> TDS entries</div>
          </div>
        </div>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-xl-7">
        <div class="card h-100">
          <div class="card-body">
            <form method="GET" action="<?php echo e(route($rolePrefix . '.vouchers.index', $routeParams)); ?>">
              <div class="row g-3">
                <div class="col-md-2">
                  <label class="form-label">From Date</label>
                  <input type="date" name="from_date" class="form-control" value="<?php echo e(request('from_date')); ?>">
                </div>
                <div class="col-md-2">
                  <label class="form-label">To Date</label>
                  <input type="date" name="to_date" class="form-control" value="<?php echo e(request('to_date')); ?>">
                </div>
                <div class="col-md-2">
                  <label class="form-label">Type</label>
                  <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="asset" <?php if(request('type') === 'asset'): echo 'selected'; endif; ?>>Asset</option>
                    <option value="liability" <?php if(request('type') === 'liability'): echo 'selected'; endif; ?>>Liability</option>
                    <option value="income" <?php if(request('type') === 'income'): echo 'selected'; endif; ?>>Income</option>
                    <option value="expense" <?php if(request('type') === 'expense'): echo 'selected'; endif; ?>>Expense</option>
                    <option value="equity" <?php if(request('type') === 'equity'): echo 'selected'; endif; ?>>Equity</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Payment Mode</label>
                  <select name="payment_mode" class="form-select">
                    <option value="">All Modes</option>
                    <option value="cash" <?php if(request('payment_mode') === 'cash'): echo 'selected'; endif; ?>>Cash</option>
                    <option value="online" <?php if(request('payment_mode') === 'online'): echo 'selected'; endif; ?>>Online</option>
                  </select>
                </div>
                <div class="col-md-2">
                  <label class="form-label">Ledger</label>
                  <select name="ledger_id" class="form-select">
                    <option value="">All Ledgers</option>
                    <?php $__currentLoopData = $ledgers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ledger): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($ledger->id); ?>" <?php if((string) request('ledger_id') === (string) $ledger->id): echo 'selected'; endif; ?>>
                        <?php echo e($ledger->name); ?>

                      </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </select>
                </div>
                <?php if($isBranchRestricted): ?>
                  <input type="hidden" name="branch_id" value="<?php echo e($activeBranchId); ?>">
                <?php else: ?>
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
                <div class="col-md-6">
                  <label class="form-label">Search</label>
                  <input type="text" name="search" class="form-control"
                    placeholder="Voucher no, party, reference, narration" value="<?php echo e(request('search')); ?>">
                </div>
                <div class="col-12 d-flex gap-2 flex-wrap">
                  <button class="btn btn-primary">Filter</button>
                  <a href="<?php echo e(route($rolePrefix . '.vouchers.index', $routeParams)); ?>" class="btn btn-light">Reset</a>
                  <?php if($canManageVouchers): ?>
                    <a href="<?php echo e(route($rolePrefix . '.vouchers.create', $routeParams)); ?>"
                      class="btn btn-primary ms-auto">+ Accounting Voucher</a>
                    <a href="<?php echo e(route($rolePrefix . '.vouchers.create', array_merge($routeParams, ['type' => 'expense']))); ?>"
                      class="btn btn-danger">+ Expense Voucher</a>
                    <a href="<?php echo e(route($rolePrefix . '.vouchers.create', array_merge($routeParams, ['type' => 'income']))); ?>"
                      class="btn btn-success">+ Income Voucher</a>
                  <?php endif; ?>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-xl-5">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><?php echo e($rolePrefix === 'billing' ? 'Current Cash Balance' : 'Current Account Balances'); ?></h5>
            <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.reports.vouchers')): ?>
              <a href="<?php echo e(route($rolePrefix . '.reports.vouchers')); ?>" class="btn btn-outline-primary btn-sm">View Report</a>
            <?php endif; ?>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <?php $__currentLoopData = ($rolePrefix === 'billing' ? collect($balances['accounts'] ?? [])->where('type', 'cash') : collect($balances['accounts'] ?? [])); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-md-4">
                  <div class="border rounded p-3 h-100">
                    <div class="fw-semibold"><?php echo e($account['name']); ?></div>
                    <div class="small text-muted">Opening: <?php echo e($money($account['opening_balance'])); ?></div>
                    <div class="small text-muted">Journal Activity: <?php echo e($money($account['journal_balance'])); ?></div>
                    <div class="mt-2 fw-bold"><?php echo e($money($account['current_balance'])); ?></div>
                  </div>
                </div>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <?php if($canManageVouchers && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.opening-balances')): ?>
              <form method="POST" action="<?php echo e(route($rolePrefix . '.vouchers.opening-balances', $routeParams)); ?>"
                class="mt-4 confirm-accounting-submit" data-confirm-title="Update opening balances?"
                data-confirm-text="The selected cash, bank, and UPI opening balances will be saved.">
                <?php echo csrf_field(); ?>
                <div class="row g-3">
                  <?php $__currentLoopData = $rolePrefix === 'billing' ? $paymentAccounts->where('ledger_type', 'cash') : $paymentAccounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="col-md-4">
                      <label class="form-label"><?php echo e($account->name); ?></label>
                      <input type="number" step="0.01" name="opening_balances[<?php echo e($account->id); ?>]" class="form-control"
                        value="<?php echo e(number_format((float) $account->opening_balance, 2, '.', '')); ?>">
                    </div>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  <div class="col-12">
                    <button type="submit" class="btn btn-outline-primary">Update Opening Balances</button>
                  </div>
                </div>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h4 class="card-title mb-0">Voucher List</h4>
      </div>
      <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle mb-0">
          <thead>
            <tr>
              <th>Date</th>
              <th>Voucher No</th>
              <th>Branch</th>
              <th>Type</th>
              <th>Category</th>
              <th>Ledger</th>
              <th>Payment Account</th>
              <th class="text-end">Taxable</th>
              <th class="text-end">GST %</th>
              <th class="text-end">GST</th>
              <th class="text-end">TDS</th>
              <th class="text-end">Net</th>
              <th class="text-end">Total</th>
              <th>Mode</th>
              <th>Party / Vendor</th>
              <th>Receiver GSTIN</th>
              <th>Reference</th>
              <th>Attachment</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $vouchers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $voucher): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td><?php echo e(optional($voucher->voucher_date)->format('d-m-Y')); ?></td>
                <td><?php echo e($voucher->voucher_no); ?></td>
                <td><?php echo e(optional($voucher->branch)->name ?: 'Unassigned'); ?></td>
                <td>
                  <span class="badge bg-<?php echo e($badgeClass($voucher->type)); ?>">
                    <?php echo e(ucfirst($voucher->type)); ?>

                  </span>
                </td>
                <td><?php echo e($voucher->category_label); ?></td>
                <td><?php echo e(optional($voucher->ledger)->name); ?></td>
                <td><?php echo e(optional($voucher->paymentAccount)->name ?: strtoupper($voucher->payment_mode)); ?></td>
                <td class="text-end"><?php echo e(number_format((float) $voucher->effective_taxable_amount, 2)); ?></td>
                <td class="text-end"><?php echo e(number_format((float) $voucher->effective_gst_percent, 2)); ?></td>
                <td class="text-end"><?php echo e(number_format((float) $voucher->effective_gst_amount, 2)); ?></td>
                <td class="text-end"><?php echo e(number_format((float) $voucher->effective_tds_amount, 2)); ?></td>
                <td class="text-end"><?php echo e(number_format((float) $voucher->net_amount_after_tds, 2)); ?></td>
                <td class="text-end fw-semibold"><?php echo e(number_format((float) $voucher->amount, 2)); ?></td>
                <td><?php echo e(strtoupper($voucher->payment_mode)); ?></td>
                <td><?php echo e($voucher->display_party_name); ?></td>
                <td><?php echo e($voucher->receiver_gstin ?: '-'); ?></td>
                <td><?php echo e($voucher->reference_number ?: '-'); ?></td>
                <td>
                  <?php if($voucher->attachment_path): ?>
                    <a href="<?php echo e(\Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.attachment') ? route($rolePrefix . '.vouchers.attachment', array_merge($routeParams, ['voucher' => $voucher->id])) : asset('storage/' . $voucher->attachment_path)); ?>" target="_blank">View</a>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td>
                  <div class="d-flex gap-1 flex-wrap">
                    <a href="<?php echo e(route($rolePrefix . '.vouchers.show', array_merge($routeParams, ['voucher' => $voucher]))); ?>"
                      class="btn btn-sm btn-outline-info">View</a>
                    <a href="<?php echo e(route($rolePrefix . '.vouchers.pdf', array_merge($routeParams, ['voucher' => $voucher]))); ?>"
                      class="btn btn-sm btn-outline-secondary">PDF</a>
                    <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.print')): ?>
                      <a href="<?php echo e(route($rolePrefix . '.vouchers.print', array_merge($routeParams, ['voucher' => $voucher]))); ?>"
                        class="btn btn-sm btn-outline-dark" target="_blank">Print</a>
                    <?php endif; ?>
                    <?php if($canManageVouchers && !$voucher->is_system_generated): ?>
                      <a href="<?php echo e(route($rolePrefix . '.vouchers.edit', array_merge($routeParams, ['voucher' => $voucher]))); ?>"
                        class="btn btn-sm btn-outline-primary">Edit</a>
                      <form action="<?php echo e(route($rolePrefix . '.vouchers.destroy', array_merge($routeParams, ['voucher' => $voucher]))); ?>"
                        method="POST" class="confirm-delete-voucher">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('DELETE'); ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                      </form>
                    <?php elseif($voucher->is_system_generated): ?>
                      <span class="badge bg-label-info">Invoice Linked</span>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr>
                <td colspan="19" class="text-center">No vouchers found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="card-footer">
        <?php echo e($vouchers->links()); ?>

      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const withSweetAlert = typeof Swal !== 'undefined';

      document.querySelectorAll('.confirm-delete-voucher').forEach(form => {
        form.addEventListener('submit', function(event) {
          if (!withSweetAlert) {
            if (!window.confirm('Delete this voucher?')) {
              event.preventDefault();
            }
            return;
          }

          event.preventDefault();
          Swal.fire({
            title: 'Delete voucher?',
            text: 'This will remove the voucher and its journal lines.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-danger me-2',
              cancelButton: 'btn btn-label-secondary'
            },
            buttonsStyling: false
          }).then(result => {
            if (result.isConfirmed) {
              HTMLFormElement.prototype.submit.call(form);
            }
          });
        });
      });

      document.querySelectorAll('.confirm-accounting-submit').forEach(form => {
        form.addEventListener('submit', function(event) {
          if (!withSweetAlert) {
            if (!window.confirm(form.dataset.confirmText || 'Confirm save?')) {
              event.preventDefault();
            }
            return;
          }

          event.preventDefault();
          Swal.fire({
            title: form.dataset.confirmTitle || 'Confirm save',
            text: form.dataset.confirmText || 'The accounting changes will be saved.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, continue',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
              confirmButton: 'btn btn-primary me-2',
              cancelButton: 'btn btn-label-secondary'
            },
            buttonsStyling: false
          }).then(result => {
            if (result.isConfirmed) {
              HTMLFormElement.prototype.submit.call(form);
            }
          });
        });
      });
    });
  </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/vouchers/index.blade.php ENDPATH**/ ?>