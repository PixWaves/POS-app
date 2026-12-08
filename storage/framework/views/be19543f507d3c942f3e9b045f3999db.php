<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <title>Voucher Report</title>
  <style>
    @page {
      margin: 10mm;
    }

    body {
      font-family: DejaVu Sans, sans-serif;
      font-size: 11px;
      color: #111;
      margin: 0;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      border: 1px solid #333;
      padding: 5px 6px;
      vertical-align: top;
    }

    th {
      background: #f3f3f3;
    }

    .text-end {
      text-align: right;
    }

    .title {
      font-size: 18px;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .subtitle {
      color: #555;
      margin-bottom: 10px;
    }

    .section-title {
      font-size: 13px;
      font-weight: 700;
      margin: 12px 0 6px;
    }

    .summary td {
      width: 20%;
    }

    .muted {
      color: #666;
    }
  </style>
</head>

<body>
  <?php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . number_format((float) $value, 2);
  ?>

  <div class="title">Accounting Income & Expense Report</div>
  <div class="subtitle">Generated on <?php echo e(now()->format('d-m-Y h:i A')); ?></div>

  <table>
    <tbody>
      <tr>
        <td><strong>From Date</strong><br><span class="muted"><?php echo e($filters['from_date'] ?: '-'); ?></span></td>
        <td><strong>To Date</strong><br><span class="muted"><?php echo e($filters['to_date'] ?: '-'); ?></span></td>
        <td><strong>Branch</strong><br><span class="muted"><?php echo e(optional($branches->firstWhere('id', (int) $filters['branch_id']))->name ?: 'All Branches'); ?></span></td>
        <td><strong>Type</strong><br><span class="muted"><?php echo e($filters['type'] ? ucfirst($filters['type']) : 'All Types'); ?></span></td>
        <td><strong>Payment</strong><br><span class="muted"><?php echo e($filters['payment_mode'] ? strtoupper($filters['payment_mode']) : 'All Modes'); ?></span></td>
      </tr>
    </tbody>
  </table>

  <div class="section-title">Summary</div>
  <table class="summary">
    <tbody>
      <tr>
        <td><strong>Income</strong><br><?php echo e($money($summary['income_total'] ?? 0)); ?></td>
        <td><strong>Expense</strong><br><?php echo e($money($summary['expense_total'] ?? 0)); ?></td>
        <td><strong>Taxable</strong><br><?php echo e($money($summary['taxable_total'] ?? 0)); ?></td>
        <td><strong>GST</strong><br><?php echo e($money($summary['gst_total'] ?? 0)); ?></td>
        <td><strong>Net</strong><br><?php echo e($money($summary['net_total'] ?? 0)); ?></td>
      </tr>
      <tr>
        <td><strong>Received GST</strong><br><?php echo e($money($summary['income_gst_total'] ?? 0)); ?></td>
        <td><strong>Paid GST</strong><br><?php echo e($money($summary['expense_gst_total'] ?? 0)); ?></td>
        <td><strong>Filing GST Amount</strong><br><?php echo e($money($summary['filing_gst_total'] ?? 0)); ?></td>
        <td><strong>TDS</strong><br><?php echo e($money($summary['tds_total'] ?? 0)); ?></td>
        <td></td>
      </tr>
    </tbody>
  </table>

  <div class="section-title">Current Payment Balances</div>
  <table>
    <thead>
      <tr>
        <th>Account</th>
        <th class="text-end">Opening</th>
        <th class="text-end">Journal Activity</th>
        <th class="text-end">Current</th>
      </tr>
    </thead>
    <tbody>
      <?php $__currentLoopData = ($balances['accounts'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr>
          <td><?php echo e($account['name']); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $account['opening_balance'], 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $account['journal_balance'], 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $account['current_balance'], 2)); ?></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </tbody>
  </table>

  <div class="section-title">Branch Wise Income & Expense</div>
  <table>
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
          <td class="text-end"><?php echo e(number_format((float) $branch->income_total, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $branch->expense_total, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $branch->gst_total, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $branch->net_total, 2)); ?></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr>
          <td colspan="5" class="text-center">No branch data found.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="section-title">Party / Vendor Wise Summary</div>
  <table>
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
          <td class="text-end"><?php echo e(number_format((float) $party->income_total, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $party->expense_total, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $party->gst_total, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $party->tds_total, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $party->net_total, 2)); ?></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr>
          <td colspan="6" class="text-center">No party or vendor totals found.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="section-title">Accounting Entries</div>
  <table>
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
        <th class="text-end">Amount</th>
      </tr>
    </thead>
    <tbody>
      <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <tr>
          <td><?php echo e(optional($row->entry_date)->format('d-m-Y')); ?></td>
          <td><?php echo e($row->entry_source_label); ?></td>
          <td><?php echo e($row->voucher_no); ?></td>
          <td><?php echo e($row->branch_name); ?></td>
          <td><?php echo e(ucfirst($row->type)); ?></td>
          <td><?php echo e($row->category_label); ?></td>
          <td><?php echo e($row->ledger_name); ?></td>
          <td><?php echo e($row->payment_account_name); ?></td>
          <td><?php echo e($row->party_name); ?></td>
          <td><?php echo e($row->receiver_gstin); ?></td>
          <td><?php echo e(strtoupper($row->payment_mode ?: '-')); ?></td>
          <td><?php echo e($row->reference_number); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $row->effective_taxable_amount, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $row->effective_gst_percent, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $row->effective_gst_amount, 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) ($row->effective_tds_amount ?? 0), 2)); ?></td>
          <td class="text-end"><?php echo e(number_format(max(0, (float) $row->amount - (float) ($row->effective_tds_amount ?? 0)), 2)); ?></td>
          <td class="text-end"><?php echo e(number_format((float) $row->amount, 2)); ?></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr>
          <td colspan="18" class="text-center">No accounting data found.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</body>

</html>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/vouchers/report-pdf.blade.php ENDPATH**/ ?>