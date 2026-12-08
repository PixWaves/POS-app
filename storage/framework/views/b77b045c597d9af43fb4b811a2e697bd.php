<?php $__env->startSection('title', 'Marketing Team Sales Report'); ?>

<?php $__env->startSection('content'); ?>
  <?php
    $money = fn ($value) => \App\Support\MoneyFormat::display($value);
    $exportQuery = array_filter(request()->query(), fn ($value) => $value !== null && $value !== '');
  ?>
  <div class="row g-4">
    <div class="col-12"><?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between gap-3">
          <div><h4 class="mb-1">Marketing Team Sales Report</h4><p class="text-muted mb-0">Performance by marketing person and team, separated by Domestic and Professional sales.</p></div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-label-success" href="<?php echo e(route('admin.reports.marketing-sales.excel', $exportQuery)); ?>">Excel</a>
            <a class="btn btn-label-info" href="<?php echo e(route('admin.reports.marketing-sales.csv', $exportQuery)); ?>">CSV</a>
            <a class="btn btn-label-danger" href="<?php echo e(route('admin.reports.marketing-sales.pdf', $exportQuery)); ?>">PDF</a>
            <a class="btn btn-label-dark" target="_blank" href="<?php echo e(route('admin.reports.marketing-sales.print', $exportQuery)); ?>">Print</a>
          </div>
        </div>
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-2"><label class="form-label">Date From</label><input type="date" name="from_date" class="form-control" value="<?php echo e($filters['from_date']); ?>"></div>
            <div class="col-md-2"><label class="form-label">Date To</label><input type="date" name="to_date" class="form-control" value="<?php echo e($filters['to_date']); ?>"></div>
            <div class="col-md-3"><label class="form-label">Marketing Person</label><select name="marketing_person_id" class="form-select"><option value="">All people</option><?php $__currentLoopData = $people; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($person->id); ?>" <?php if((string)$filters['marketing_person_id'] === (string)$person->id): echo 'selected'; endif; ?>><?php echo e($person->name); ?> (<?php echo e($person->employee_id); ?>)<?php echo e($person->status ? '' : ' — Inactive'); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
            <div class="col-md-2"><label class="form-label">Marketing Team</label><select name="team" class="form-select"><option value="">All teams</option><?php $__currentLoopData = $teams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $team): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($team); ?>" <?php if($filters['team'] === $team): echo 'selected'; endif; ?>><?php echo e($team); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
            <div class="col-md-3"><label class="form-label">Customer</label><input type="search" name="customer" class="form-control" value="<?php echo e($filters['customer']); ?>" placeholder="Name or phone"></div>
            <div class="col-md-3"><label class="form-label">Dealer</label><select name="dealer_id" class="form-select"><option value="">All dealers</option><?php $__currentLoopData = $dealers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dealer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($dealer->id); ?>" <?php if((string)$filters['dealer_id'] === (string)$dealer->id): echo 'selected'; endif; ?>><?php echo e($dealer->dealer_code); ?> - <?php echo e($dealer->business_name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
            <div class="col-md-3"><label class="form-label">Item Type</label><select name="item_type" class="form-select"><option value="">All</option><option value="domestic" <?php if($filters['item_type'] === 'domestic'): echo 'selected'; endif; ?>>Domestic</option><option value="professional" <?php if($filters['item_type'] === 'professional'): echo 'selected'; endif; ?>>Professional</option></select></div>
            <div class="col-md-3"><label class="form-label">Invoice Status</label><select name="invoice_status" class="form-select"><option value="">All statuses</option><?php $__currentLoopData = ['draft','sent','paid','cancelled','returned']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($status); ?>" <?php if($filters['invoice_status'] === $status): echo 'selected'; endif; ?>><?php echo e(ucfirst($status)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
            <div class="col-md-3"><label class="form-label">Payment Status</label><select name="payment_status" class="form-select"><option value="">All statuses</option><?php $__currentLoopData = ['unpaid','partial','paid','overdue']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($status); ?>" <?php if($filters['payment_status'] === $status): echo 'selected'; endif; ?>><?php echo e(ucfirst($status)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
            <div class="col-md-6 d-flex align-items-end gap-2"><button class="btn btn-primary" type="submit">Apply Filters</button><a href="<?php echo e(route('admin.reports.marketing-sales')); ?>" class="btn btn-label-secondary">Reset</a></div>
          </form>
        </div>
      </div>
    </div>

    <?php $__currentLoopData = [
      ['Total Sales', $summary->total_sales, 'primary'],
      ['Domestic Sales', $summary->domestic_sales, 'info'],
      ['Professional Sales', $summary->professional_sales, 'warning'],
      ['Total Collection', $summary->total_collection, 'success'],
      ['Outstanding Amount', $summary->outstanding_amount, 'danger'],
      ['Number of Customers', $summary->customer_count, 'info'],
      ['Number of Invoices', $summary->invoice_count, 'secondary'],
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $color]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <div class="col-md-6 col-xl"><div class="card h-100"><div class="card-body"><div class="text-muted mb-1"><?php echo e($label); ?></div><h4 class="mb-0 text-<?php echo e($color); ?>"><?php echo e(str_contains($label, 'Number') ? number_format((int)$value) : $money($value)); ?></h4></div></div></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Marketing Person</th><th>Team</th><th class="text-end">Invoices</th><th class="text-end">Total Sales</th><th class="text-end">Domestic</th><th class="text-end">Professional</th><th class="text-end">Taxable</th><th class="text-end">Tax</th><th class="text-end">Discount</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th class="text-end">Cancelled / Returned</th></tr></thead>
            <tbody>
              <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr><td><span class="fw-semibold"><?php echo e($row->marketing_person_name); ?></span><div class="small text-muted"><?php echo e($row->employee_id ?: '-'); ?></div></td><td><?php echo e($row->team ?: '-'); ?></td><td class="text-end"><?php echo e(number_format($row->invoice_count)); ?></td><td class="text-end fw-semibold"><?php echo e($money($row->total_sales)); ?></td><td class="text-end"><?php echo e($money($row->domestic_sales)); ?></td><td class="text-end"><?php echo e($money($row->professional_sales)); ?></td><td class="text-end"><?php echo e($money($row->taxable_amount)); ?></td><td class="text-end"><?php echo e($money($row->tax_amount)); ?></td><td class="text-end text-danger"><?php echo e($money($row->discount_amount)); ?></td><td class="text-end text-success"><?php echo e($money($row->paid_amount)); ?></td><td class="text-end text-danger"><?php echo e($money($row->balance_amount)); ?></td><td class="text-end"><?php echo e($money($row->cancelled_returned_amount)); ?></td></tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="12" class="text-center text-muted py-5">No marketing sales data found.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if(method_exists($rows, 'links') && $rows->hasPages()): ?><div class="card-body border-top"><?php echo e($rows->links()); ?></div><?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/reports/marketing-sales.blade.php ENDPATH**/ ?>