<?php
  $rolePrefix = 'admin';

  if (auth()->user()->hasRole('Directors')) {
      $rolePrefix = 'directors';
  } elseif (auth()->user()->hasRole('Accounts')) {
      $rolePrefix = 'accounts';
  } elseif (auth()->user()->hasRole('Store Manager')) {
      $rolePrefix = 'store-manager';
  } elseif (auth()->user()->hasRole('Billing')) {
      $rolePrefix = 'billing';
  } elseif (auth()->user()->hasRole('Sales')) {
      $rolePrefix = 'sales';
  }

  $branchParam = request()->route('branch')
      ? ['branch' => request()->route('branch')]
      : [];

  $isAdminInventory = $rolePrefix === 'admin';

  $activeBranchId =
      request()->route('branch')?->id ??
      (request()->route('branch') ??
          (session('active_branch_id') ?? auth()->user()->default_branch_id));

  $activeBranch = $branches->firstWhere('id', (int) $activeBranchId);
?>

<?php $__env->startSection('title', ($invoiceGroup ?? null) === 'professional' ? 'Import Professional Items from Excel' : 'Import Inventory'); ?>

<?php $__env->startSection('content'); ?>
<div class="row g-4">
  <div class="col-12">
    <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>

  <?php if(session('import_summary')): ?>
    <?php
      $importSummary = session('import_summary');
    ?>
    <div class="col-12">
      <div class="card border shadow-none">
        <div class="card-header border-bottom">
          <h5 class="mb-2">Import Summary</h5>
          <div class="d-flex flex-wrap gap-2">
            <span class="badge bg-label-success">Imported: <?php echo e(data_get($importSummary, 'counts.imported', 0)); ?></span>
            <span class="badge bg-label-warning">Skipped: <?php echo e(data_get($importSummary, 'counts.skipped', 0)); ?></span>
            <span class="badge bg-label-danger">Failed: <?php echo e(data_get($importSummary, 'counts.failed', 0)); ?></span>
          </div>
        </div>
        <div class="card-body">
          <?php if(!empty($importSummary['imported'])): ?>
            <h6>Successfully imported products</h6>
            <ul>
              <?php $__currentLoopData = $importSummary['imported']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li>Row <?php echo e($record['row']); ?>: <?php echo e($record['model_no']); ?> — <?php echo e($record['name']); ?></li>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
          <?php endif; ?>

          <?php if(!empty($importSummary['duplicate_model_numbers'])): ?>
            <h6>Existing or duplicate Model Numbers</h6>
            <p><?php echo e(implode(', ', $importSummary['duplicate_model_numbers'])); ?></p>
          <?php endif; ?>

          <?php if(!empty($importSummary['skipped'])): ?>
            <h6>Skipped products</h6>
            <ul>
              <?php $__currentLoopData = $importSummary['skipped']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li>Row <?php echo e($record['row']); ?>: <?php echo e($record['model_no']); ?> — <?php echo e($record['reason']); ?></li>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
          <?php endif; ?>

          <?php if(!empty($importSummary['failed'])): ?>
            <h6>Failed records</h6>
            <ul class="mb-0">
              <?php $__currentLoopData = $importSummary['failed']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li>Row <?php echo e($record['row']); ?><?php echo e($record['model_no'] ? ' ('.$record['model_no'].')' : ''); ?> — <?php echo e($record['reason']); ?></li>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="col-12">
    <div class="card border shadow-none">
      <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h4 class="mb-1"><?php echo e(($invoiceGroup ?? null) === 'professional' ? 'Import Professional Items from Excel' : 'Import Inventory from Excel'); ?></h4>
          <p class="text-muted mb-0">Upload CSV or Excel with branch-wise stock and product master data. Failed rows show the exact Excel row number and reason.</p>
        </div>

        <a href="<?php echo e(route($rolePrefix . '.inventory.import.template', $branchParam)); ?>" class="btn btn-success">
          <i class="icon-base ti tabler-download me-1"></i> Download Template
        </a>
      </div>

      <div class="card-body">
          <div class="alert alert-info mb-4">
          <div class="fw-semibold mb-1">Import notes</div>
          <div>Use the `CATEGORY` column for category-wise stock import.</div>
          <div>Item Code is generated automatically. SKU and barcode columns are intentionally not used.</div>
          <div>The downloaded template includes every configured amount column: Purchase, MRP, Listing, Dealer, Reseller, and the 15%, 20%, 25%, 30%, 40%, 50%, and 55% rates. Rates are imported exactly as entered.</div>
          <div>Use `DEALER PRICE` and `RESELLER PRICE` for their respective customer types.</div>
          <?php if(($invoiceGroup ?? null) === 'professional'): ?>
            <div>All rows imported here are saved as Professional Items; the template's `INVOICE GROUP` value is overridden.</div>
          <?php else: ?>
            <div>Set `INVOICE GROUP` to Domestic or Professional. These groups cannot be mixed on one invoice.</div>
          <?php endif; ?>
          <div>If the category does not exist, it will be created automatically for this business.</div>
          <div>Existing Model Numbers in the same branch (and duplicates within the file) are skipped without changing stock. The same Model Number can be imported for other branches.</div>
          <div>Product photos can be added one by one from the inventory create/edit page after bulk import.</div>
        </div>

        <form method="POST"
              action="<?php echo e(route($rolePrefix . '.inventory.import.store', $branchParam)); ?>"
              enctype="multipart/form-data">
          <?php echo csrf_field(); ?>
          <?php if($invoiceGroup ?? null): ?>
            <input type="hidden" name="invoice_group" value="<?php echo e($invoiceGroup); ?>">
          <?php endif; ?>

          <div class="row g-3">
            <?php if($isAdminInventory): ?>
              <div class="col-md-6">
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select">
                  <option value="">Select Branch</option>
                  <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($branch->id); ?>" <?php if((string)old('branch_id') === (string)$branch->id): echo 'selected'; endif; ?>>
                      <?php echo e($branch->name); ?> (<?php echo e($branch->code); ?>)
                    </option>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
              </div>
            <?php else: ?>
              <div class="col-md-6">
                <label class="form-label">Branch</label>
                <input type="text" class="form-control"
                       value="<?php echo e($activeBranch->name ?? 'Current Branch'); ?>" readonly>
                <input type="hidden" name="branch_id" value="<?php echo e($activeBranchId); ?>">
              </div>
            <?php endif; ?>

            <div class="col-md-6">
              <label class="form-label">Import File</label>
              <input type="file" name="file" class="form-control" accept=".csv,.xls,.xlsx" required>
            </div>

            <div class="col-12">
              <button type="submit" class="btn btn-primary">
                <i class="icon-base ti tabler-upload me-1"></i> Import from Excel
              </button>
              <a href="<?php echo e(route($rolePrefix . '.inventory.items.index', $branchParam)); ?>" class="btn btn-label-secondary ms-2">
                Back
              </a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/inventory/import.blade.php ENDPATH**/ ?>