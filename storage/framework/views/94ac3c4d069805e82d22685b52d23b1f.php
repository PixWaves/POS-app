<?php $__env->startSection('title', 'Deleted Invoices'); ?>

<?php $__env->startSection('content'); ?>
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h4 class="mb-1">Deleted Invoices</h4>
      <p class="text-body-secondary mb-0">Admin audit history for soft-deleted tax and proforma invoices.</p>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" action="<?php echo e(route('admin.deleted-invoices.index')); ?>" class="row g-3 align-items-end">
        <div class="col-md-5">
          <label class="form-label" for="deleted-invoice-search">Invoice number</label>
          <input id="deleted-invoice-search" type="search" name="search" value="<?php echo e(request('search')); ?>"
            class="form-control" placeholder="Search invoice number">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="deleted-invoice-type">Invoice type</label>
          <select id="deleted-invoice-type" name="type" class="form-select">
            <option value="">All invoice types</option>
            <option value="tax_invoice" <?php if(request('type') === 'tax_invoice'): echo 'selected'; endif; ?>>Tax Invoice</option>
            <option value="proforma_invoice" <?php if(request('type') === 'proforma_invoice'): echo 'selected'; endif; ?>>Proforma Invoice</option>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button class="btn btn-primary" type="submit"><i class="icon-base ti tabler-search me-1"></i>Filter</button>
          <a class="btn btn-label-secondary" href="<?php echo e(route('admin.deleted-invoices.index')); ?>">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Invoice Number</th>
            <th>Type</th>
            <th>Branch</th>
            <th>Deleted By</th>
            <th>Deleted At</th>
            <th>Reason</th>
            <th>Stock Restoration</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php $__empty_1 = true; $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <?php ($restoredLines = collect($record->restored_stock_details ?? [])); ?>
            <tr>
              <td class="fw-semibold"><?php echo e($record->invoice_number); ?></td>
              <td>
                <span class="badge bg-label-<?php echo e($record->invoice_type === 'tax_invoice' ? 'primary' : 'info'); ?>">
                  <?php echo e($record->invoice_type === 'tax_invoice' ? 'Tax Invoice' : 'Proforma Invoice'); ?>

                </span>
              </td>
              <td><?php echo e($record->branch?->name ?: '-'); ?></td>
              <td><?php echo e($record->deleter?->name ?: 'Deleted user'); ?></td>
              <td><?php echo e($record->deleted_on?->format('d/m/Y h:i A') ?: '-'); ?></td>
              <td style="min-width: 220px"><?php echo e(\Illuminate\Support\Str::limit($record->deletion_reason, 90)); ?></td>
              <td>
                <?php if($restoredLines->isNotEmpty()): ?>
                  <span class="badge bg-label-success"><?php echo e($restoredLines->count()); ?> product(s) restored</span>
                <?php elseif($record->invoice_type === 'proforma_invoice'): ?>
                  <span class="badge bg-label-secondary">No stock was reserved</span>
                <?php else: ?>
                  <span class="badge bg-label-secondary">No tracked stock</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <a href="<?php echo e(route('admin.deleted-invoices.show', $record)); ?>"
                  class="btn btn-sm btn-icon btn-label-info" title="View deletion details">
                  <i class="icon-base ti tabler-eye"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <tr>
              <td colspan="8" class="text-center text-body-secondary py-5">No deleted invoices found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if($records->hasPages()): ?>
      <div class="card-body border-top"><?php echo e($records->links()); ?></div>
    <?php endif; ?>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/deleted-invoices/index.blade.php ENDPATH**/ ?>