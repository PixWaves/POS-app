<?php $__env->startSection('title', 'Customers'); ?>

<?php $__env->startSection('content'); ?>
  <?php
    if (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } elseif (auth()->user()->hasRole('Directors')) {
        $rolePrefix = 'directors';
    } elseif (auth()->user()->hasRole('Accounts')) {
        $rolePrefix = 'accounts';
    } elseif (auth()->user()->hasRole('Auditor')) {
        $rolePrefix = 'auditor';
    } else {
        $rolePrefix = 'admin';
    }

    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $branchParam = request()->route('branch') ? ['branch' => request()->route('branch')] : [];
    $canEditCustomers = \Illuminate\Support\Facades\Route::has($rolePrefix . '.customers.edit');
    $canToggleCustomers = \Illuminate\Support\Facades\Route::has($rolePrefix . '.customers.toggle-status');
    $canExportCustomers = \Illuminate\Support\Facades\Route::has($rolePrefix . '.customers.export');
    $selectedBranchId = $selectedBranchId ?? request('branch_id');
    $clientType = $clientType ?? request('client_type', 'all');
    $filteredExportQuery = array_filter(request()->query(), fn ($value) => $value !== null && $value !== '');
  ?>

  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <div>
        <h4 class="mb-1">Customers</h4>
        <p class="mb-0 text-muted">Customer master and purchase history</p>
      </div>
      <?php if($canExportCustomers): ?>
        <div class="dropdown">
          <button class="btn btn-label-success dropdown-toggle" data-bs-toggle="dropdown" type="button">
            <i class="icon-base ti tabler-download me-1"></i> Export Customers
          </button>
          <div class="dropdown-menu dropdown-menu-end">
            <h6 class="dropdown-header">Excel</h6>
            <a class="dropdown-item" href="<?php echo e(route($rolePrefix . '.customers.export', array_merge($branchParam, ['format' => 'xlsx', 'scope' => 'all']))); ?>">All customers</a>
            <a class="dropdown-item" href="<?php echo e(route($rolePrefix . '.customers.export', array_merge($branchParam, $filteredExportQuery, ['format' => 'xlsx', 'scope' => 'filtered']))); ?>">Filtered customers</a>
            <a class="dropdown-item selected-export" data-format="xlsx" href="#">Selected customers</a>
            <div class="dropdown-divider"></div>
            <h6 class="dropdown-header">CSV</h6>
            <a class="dropdown-item" href="<?php echo e(route($rolePrefix . '.customers.export', array_merge($branchParam, ['format' => 'csv', 'scope' => 'all']))); ?>">All customers</a>
            <a class="dropdown-item" href="<?php echo e(route($rolePrefix . '.customers.export', array_merge($branchParam, $filteredExportQuery, ['format' => 'csv', 'scope' => 'filtered']))); ?>">Filtered customers</a>
            <a class="dropdown-item selected-export" data-format="csv" href="#">Selected customers</a>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <div class="card-body border-bottom">
      <form method="GET">
        <div class="row g-3">
          <div class="col-md-4">
            <input type="text" name="search" value="<?php echo e(request('search')); ?>" class="form-control"
              placeholder="Search by name / phone / email / GSTIN">
          </div>
          <?php if(!request()->route('branch')): ?>
            <div class="col-md-3">
              <select name="branch_id" class="form-select">
                <option value="">All Branches</option>
                <?php $__currentLoopData = $branches ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($branch->id); ?>" <?php if((string) $selectedBranchId === (string) $branch->id): echo 'selected'; endif; ?>>
                    <?php echo e($branch->name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>
          <?php endif; ?>
          <div class="col-md-2">
            <select name="client_type" class="form-select">
              <option value="all" <?php if($clientType === 'all'): echo 'selected'; endif; ?>>All Clients</option>
              <option value="tax_invoice" <?php if($clientType === 'tax_invoice'): echo 'selected'; endif; ?>>Tax Invoice Clients</option>
              <option value="proforma" <?php if($clientType === 'proforma'): echo 'selected'; endif; ?>>Proforma Clients</option>
              <option value="both" <?php if($clientType === 'both'): echo 'selected'; endif; ?>>Both Proforma & Tax</option>
            </select>
          </div>
          <div class="col-md-2">
            <select name="status" class="form-select">
              <option value="">All Statuses</option>
              <option value="active" <?php if(request('status') === 'active'): echo 'selected'; endif; ?>>Active</option>
              <option value="inactive" <?php if(request('status') === 'inactive'): echo 'selected'; endif; ?>>Inactive</option>
            </select>
          </div>
          <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary">Filter</button>
            <a href="<?php echo e(route($rolePrefix . '.customers.index', $branchParam)); ?>" class="btn btn-label-secondary">Reset</a>
          </div>
        </div>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-bordered align-middle mb-0">
        <thead>
          <tr>
            <?php if($canExportCustomers): ?><th style="width: 42px"><input type="checkbox" class="form-check-input" id="select-all-customers" aria-label="Select all customers on this page"></th><?php endif; ?>
            <th>Customer</th>
            <th>Phone</th>
            <th>Tax Details</th>
            <th>Total Purchase</th>
            <th>Pending</th>
            <th>Client Type</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <tr>
              <?php if($canExportCustomers): ?><td><input type="checkbox" class="form-check-input customer-select" value="<?php echo e($customer->id); ?>" aria-label="Select <?php echo e($customer->name); ?>"></td><?php endif; ?>
              <td>
                <div class="fw-semibold"><?php echo e($customer->name); ?></div>
                <small class="text-muted"><?php echo e($customer->email); ?></small>
              </td>
              <td><?php echo e($customer->phone); ?></td>
              <td>
                <div>GSTIN: <?php echo e($customer->gstin ?: '-'); ?></div>
                <div>PAN: <?php echo e($customer->pan ?: '-'); ?></div>
              </td>
              <td><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) ($customer->total_purchase ?? 0), 2)); ?></td>
              <td class="text-danger"><?php echo e($currencySymbol); ?> <?php echo e(number_format((float) ($customer->total_pending ?? 0), 2)); ?></td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  <span class="badge bg-label-primary">Tax: <?php echo e($customer->invoices_count); ?></span>
                  <span class="badge bg-label-info">Proforma: <?php echo e($customer->proforma_invoices_count); ?></span>
                </div>
              </td>
              <td>
                <?php if($customer->status): ?>
                  <span class="badge bg-label-success">Active</span>
                <?php else: ?>
                  <span class="badge bg-label-secondary">Inactive</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="d-inline-flex gap-1">
                  <a href="<?php echo e(route($rolePrefix . '.customers.show', array_merge($branchParam, ['customer' => $customer->id]))); ?>"
                    class="btn btn-sm btn-label-info">
                    View
                  </a>

                  <?php if($canEditCustomers): ?>
                    <a href="<?php echo e(route($rolePrefix . '.customers.edit', array_merge($branchParam, ['customer' => $customer->id]))); ?>"
                      class="btn btn-sm btn-primary">
                      Edit
                    </a>
                  <?php endif; ?>

                  <?php if($canToggleCustomers): ?>
                    <form method="POST"
                      action="<?php echo e(route($rolePrefix . '.customers.toggle-status', array_merge($branchParam, ['customer' => $customer->id]))); ?>">
                      <?php echo csrf_field(); ?>
                      <?php echo method_field('PATCH'); ?>
                      <button type="submit" class="btn btn-sm btn-label-<?php echo e($customer->status ? 'warning' : 'success'); ?>">
                        <?php echo e($customer->status ? 'Inactive' : 'Active'); ?>

                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
              <td colspan="<?php echo e($canExportCustomers ? 9 : 8); ?>" class="text-center py-4">No customers found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="card-footer">
      <?php echo e($customers->links()); ?>

    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <?php if($canExportCustomers): ?>
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        const boxes = [...document.querySelectorAll('.customer-select')];
        const selectAll = document.getElementById('select-all-customers');
        selectAll?.addEventListener('change', () => boxes.forEach(box => box.checked = selectAll.checked));

        document.querySelectorAll('.selected-export').forEach(link => {
          link.addEventListener('click', event => {
            event.preventDefault();
            const ids = boxes.filter(box => box.checked).map(box => box.value);
            if (!ids.length) {
              window.alert('Select at least one customer to export.');
              return;
            }

            const format = link.dataset.format;
            const base = <?php echo json_encode(route($rolePrefix . '.customers.export', array_merge($branchParam, ['format' => '__FORMAT__']))) ?>;
            window.location.href = base.replace('__FORMAT__', format) + '?scope=selected&selected_ids=' + encodeURIComponent(ids.join(','));
          });
        });
      });
    </script>
  <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/customers/index.blade.php ENDPATH**/ ?>