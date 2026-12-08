<?php $__env->startSection('title', 'Invoices'); ?>

<?php $__env->startSection('vendor-style'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/datatables-bs5/datatables.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.scss', 'resources/assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/moment/moment.js', 'resources/assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.js']); ?>
<?php $__env->stopSection(); ?>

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

    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $totalInvoices = $invoices->total() ?? $invoices->count();
    $clientCount = $invoices->pluck('customer_name')->filter()->unique()->count();
    $paidTotal = $invoices->sum(fn($inv) => (float) ($inv->paid_amount ?? 0));
    $unpaidTotal = $invoices->sum(fn($inv) => (float) ($inv->pending_amount ?? 0));
    $balanceTotal = $unpaidTotal;
    $creditTotal = $invoices->where('payment_mode', 'CREDIT')->sum(fn($inv) => (float) ($inv->grand_total ?? 0));
    $routeBranch = request()->route('branch');
    $baseRouteParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];
    $selectedBranchParams = request()->filled('branch') ? ['branch' => request('branch')] : $baseRouteParams;
  ?>

  <div class="row">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

      <div class="card mb-6">
        <div class="card h-100">
          <div class="card-body d-flex align-items-end">
            <div class="w-100">
              <div class="row gy-3">
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-primary me-4 p-2">
                      <i class="icon-base ti tabler-users icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($clientCount); ?></h5>
                      <small>Clients</small>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-info me-4 p-2">
                      <i class="icon-base ti tabler-file-invoice icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($totalInvoices); ?></h5>
                      <small>Invoices</small>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-success me-4 p-2">
                      <i class="icon-base ti tabler-receipt-rupee icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($currencySymbol); ?><?php echo e(number_format($paidTotal, 0)); ?></h5>
                      <small>Paid</small>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-danger me-4 p-2">
                      <i class="icon-base ti tabler-cash-banknote-off icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($currencySymbol); ?><?php echo e(number_format($unpaidTotal, 0)); ?></h5>
                      <small>Unpaid</small>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-warning me-4 p-2">
                      <i class="icon-base ti tabler-wallet icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($currencySymbol); ?><?php echo e(number_format($balanceTotal, 0)); ?></h5>
                      <small>Balance</small>
                    </div>
                  </div>
                </div>

                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-secondary me-4 p-2">
                      <i class="icon-base ti tabler-moneybag-plus icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($currencySymbol); ?><?php echo e(number_format($creditTotal, 0)); ?></h5>
                      <small>Credit</small>
                    </div>
                  </div>
                </div>
              </div>

              <?php if(isset($branches) && $branches->count() && !in_array($rolePrefix, ['billing', 'sales', 'store-manager', 'crm', 'delivery'], true)): ?>
                <form method="GET" action="<?php echo e(route($rolePrefix . '.invoices.index', $baseRouteParams)); ?>" class="row g-3 mt-4">
                  <div class="col-md-4 col-lg-3">
                    <label class="form-label">Filter by Branch</label>
                    <select name="branch" class="form-select" onchange="this.form.submit()">
                      <option value="">All Branches</option>
                      <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($branch->id); ?>"
                          <?php echo e((string) request('branch') === (string) $branch->id ? 'selected' : ''); ?>>
                          <?php echo e($branch->name); ?>

                        </option>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                  </div>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div>
            <h4 class="mb-1">Invoice List</h4>
            <p class="mb-0 text-body-secondary">Manage all invoices</p>
          </div>

          <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.create')): ?>
            <a href="<?php echo e(route($rolePrefix . '.invoices.create', $selectedBranchParams)); ?>" class="btn btn-primary">
              <i class="icon-base ti tabler-plus me-1"></i> Create Invoice
            </a>
          <?php endif; ?>
        </div>

        <div class="card-datatable table-responsive">
          <table class="table border-top align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Invoice No</th>
                <th>Customer</th>
                <th>Branch</th>
                <th>Date</th>
                <th>Payment Mode</th>
                <th>Status</th>
                <th>Payment Status</th>
                <th class="text-end">Grand Total</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Balance</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $invoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                  $docStatus = strtolower($invoice->status ?? 'draft');
                  $docStatusClass = match ($docStatus) {
                      'paid' => 'bg-label-success',
                      'sent' => 'bg-label-info',
                      'cancelled' => 'bg-label-danger',
                      'draft' => 'bg-label-secondary',
                      default => 'bg-label-warning',
                  };

                  $paymentStatus = strtolower($invoice->payment_status ?? 'unpaid');
                  $paymentStatusClass = match ($paymentStatus) {
                      'paid' => 'bg-label-success',
                      'partial' => 'bg-label-warning',
                      default => 'bg-label-danger',
                  };
                ?>

                <tr>
                  <td><?php echo e($invoices->firstItem() + $index); ?></td>

                  <td>
                    <a href="<?php echo e(route($rolePrefix . '.invoices.show', array_merge($baseRouteParams, ['invoice' => $invoice->id]))); ?>" class="fw-semibold text-heading">
                      <?php echo e($invoice->document_no ?? '-'); ?>

                    </a>
                  </td>

                  <td>
                    <div class="d-flex flex-column">
                      <span class="fw-medium text-heading"><?php echo e($invoice->customer_name ?? '-'); ?></span>
                      <small class="text-body-secondary"><?php echo e($invoice->customer_phone ?? '-'); ?></small>
                    </div>
                  </td>

                  <td><?php echo e($invoice->branch->name ?? '-'); ?></td>

                  <td>
                    <?php echo e(!empty($invoice->document_date) ? \Carbon\Carbon::parse($invoice->document_date)->format('d/m/Y') : '-'); ?>

                  </td>

                  <td>
                    <span class="badge bg-label-primary"><?php echo e($invoice->payment_mode ?? '-'); ?></span>
                  </td>

                  <td>
                    <span class="badge <?php echo e($docStatusClass); ?>"><?php echo e(ucfirst($invoice->status ?? 'draft')); ?></span>
                  </td>

                  <td>
                    <span
                      class="badge <?php echo e($paymentStatusClass); ?>"><?php echo e(ucfirst($invoice->payment_status ?? 'unpaid')); ?></span>
                  </td>

                  <td class="text-end fw-semibold"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) ($invoice->grand_total ?? 0), 0)); ?></td>
                  <td class="text-end text-success"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) ($invoice->paid_amount ?? 0), 0)); ?></td>
                  <td class="text-end text-danger"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) ($invoice->pending_amount ?? 0), 0)); ?></td>

                  <td class="text-center">
                    <div class="d-flex flex-wrap justify-content-center gap-1">
                      <a href="<?php echo e(route($rolePrefix . '.invoices.show', array_merge($baseRouteParams, ['invoice' => $invoice->id]))); ?>"
                        class="btn btn-sm btn-icon btn-label-info" title="View">
                        <i class="icon-base ti tabler-eye"></i>
                      </a>
                      <a href="<?php echo e(route($rolePrefix . '.invoices.show', array_merge($baseRouteParams, ['invoice' => $invoice->id]))); ?>#edit-history"
                        class="btn btn-sm btn-icon btn-label-secondary" title="Edit History">
                        <i class="icon-base ti tabler-history"></i>
                      </a>

                      <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.edit')): ?>
                        <a href="<?php echo e(route($rolePrefix . '.invoices.edit', array_merge($baseRouteParams, ['invoice' => $invoice->id]))); ?>"
                          class="btn btn-sm btn-icon btn-label-primary" title="Edit">
                          <i class="icon-base ti tabler-edit"></i>
                        </a>
                      <?php endif; ?>

                      <a href="<?php echo e(route($rolePrefix . '.invoices.print', array_merge($baseRouteParams, ['invoice' => $invoice->id]))); ?>" target="_blank"
                        class="btn btn-sm btn-icon btn-label-dark" title="Print">
                        <i class="icon-base ti tabler-printer"></i>
                      </a>

                      <a href="<?php echo e(route($rolePrefix . '.invoices.pdf', array_merge($baseRouteParams, ['invoice' => $invoice->id]))); ?>"
                        class="btn btn-sm btn-icon btn-label-danger" title="PDF">
                        <i class="icon-base ti tabler-file-type-pdf"></i>
                      </a>

                      <?php if(!empty($invoice->customer_email) && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.email')): ?>
                        <form action="<?php echo e(route($rolePrefix . '.invoices.email', array_merge($baseRouteParams, ['invoice' => $invoice->id]))); ?>" method="POST"
                          class="d-inline">
                          <?php echo csrf_field(); ?>
                          <button type="submit" class="btn btn-sm btn-icon btn-label-success" title="Send Mail">
                            <i class="icon-base ti tabler-mail"></i>
                          </button>
                        </form>
                      <?php endif; ?>

                      <?php if($rolePrefix === 'admin'): ?>
                        <form action="<?php echo e(route('admin.invoices.destroy', ['invoice' => $invoice->id])); ?>" method="POST"
                          class="d-inline js-admin-invoice-delete" data-document-no="<?php echo e($invoice->document_no); ?>">
                          <?php echo csrf_field(); ?>
                          <?php echo method_field('DELETE'); ?>
                          <input type="hidden" name="deletion_reason" value="">
                          <button type="submit" class="btn btn-sm btn-icon btn-label-danger" title="Delete">
                            <i class="icon-base ti tabler-trash"></i>
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                  <td colspan="12" class="text-center text-body-secondary py-4">
                    No invoices found.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if(method_exists($invoices, 'links')): ?>
          <div class="card-body border-top">
            <?php echo e($invoices->appends(request()->query())->links()); ?>

          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('.js-admin-invoice-delete').forEach(form => {
        form.addEventListener('submit', async event => {
          event.preventDefault();
          const documentNo = form.dataset.documentNo || 'this invoice';
          let reason = '';

          if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
              title: 'Delete tax invoice?',
              text: `${documentNo} will be soft deleted and deducted stock will be restored.`,
              icon: 'warning',
              input: 'textarea',
              inputLabel: 'Deletion reason (required)',
              inputPlaceholder: 'Enter the reason for deleting this invoice',
              showCancelButton: true,
              confirmButtonText: 'Delete invoice',
              confirmButtonColor: '#d33',
              inputValidator: value => value && value.trim() ? undefined : 'A deletion reason is required.'
            });
            if (!result.isConfirmed) return;
            reason = String(result.value || '').trim();
          } else {
            if (!window.confirm(`Delete ${documentNo} and restore its deducted stock?`)) return;
            reason = String(window.prompt('Deletion reason (required):') || '').trim();
            if (!reason) {
              window.alert('A deletion reason is required.');
              return;
            }
          }

          form.querySelector('[name="deletion_reason"]').value = reason;
          HTMLFormElement.prototype.submit.call(form);
        });
      });
    });
  </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/invoices/index.blade.php ENDPATH**/ ?>