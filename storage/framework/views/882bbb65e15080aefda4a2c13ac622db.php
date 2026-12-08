<?php
  $money = fn($value) => number_format((float) $value, 2);
  $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
  $rolePrefix = $rolePrefix ?? 'admin';
  $financeRole = in_array($rolePrefix, ['admin', 'accounts', 'auditor', 'directors'], true);
  $billingRole = $rolePrefix === 'billing';
?>

<div class="row g-4">
  <?php if($billingRole): ?>
    <div class="col-md-6 col-sm-6">
      <div class="card border border-success border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Today Received Cash</span>
          <h4 class="mb-0 text-success"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['today_cash_collected'] ?? 0)); ?></h4>
          <small class="text-muted">Cash payments received today only</small>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-sm-6">
      <div class="card border border-warning border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Yesterday Cash Drawer</span>
          <h4 class="mb-0 text-warning"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['yesterday_cash_collected'] ?? 0)); ?></h4>
          <small class="text-muted">Use as cash drawer start amount</small>
        </div>
      </div>
    </div>
  <?php elseif($financeRole): ?>
    <div class="col-md-3 col-sm-6">
      <div class="card border border-success border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Today Cash Collected</span>
          <h4 class="mb-0 text-success"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['today_cash_collected'] ?? 0)); ?></h4>
        </div>
      </div>
    </div>

    <div class="col-md-3 col-sm-6">
      <div class="card border border-info border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Today Online Collected</span>
          <h4 class="mb-0 text-info"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['today_online_collected'] ?? 0)); ?></h4>
        </div>
      </div>
    </div>

    <div class="col-md-3 col-sm-6">
      <div class="card border border-success border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Current Cash Balance</span>
          <h4 class="mb-0 text-success"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['current_cash_balance'] ?? 0)); ?></h4>
        </div>
      </div>
    </div>

    <div class="col-md-3 col-sm-6">
      <div class="card border border-primary border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Current Online Balance</span>
          <h4 class="mb-0 text-primary"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['current_online_balance'] ?? 0)); ?></h4>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Today Sales</span>
        <h4 class="mb-0"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['today_sales'] ?? 0)); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Month Sales</span>
        <h4 class="mb-0"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['month_sales'] ?? 0)); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Collected Amount</span>
        <h4 class="mb-0"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['collected_amount'] ?? 0)); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Pending Amount</span>
        <h4 class="mb-0"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['pending_amount'] ?? 0)); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Invoices</span>
        <h4 class="mb-0"><?php echo e($dashboard['total_invoices'] ?? 0); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Quotations</span>
        <h4 class="mb-0"><?php echo e($dashboard['total_quotations'] ?? 0); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Proforma</span>
        <h4 class="mb-0"><?php echo e($dashboard['total_proforma'] ?? 0); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Customers</span>
        <h4 class="mb-0"><?php echo e($dashboard['customers_count'] ?? 0); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Products</span>
        <h4 class="mb-0"><?php echo e($dashboard['products_count'] ?? 0); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Low Stock</span>
        <h4 class="mb-0"><?php echo e($dashboard['low_stock_count'] ?? 0); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Out Of Stock</span>
        <h4 class="mb-0"><?php echo e($dashboard['out_of_stock_count'] ?? 0); ?></h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Stock Value</span>
        <h4 class="mb-0"><?php echo e($currencySymbol); ?> <?php echo e($money($dashboard['stock_value'] ?? 0)); ?></h4>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-xl-6">
    <div class="card border border-warning border-opacity-25">
      <div class="card-header">
        <h5 class="mb-0">Repeated Buyer Customers</h5>
        <small class="text-muted">Customers with 2 or more invoices this month</small>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Customer</th>
              <th class="text-end">Invoices</th>
              <th class="text-end">Purchase</th>
            </tr>
          </thead>
          <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $repeatMonthlyCustomers ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $buyer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr class="table-warning">
                <td class="fw-semibold"><?php echo e($buyer->name ?: '-'); ?></td>
                <td class="text-end"><?php echo e((int) $buyer->invoice_count); ?></td>
                <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e($money($buyer->purchase_amount)); ?></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr>
                <td colspan="3" class="text-center py-4">No repeated customer buyers this month.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-6">
    <div class="card border border-info border-opacity-25">
      <div class="card-header">
        <h5 class="mb-0">Repeated Buyer Dealers</h5>
        <small class="text-muted">Dealers with 2 or more invoices this month</small>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Dealer</th>
              <th class="text-end">Invoices</th>
              <th class="text-end">Purchase</th>
            </tr>
          </thead>
          <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $repeatMonthlyDealers ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $buyer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr class="table-info">
                <td class="fw-semibold"><?php echo e($buyer->name ?: '-'); ?></td>
                <td class="text-end"><?php echo e((int) $buyer->invoice_count); ?></td>
                <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e($money($buyer->purchase_amount)); ?></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr>
                <td colspan="3" class="text-center py-4">No repeated dealer buyers this month.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-xl-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Recent Invoices</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Document No</th>
              <th>Date</th>
              <th>Customer</th>
              <th>Payment</th>
              <th>Status</th>
              <th class="text-end">Grand Total</th>
            </tr>
          </thead>
          <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $recentInvoices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $invoice): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td><?php echo e($invoice->document_no); ?></td>
                <td><?php echo e(\Carbon\Carbon::parse($invoice->document_date)->format('d-m-Y')); ?></td>
                <td><?php echo e($invoice->customer_name); ?></td>
                <td><?php echo e($invoice->payment_mode ?: '-'); ?></td>
                <td>
                  <span
                    class="badge bg-label-<?php echo e($invoice->payment_status === 'PAID' ? 'success' : ($invoice->payment_status === 'PARTIAL' ? 'warning' : 'danger')); ?>">
                    <?php echo e($invoice->payment_status); ?>

                  </span>
                </td>
                <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e($money($invoice->grand_total)); ?></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr>
                <td colspan="6" class="text-center py-4">No invoices found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0">Payment Summary</h5>
      </div>
      <div class="card-body">
        <?php $__empty_1 = true; $__currentLoopData = $paymentModeSummary; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h6 class="mb-0"><?php echo e($item['payment_mode']); ?></h6>
              <small class="text-muted"><?php echo e($item['count']); ?> invoices</small>
            </div>
            <strong><?php echo e($currencySymbol); ?> <?php echo e($money($item['amount'])); ?></strong>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <p class="text-muted mb-0">No payment summary available.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0">Top Products</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Item</th>
              <th>Model</th>
              <th class="text-end">Qty Sold</th>
              <th class="text-end">Sales</th>
            </tr>
          </thead>
          <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $topProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td><?php echo e($product->name); ?></td>
                <td><?php echo e($product->model_no ?: '-'); ?></td>
                <td class="text-end"><?php echo e((int) $product->qty_sold); ?></td>
                <td class="text-end"><?php echo e($currencySymbol); ?> <?php echo e($money($product->sales_amount)); ?></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr>
                <td colspan="4" class="text-center py-4">No product sales available.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-6">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0">Low Stock Products</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Product</th>
              <th>Model</th>
              <th>Branch</th>
              <th class="text-end">Stock</th>
              <th class="text-end">Reorder</th>
            </tr>
          </thead>
          <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $lowStockProducts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
              <tr>
                <td><?php echo e($item->name); ?></td>
                <td><?php echo e($item->model_no ?: '-'); ?></td>
                <td><?php echo e($item->branch_name); ?></td>
                <td class="text-end"><?php echo e((int) $item->current_stock); ?></td>
                <td class="text-end"><?php echo e((int) $item->reorder_level); ?></td>
              </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
              <tr>
                <td colspan="5" class="text-center py-4">No low stock products found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/components/dashboard/common.blade.php ENDPATH**/ ?>