<?php $__env->startSection('title', 'Voucher Report'); ?>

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
    $balanceSheet = $statementSummary['balance_sheet'];
    $profitAndLoss = $statementSummary['profit_and_loss'];
    $badgeClass = fn ($type) => match ($type) {
        'asset' => 'info',
        'liability' => 'warning',
        'income' => 'success',
        'expense' => 'danger',
        'equity' => 'primary',
        default => 'secondary',
    };
  ?>

  <div class="row g-4">
    <?php if(session('success')): ?>
      <div class="col-12">
        <div class="alert alert-success alert-dismissible" role="alert">
          <?php echo e(session('success')); ?>

          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      </div>
    <?php endif; ?>

    <?php if($errors->any()): ?>
      <div class="col-12">
        <div class="alert alert-danger">
          <ul class="mb-0 ps-3">
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <li><?php echo e($error); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
            <div>
              <h4 class="card-title mb-1">Accounting Income & Expense Report</h4>
              <p class="text-muted mb-0">Voucher and invoice based accounting report with GST, branch, ledger, and payment analysis.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <a href="<?php echo e(route($rolePrefix . '.reports.vouchers.csv', request()->query())); ?>" class="btn btn-outline-success">
                Export CSV
              </a>
              <a href="<?php echo e(route($rolePrefix . '.reports.vouchers.excel', request()->query())); ?>" class="btn btn-outline-primary">
                Export Excel
              </a>
              <a href="<?php echo e(route($rolePrefix . '.reports.vouchers.pdf', request()->query())); ?>" class="btn btn-outline-danger">
                Export PDF
              </a>
            </div>
          </div>
        </div>

        <div class="card-body pt-4">
          <form method="GET" action="<?php echo e(route($rolePrefix . '.reports.vouchers')); ?>">
            <div class="row g-3">
              <div class="col-md-2">
                <label class="form-label">From Date</label>
                <input type="date" name="from_date" class="form-control" value="<?php echo e($filters['from_date']); ?>">
              </div>

              <div class="col-md-2">
                <label class="form-label">To Date</label>
                <input type="date" name="to_date" class="form-control" value="<?php echo e($filters['to_date']); ?>">
              </div>

              <div class="col-md-2">
                <label class="form-label">Voucher Type</label>
                <select name="type" class="form-select">
                  <option value="">All Types</option>
                  <option value="asset" <?php if($filters['type'] === 'asset'): echo 'selected'; endif; ?>>Asset</option>
                  <option value="liability" <?php if($filters['type'] === 'liability'): echo 'selected'; endif; ?>>Liability</option>
                  <option value="income" <?php if($filters['type'] === 'income'): echo 'selected'; endif; ?>>Income</option>
                  <option value="expense" <?php if($filters['type'] === 'expense'): echo 'selected'; endif; ?>>Expense</option>
                  <option value="equity" <?php if($filters['type'] === 'equity'): echo 'selected'; endif; ?>>Equity</option>
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Payment Mode</label>
                <select name="payment_mode" class="form-select">
                  <option value="">All Modes</option>
                  <option value="cash" <?php if($filters['payment_mode'] === 'cash'): echo 'selected'; endif; ?>>Cash</option>
                  <option value="online" <?php if($filters['payment_mode'] === 'online'): echo 'selected'; endif; ?>>Online</option>
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Ledger</label>
                <select name="ledger_id" class="form-select">
                  <option value="">All Ledgers</option>
                  <?php $__currentLoopData = $ledgers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ledger): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($ledger->id); ?>" <?php if((string) $filters['ledger_id'] === (string) $ledger->id): echo 'selected'; endif; ?>>
                      <?php echo e($ledger->name); ?>

                    </option>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
              </div>

              <div class="col-md-2">
                <label class="form-label">Branch</label>
                <?php if($isBranchRestricted): ?>
                  <input type="hidden" name="branch_id" value="<?php echo e($filters['branch_id']); ?>">
                  <input type="text" class="form-control"
                    value="<?php echo e(optional($branches->firstWhere('id', (int) $filters['branch_id']))->name ?: 'Current Branch'); ?>"
                    readonly>
                <?php else: ?>
                  <select name="branch_id" class="form-select">
                    <option value="">All Branches</option>
                    <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($branch->id); ?>" <?php if((string) $filters['branch_id'] === (string) $branch->id): echo 'selected'; endif; ?>>
                        <?php echo e($branch->name); ?>

                      </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                  </select>
                <?php endif; ?>
              </div>

              <div class="col-md-4">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control"
                  placeholder="Reference no, party, GSTIN, phone, narration" value="<?php echo e($filters['search']); ?>">
              </div>

              <div class="col-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="<?php echo e(route($rolePrefix . '.reports.vouchers')); ?>" class="btn btn-label-secondary">Reset</a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Income</span>
          <h4 class="mb-0 text-success"><?php echo e($money($summary['income_total'] ?? 0)); ?></h4>
          <div class="small text-muted">Voucher <?php echo e($money($summary['voucher_income_total'] ?? 0)); ?> | Invoice <?php echo e($money($summary['invoice_income_total'] ?? 0)); ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Expense</span>
          <h4 class="mb-0 text-danger"><?php echo e($money($summary['expense_total'] ?? 0)); ?></h4>
          <div class="small text-muted">Voucher <?php echo e($money($summary['voucher_expense_total'] ?? 0)); ?> | Invoice <?php echo e($money($summary['invoice_expense_total'] ?? 0)); ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Taxable</span>
          <h4 class="mb-0"><?php echo e($money($summary['taxable_total'] ?? 0)); ?></h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">IGST / GST</span>
          <h4 class="mb-0 text-warning"><?php echo e($money($summary['gst_total'] ?? 0)); ?></h4>
          <div class="small text-muted">Invoice tax including charges (IGST or CGST/SGST). Voucher <?php echo e($money($summary['voucher_gst_total'] ?? 0)); ?> | Invoice <?php echo e($money($summary['invoice_gst_total'] ?? 0)); ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-2">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Current Cash</span>
          <h4 class="mb-0"><?php echo e($money($balances['current_cash_balance'] ?? 0)); ?></h4>
        </div>
      </div>
    </div>
    <?php if($rolePrefix !== 'billing'): ?>
      <div class="col-md-6 col-xl-2">
        <div class="card h-100">
          <div class="card-body">
            <span class="text-muted d-block mb-1">Current Online</span>
            <h4 class="mb-0"><?php echo e($money($balances['current_online_balance'] ?? 0)); ?></h4>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Received IGST / GST</span>
          <h4 class="mb-0 text-success"><?php echo e($money($summary['income_gst_total'] ?? 0)); ?></h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Paid GST</span>
          <h4 class="mb-0 text-danger"><?php echo e($money($summary['expense_gst_total'] ?? 0)); ?></h4>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Filing GST Amount</span>
          <h4 class="mb-0 <?php echo e(($summary['filing_gst_total'] ?? 0) >= 0 ? 'text-warning' : 'text-success'); ?>"><?php echo e($money($summary['filing_gst_total'] ?? 0)); ?></h4>
          <div class="small text-muted">Income GST minus expense GST, includes vouchers and invoices</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">TDS Held / Deducted</span>
          <h4 class="mb-0 text-warning"><?php echo e($money($summary['tds_total'] ?? 0)); ?></h4>
          <div class="small text-muted"><?php echo e(number_format((int) ($summary['tds_count'] ?? 0))); ?> TDS entries</div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Profit & Loss</span>
          <h4 class="mb-0 <?php echo e(($profitAndLoss['net_profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger'); ?>">
            <?php echo e($money($profitAndLoss['net_profit'] ?? 0)); ?>

          </h4>
          <div class="small text-muted"><?php echo e($profitAndLoss['result_label']); ?> | Income <?php echo e($money($profitAndLoss['total_income'] ?? 0)); ?> | Expense <?php echo e($money($profitAndLoss['total_expense'] ?? 0)); ?></div>
        </div>
      </div>
    </div>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Balance Sheet Check</span>
          <h4 class="mb-0 <?php echo e(($balanceSheet['is_balanced'] ?? false) ? 'text-success' : 'text-danger'); ?>">
            <?php echo e($money($balanceSheet['balance_sheet_check'] ?? 0)); ?>

          </h4>
          <div class="small text-muted">Balanced: <?php echo e(($balanceSheet['is_balanced'] ?? false) ? 'Yes' : 'No'); ?> | As of <?php echo e(\Illuminate\Support\Carbon::parse($balanceSheet['as_of_date'])->format('d-m-Y')); ?></div>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Branch Wise Income, Expense & GST</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Branch</th>
                <th class="text-end">Income</th>
                <th class="text-end">Expense</th>
                <th class="text-end">GST</th>
                <th class="text-end">Net</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $branchWise; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($branch->branch_name); ?></td>
                  <td class="text-end text-success"><?php echo e($money($branch->income_total)); ?></td>
                  <td class="text-end text-danger"><?php echo e($money($branch->expense_total)); ?></td>
                  <td class="text-end text-warning"><?php echo e($money($branch->gst_total)); ?></td>
                  <td class="text-end <?php echo e((float) $branch->net_total >= 0 ? 'text-success' : 'text-danger'); ?>">
                    <?php echo e($money($branch->net_total)); ?>

                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="5" class="text-center text-muted">No branch totals found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-7">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Party / Vendor Wise Summary</h5>
        </div>
        <div class="table-responsive" style="max-height: 360px;">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Party / Vendor</th>
                <th class="text-end">Income</th>
                <th class="text-end">Expense</th>
                <th class="text-end">GST</th>
                <th class="text-end">TDS</th>
                <th class="text-end">Net</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $partyWise; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $party): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($party->party_name); ?></td>
                  <td class="text-end text-success"><?php echo e($money($party->income_total)); ?></td>
                  <td class="text-end text-danger"><?php echo e($money($party->expense_total)); ?></td>
                  <td class="text-end text-warning"><?php echo e($money($party->gst_total)); ?></td>
                  <td class="text-end"><?php echo e($money($party->tds_total)); ?></td>
                  <td class="text-end <?php echo e((float) $party->net_total >= 0 ? 'text-success' : 'text-danger'); ?>">
                    <?php echo e($money($party->net_total)); ?>

                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="6" class="text-center text-muted">No party or vendor totals found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-3">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0"><?php echo e($rolePrefix === 'billing' ? 'Current Cash Balance' : 'Current Payment Balances'); ?></h5>
        </div>
        <div class="table-responsive">
          <table class="table table-striped align-middle mb-0">
            <thead>
              <tr>
                <th>Account</th>
                <th class="text-end">Current</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = ($rolePrefix === 'billing' ? collect($balances['accounts'] ?? [])->where('type', 'cash') : collect($balances['accounts'] ?? [])); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                  <td><?php echo e($account['name']); ?></td>
                  <td class="text-end"><?php echo e($money($account['current_balance'])); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="2" class="text-center text-muted">No payment balances found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if($canManageVouchers && \Illuminate\Support\Facades\Route::has($rolePrefix . '.vouchers.opening-balances')): ?>
          <div class="card-body border-top">
            <form method="POST"
              action="<?php echo e(route($rolePrefix . '.vouchers.opening-balances', $rolePrefix === 'admin' ? [] : ['branch' => $filters['branch_id'] ?: ($activeBranchId ?: ($branches->first()->id ?? null))])); ?>"
              class="confirm-accounting-submit" data-confirm-title="Update opening balances?"
              data-confirm-text="The selected opening balances will be saved.">
              <?php echo csrf_field(); ?>
              <div class="row g-2">
                <?php $__currentLoopData = $rolePrefix === 'billing' ? $paymentAccounts->where('ledger_type', 'cash') : $paymentAccounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <div class="col-12">
                    <label class="form-label"><?php echo e($account->name); ?></label>
                    <input type="number" step="0.01" name="opening_balances[<?php echo e($account->id); ?>]" class="form-control"
                      value="<?php echo e(number_format((float) $account->opening_balance, 2, '.', '')); ?>">
                  </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <div class="col-12">
                  <button type="submit" class="btn btn-outline-primary w-100">Update Opening Balances</button>
                </div>
              </div>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Profit & Loss Statement</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <h6 class="mb-2 text-success">Income Accounts</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Account</th>
                      <th class="text-end">Balance</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $profitAndLoss['income_accounts']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                      <tr>
                        <td><?php echo e($account->name); ?></td>
                        <td class="text-end"><?php echo e($money($account->balance)); ?></td>
                      </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                      <tr>
                        <td colspan="2" class="text-center text-muted">No income balances found.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="col-md-6">
              <h6 class="mb-2 text-danger">Expense Accounts</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Account</th>
                      <th class="text-end">Balance</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $profitAndLoss['expense_accounts']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                      <tr>
                        <td><?php echo e($account->name); ?></td>
                        <td class="text-end"><?php echo e($money($account->balance)); ?></td>
                      </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                      <tr>
                        <td colspan="2" class="text-center text-muted">No expense balances found.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="col-12 border-top pt-3">
              <div class="d-flex justify-content-between">
                <span class="fw-semibold">Total Income</span>
                <span class="text-success"><?php echo e($money($profitAndLoss['total_income'])); ?></span>
              </div>
              <div class="d-flex justify-content-between mt-1">
                <span class="fw-semibold">Total Expense</span>
                <span class="text-danger"><?php echo e($money($profitAndLoss['total_expense'])); ?></span>
              </div>
              <div class="d-flex justify-content-between mt-2">
                <span class="fw-semibold"><?php echo e($profitAndLoss['result_label']); ?></span>
                <span class="<?php echo e($profitAndLoss['net_profit'] >= 0 ? 'text-success' : 'text-danger'); ?>"><?php echo e($money($profitAndLoss['net_profit'])); ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Balance Sheet</h5>
          <div class="small text-muted mt-1">GST liability is posted as IGST Output Payable, CGST Output Payable, or SGST Output Payable.</div>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <div class="small text-muted">As of <?php echo e(\Illuminate\Support\Carbon::parse($balanceSheet['as_of_date'])->format('d-m-Y')); ?></div>
            </div>
            <div class="col-md-4">
              <h6 class="mb-2 text-info">Assets</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $balanceSheet['asset_accounts']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                      <tr>
                        <td><?php echo e($account->name); ?></td>
                        <td class="text-end"><?php echo e($money($account->balance)); ?></td>
                      </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                      <tr>
                        <td colspan="2" class="text-center text-muted">No assets found.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="col-md-4">
              <h6 class="mb-2 text-warning">Liabilities</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $balanceSheet['liability_accounts']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                      <?php
                        $isTaxOutput = str_contains((string) $account->name, 'Output Payable') && (float) $account->balance != 0.0;
                      ?>
                      <tr class="<?php echo \Illuminate\Support\Arr::toCssClasses(['table-warning' => $isTaxOutput]); ?>">
                        <td>
                          <?php echo e($account->name); ?>

                          <?php if($isTaxOutput): ?>
                            <span class="badge bg-label-warning ms-1">GST</span>
                          <?php endif; ?>
                        </td>
                        <td class="text-end <?php echo e($isTaxOutput ? 'fw-semibold' : ''); ?>"><?php echo e($money($account->balance)); ?></td>
                      </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                      <tr>
                        <td colspan="2" class="text-center text-muted">No liabilities found.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="col-md-4">
              <h6 class="mb-2 text-primary">Equity</h6>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $balanceSheet['equity_accounts']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                      <tr>
                        <td><?php echo e($account->name); ?></td>
                        <td class="text-end"><?php echo e($money($account->balance)); ?></td>
                      </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                      <tr>
                        <td colspan="2" class="text-center text-muted">No equity accounts found.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <div class="col-12 border-top pt-3">
              <div class="d-flex justify-content-between">
                <span class="fw-semibold">Total Assets</span>
                <span><?php echo e($money($balanceSheet['total_assets'])); ?></span>
              </div>
              <div class="d-flex justify-content-between mt-1">
                <span class="fw-semibold">Total Liabilities</span>
                <span><?php echo e($money($balanceSheet['total_liabilities'])); ?></span>
              </div>
              <div class="d-flex justify-content-between mt-1">
                <span class="fw-semibold">Owner Equity</span>
                <span><?php echo e($money($balanceSheet['owner_equity'])); ?></span>
              </div>
              <div class="d-flex justify-content-between mt-2">
                <span class="fw-semibold">Balance Sheet Check</span>
                <span class="<?php echo e($balanceSheet['is_balanced'] ? 'text-success' : 'text-danger'); ?>"><?php echo e($money($balanceSheet['balance_sheet_check'])); ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Chart of Accounts by Module</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <?php $__currentLoopData = ['asset' => 'Assets', 'liability' => 'Liabilities', 'income' => 'Income', 'expense' => 'Expenses', 'equity' => 'Equity']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <div class="col-lg-4 col-xl-3">
                <h6 class="mb-2"><?php echo e($label); ?></h6>
                <div class="table-responsive" style="max-height: 260px;">
                  <table class="table table-sm align-middle mb-0">
                    <thead>
                      <tr>
                        <th>Code</th>
                        <th>Account</th>
                        <th class="text-end">Balance</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php $__empty_1 = true; $__currentLoopData = ($chartOfAccounts->get($type, collect())); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                          <td><?php echo e($account->code); ?></td>
                          <td><?php echo e($account->name); ?></td>
                          <td class="text-end"><?php echo e($money($account->balance)); ?></td>
                        </tr>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                          <td colspan="3" class="text-center text-muted">No accounts found.</td>
                        </tr>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card h-100">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Type, Payment & Ledger Summary</h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Type</th>
                      <th class="text-end">Amount</th>
                      <th class="text-end">GST</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $typeWise; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                      <tr>
                        <td><?php echo e(ucfirst($row->type)); ?></td>
                        <td class="text-end"><?php echo e($money($row->total_amount)); ?></td>
                        <td class="text-end"><?php echo e($money($row->gst_amount)); ?></td>
                      </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                      <tr>
                        <td colspan="3" class="text-center text-muted">No type summary found.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="col-12">
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Mode</th>
                      <th class="text-end">Amount</th>
                      <th class="text-end">GST</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $modeWise; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                      <tr>
                        <td><?php echo e(strtoupper($row->payment_mode ?: 'N/A')); ?></td>
                        <td class="text-end"><?php echo e($money($row->total_amount)); ?></td>
                        <td class="text-end"><?php echo e($money($row->gst_amount)); ?></td>
                      </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                      <tr>
                        <td colspan="3" class="text-center text-muted">No payment data found.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="col-12">
              <div class="table-responsive" style="max-height: 260px;">
                <table class="table table-sm align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Ledger</th>
                      <th class="text-end">Amount</th>
                      <th class="text-end">GST</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $ledgerWise; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                      <tr>
                        <td><?php echo e($row->ledger_name); ?></td>
                        <td class="text-end"><?php echo e($money($row->total_amount)); ?></td>
                        <td class="text-end"><?php echo e($money($row->gst_amount)); ?></td>
                      </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                      <tr>
                        <td colspan="3" class="text-center text-muted">No ledger summary found.</td>
                      </tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Accounting Entries</h5>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>Date</th>
                <th>Source</th>
                <th>Reference No</th>
                <th>Branch</th>
                <th>Type</th>
                <th>Category</th>
                <th>Ledger</th>
                <th>Payment Account</th>
                <th>Party / Vendor</th>
                <th>Receiver GSTIN</th>
                <th>Mode</th>
                <th>Reference</th>
                <th class="text-end">Taxable</th>
                <th class="text-end">GST %</th>
                <th class="text-end">GST</th>
                <th class="text-end">TDS</th>
                <th class="text-end">Net</th>
                <th class="text-end">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                  $detailParams = $rolePrefix === 'admin'
                      ? [$row->entry_source === 'invoice' ? 'invoice' : 'voucher' => $row->id]
                      : ['branch' => $row->branch_id ?: $activeBranchId, $row->entry_source === 'invoice' ? 'invoice' : 'voucher' => $row->id];
                  $detailRouteName = $row->entry_source === 'invoice' ? $rolePrefix . '.invoices.show' : $rolePrefix . '.vouchers.show';
                  $detailUrl = \Illuminate\Support\Facades\Route::has($detailRouteName)
                      ? route($detailRouteName, $detailParams)
                      : null;
                ?>
                <tr>
                  <td><?php echo e(optional($row->entry_date)->format('d-m-Y')); ?></td>
                  <td>
                    <span class="badge bg-label-<?php echo e($row->entry_source === 'invoice' ? 'success' : 'primary'); ?>">
                      <?php echo e($row->entry_source_label); ?>

                    </span>
                  </td>
                  <td>
                    <?php if($detailUrl): ?>
                      <a href="<?php echo e($detailUrl); ?>" class="fw-semibold">
                        <?php echo e($row->voucher_no); ?>

                      </a>
                    <?php else: ?>
                      <?php echo e($row->voucher_no); ?>

                    <?php endif; ?>
                  </td>
                  <td><?php echo e($row->branch_name); ?></td>
                  <td>
                    <span class="badge bg-<?php echo e($badgeClass($row->type)); ?>">
                      <?php echo e(ucfirst($row->type)); ?>

                    </span>
                  </td>
                  <td><?php echo e($row->category_label); ?></td>
                  <td><?php echo e($row->ledger_name); ?></td>
                  <td><?php echo e($row->payment_account_name); ?></td>
                  <td><?php echo e($row->party_name); ?></td>
                  <td><?php echo e($row->receiver_gstin); ?></td>
                  <td><?php echo e(strtoupper($row->payment_mode ?: '-')); ?></td>
                  <td><?php echo e($row->reference_number); ?></td>
                  <td class="text-end"><?php echo e($money($row->effective_taxable_amount)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $row->effective_gst_percent, 2)); ?></td>
                  <td class="text-end"><?php echo e($money($row->effective_gst_amount)); ?></td>
                  <td class="text-end"><?php echo e($money($row->effective_tds_amount ?? 0)); ?></td>
                  <td class="text-end"><?php echo e($money(max(0, (float) $row->amount - (float) ($row->effective_tds_amount ?? 0)))); ?></td>
                  <td class="text-end fw-semibold"><?php echo e($money($row->amount)); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="18" class="text-center text-muted">No accounting data found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if(method_exists($rows, 'links')): ?>
          <div class="card-body border-top">
            <?php echo e($rows->links()); ?>

          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('.confirm-accounting-submit').forEach(form => {
        form.addEventListener('submit', function(event) {
          if (typeof Swal === 'undefined') {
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

<?php echo $__env->make('layouts/contentNavbarLayout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/vouchers/report.blade.php ENDPATH**/ ?>