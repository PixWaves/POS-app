<?php $__env->startSection('title', 'Proforma Invoices'); ?>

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
    $selectedBranchId = request('branch');
    if (empty($selectedBranchId) && isset($branches) && $branches->count() === 1) {
        $selectedBranchId = $branches->first()->id;
    }

    $totalProforma = $proformaInvoices->total() ?? $proformaInvoices->count();
    $clientCount = $proformaInvoices->pluck('customer_name')->filter()->unique()->count();
    $totalAmount = $proformaInvoices->sum(fn($p) => (float) ($p->grand_total ?? 0));
    $acceptedAmount = $proformaInvoices->where('status', 'accepted')->sum(fn($p) => (float) ($p->grand_total ?? 0));
    $pendingAmount = $proformaInvoices
        ->whereIn('status', ['draft', 'sent'])
        ->sum(fn($p) => (float) ($p->grand_total ?? 0));
    $expiredAmount = $proformaInvoices->where('status', 'expired')->sum(fn($p) => (float) ($p->grand_total ?? 0));
    $routeBranch = request()->route('branch');
    $baseRouteParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];
    $selectedBranchParams = !empty($selectedBranchId) ? ['branch' => $selectedBranchId] : $baseRouteParams;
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
                      <h5 class="mb-0"><?php echo e($totalProforma); ?></h5>
                      <small>Proforma</small>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-success me-4 p-2">
                      <i class="icon-base ti tabler-receipt-rupee icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($currencySymbol); ?><?php echo e(number_format($totalAmount, 2)); ?></h5>
                      <small>Total Amount</small>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-success me-4 p-2">
                      <i class="icon-base ti tabler-check icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($currencySymbol); ?><?php echo e(number_format($acceptedAmount, 2)); ?></h5>
                      <small>Accepted</small>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-warning me-4 p-2">
                      <i class="icon-base ti tabler-clock icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($currencySymbol); ?><?php echo e(number_format($pendingAmount, 2)); ?></h5>
                      <small>Pending</small>
                    </div>
                  </div>
                </div>
                <div class="col-6 col-md-2">
                  <div class="d-flex align-items-center">
                    <div class="badge rounded bg-label-danger me-4 p-2">
                      <i class="icon-base ti tabler-alert-triangle icon-lg"></i>
                    </div>
                    <div class="card-info">
                      <h5 class="mb-0"><?php echo e($currencySymbol); ?><?php echo e(number_format($expiredAmount, 2)); ?></h5>
                      <small>Expired</small>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div>
            <h4 class="mb-1">Proforma Invoices</h4>
            <p class="mb-0 text-body-secondary">Manage all branch-wise proforma invoices</p>
          </div>

          <div class="d-flex flex-wrap gap-2 align-items-center">
            <?php if(isset($branches) && $branches->count()): ?>
              <form method="GET" action="<?php echo e(route($rolePrefix . '.proforma.index', $baseRouteParams)); ?>"
                class="d-flex gap-2 align-items-center">
                <select name="branch" class="form-select" onchange="this.form.submit()" style="min-width:220px;">
                  <option value="">All Branches</option>
                  <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($branch->id); ?>" <?php if((string) $selectedBranchId === (string) $branch->id): echo 'selected'; endif; ?>>
                      <?php echo e($branch->name); ?>

                    </option>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php if(request()->filled('search')): ?>
                  <input type="hidden" name="search" value="<?php echo e(request('search')); ?>">
                <?php endif; ?>
              </form>
            <?php endif; ?>

            <?php if(!empty($selectedBranchId) && \Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.create')): ?>
              <a href="<?php echo e(route($rolePrefix . '.proforma.create', ['branch' => $selectedBranchId])); ?>"
                class="btn btn-primary">
                <i class="icon-base ti tabler-plus me-1"></i> Create Proforma
              </a>
            <?php else: ?>
              <button type="button" class="btn btn-primary" disabled>
                <i class="icon-base ti tabler-plus me-1"></i> Select Branch First
              </button>
            <?php endif; ?>
          </div>
        </div>

        <div class="card-body border-bottom">
          <form method="GET" action="<?php echo e(route($rolePrefix . '.proforma.index', $baseRouteParams)); ?>" class="row g-3">
            <div class="col-md-4">
              <input type="text" name="search" class="form-control"
                placeholder="Search document no / customer / phone" value="<?php echo e(request('search')); ?>">
            </div>
            <div class="col-md-3">
              <select name="branch" class="form-select">
                <option value="">All Branches</option>
                <?php $__currentLoopData = $branches ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($branch->id); ?>" <?php if((string) request('branch') === (string) $branch->id): echo 'selected'; endif; ?>>
                    <?php echo e($branch->name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
            <div class="col-md-5 d-flex gap-2">
              <button type="submit" class="btn btn-outline-primary">Filter</button>
              <a href="<?php echo e(route($rolePrefix . '.proforma.index', $baseRouteParams)); ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
          </form>
        </div>

        <div class="card-datatable table-responsive">
          <table class="table border-top align-middle">
            <thead>
              <tr>
                <th>#</th>
                <th>Document No</th>
                <th>Date</th>
                <th>Branch</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Created By</th>
                <th>Lead</th>
                <th>Tax Invoice</th>
                <th>Status</th>
                <th class="text-end">Grand Total</th>
                <th class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $proformaInvoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $proformaInvoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
                  $status = strtolower($proformaInvoice->status ?? 'draft');
                  $statusClass = match ($status) {
                      'sent' => 'bg-label-info',
                      'accepted' => 'bg-label-success',
                      'rejected' => 'bg-label-danger',
                      'expired' => 'bg-label-warning',
                      'converted' => 'bg-label-primary',
                      default => 'bg-label-secondary',
                  };
                ?>

                <tr>
                  <td><?php echo e($proformaInvoices->firstItem() + $index); ?></td>

                  <td>
                    <a href="<?php echo e(route($rolePrefix . '.proforma.show', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id]))); ?>"
                      class="fw-semibold text-heading">
                      <?php echo e($proformaInvoice->document_no ?? '-'); ?>

                    </a>
                  </td>

                  <td>
                    <?php echo e(!empty($proformaInvoice->document_date) ? \Carbon\Carbon::parse($proformaInvoice->document_date)->format('d/m/Y') : '-'); ?>

                  </td>

                  <td><?php echo e($proformaInvoice->branch->name ?? '-'); ?></td>
                  <td><?php echo e($proformaInvoice->customer_name ?: '-'); ?></td>
                  <td><?php echo e($proformaInvoice->customer_phone ?: '-'); ?></td>
                  <td>
                    <div><?php echo e($proformaInvoice->creator?->name ?: '-'); ?></div>
                    <small class="text-muted">
                      <?php echo e($proformaInvoice->created_at ? $proformaInvoice->created_at->format('d/m/Y h:i A') : '-'); ?>

                    </small>
                  </td>
                  <td>
                    <div><?php echo e($proformaInvoice->marketer_id ?: '-'); ?></div>
                    <small class="text-muted"><?php echo e($proformaInvoice->lead_source ?: '-'); ?></small>
                  </td>
                  <td>
                    <?php if($proformaInvoice->convertedInvoice && \Illuminate\Support\Facades\Route::has($rolePrefix . '.invoices.show')): ?>
                      <a href="<?php echo e(route($rolePrefix . '.invoices.show', array_merge($baseRouteParams, ['invoice' => $proformaInvoice->convertedInvoice->id]))); ?>"
                        class="fw-semibold">
                        <?php echo e($proformaInvoice->convertedInvoice->document_no); ?>

                      </a>
                    <?php else: ?>
                      <span class="text-muted">-</span>
                    <?php endif; ?>
                  </td>

                  <td>
                    <span class="badge <?php echo e($statusClass); ?>">
                      <?php echo e(ucfirst($proformaInvoice->status ?? 'draft')); ?>

                    </span>
                  </td>

                  <td class="text-end fw-semibold"><?php echo e($currencySymbol); ?><?php echo e(number_format((float) ($proformaInvoice->grand_total ?? 0), 2)); ?>

                  </td>

                  <td class="text-center">
                    <div class="d-flex flex-wrap justify-content-center gap-1">
                      <a href="<?php echo e(route($rolePrefix . '.proforma.show', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id]))); ?>"
                        class="btn btn-sm btn-icon btn-label-info" title="View">
                        <i class="icon-base ti tabler-eye"></i>
                      </a>
                      <a href="<?php echo e(route($rolePrefix . '.proforma.show', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id]))); ?>#edit-history"
                        class="btn btn-sm btn-icon btn-label-secondary" title="Edit History">
                        <i class="icon-base ti tabler-history"></i>
                      </a>
                      <?php if(\Illuminate\Support\Facades\Route::has($rolePrefix . '.proforma.edit')): ?>
                        <a href="<?php echo e(route($rolePrefix . '.proforma.edit', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id]))); ?>"
                          class="btn btn-sm btn-icon btn-label-primary" title="Edit">
                          <i class="icon-base ti tabler-edit"></i>
                        </a>
                      <?php endif; ?>
                      <a href="<?php echo e(route($rolePrefix . '.proforma.print', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id]))); ?>" target="_blank"
                        class="btn btn-sm btn-icon btn-label-dark" title="Print">
                        <i class="icon-base ti tabler-printer"></i>
                      </a>
                      <a href="<?php echo e(route($rolePrefix . '.proforma.pdf', array_merge($baseRouteParams, ['proformaInvoice' => $proformaInvoice->id]))); ?>"
                        class="btn btn-sm btn-icon btn-label-danger" title="PDF">
                        <i class="icon-base ti tabler-file-type-pdf"></i>
                      </a>
                      <?php if($rolePrefix === 'admin'): ?>
                        <form action="<?php echo e(route('admin.proforma.destroy', ['proformaInvoice' => $proformaInvoice->id])); ?>" method="POST"
                          class="d-inline js-admin-proforma-delete" data-document-no="<?php echo e($proformaInvoice->document_no); ?>">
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
                    No proforma invoices found.
                  </td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if(method_exists($proformaInvoices, 'links')): ?>
          <div class="card-body border-top">
            <?php echo e($proformaInvoices->links()); ?>

          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('.js-admin-proforma-delete').forEach(form => {
        form.addEventListener('submit', async event => {
          event.preventDefault();
          const documentNo = form.dataset.documentNo || 'this proforma invoice';
          let reason = '';

          if (typeof Swal !== 'undefined') {
            const result = await Swal.fire({
              title: 'Delete proforma invoice?',
              text: `${documentNo} will be soft deleted. Reserved stock, if any, will be restored.`,
              icon: 'warning',
              input: 'textarea',
              inputLabel: 'Deletion reason (required)',
              inputPlaceholder: 'Enter the reason for deleting this proforma invoice',
              showCancelButton: true,
              confirmButtonText: 'Delete proforma',
              confirmButtonColor: '#d33',
              inputValidator: value => value && value.trim() ? undefined : 'A deletion reason is required.'
            });
            if (!result.isConfirmed) return;
            reason = String(result.value || '').trim();
          } else {
            if (!window.confirm(`Delete ${documentNo}?`)) return;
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

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/proforma/index.blade.php ENDPATH**/ ?>