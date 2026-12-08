<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title><?php echo e($invoice->document_no); ?> - Thermal Invoice</title>
  <?php
    $paperWidth = $printType === 'thermal_58' ? '58mm' : '80mm';
  ?>
  <style>
    @page { size: <?php echo e($paperWidth); ?> auto; margin: 2.5mm; }
    * { box-sizing: border-box; }
    body { width: <?php echo e($paperWidth); ?>; margin: 0 auto; padding: 2.5mm; color: #000; font-family: "Courier New", monospace; font-size: <?php echo e($printType === 'thermal_58' ? '9px' : '11px'); ?>; line-height: 1.28; }
    h1 { font-size: 1.35em; margin: 0 0 2px; text-align: center; }
    .center { text-align: center; }
    .right { text-align: right; }
    .bold { font-weight: 700; }
    .rule { border-top: 1px dashed #000; margin: 5px 0; }
    .meta { display: grid; grid-template-columns: 38% 62%; gap: 2px; }
    .items { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .items th, .items td { padding: 2px 0; vertical-align: top; }
    .items th { border-bottom: 1px dashed #000; }
    .items .description { width: 54%; overflow-wrap: anywhere; }
    .items .qty { width: 12%; text-align: right; }
    .items .rate { width: 17%; text-align: right; }
    .items .amount { width: 17%; text-align: right; }
    .totals { width: 100%; border-collapse: collapse; }
    .totals td { padding: 1px 0; }
    .totals td:last-child { text-align: right; white-space: nowrap; }
    .no-print { width: 100%; margin-bottom: 8px; padding: 7px; }
    @media print { .no-print { display: none; } body { padding: 0; } }
  </style>
</head>
<body>
  <?php
    $business = $invoice->business;
    $items = $invoice->items ?? collect();
    $isProfessional = strtolower((string) ($invoice->invoice_format ?? 'professional')) === 'professional';
    $cashDiscount = (float) ($invoice->cash_discount ?? 0);
    $productDiscount = $isProfessional ? 0 : (float) ($invoice->discount_total ?? 0);
    $money = fn ($value) => number_format((float) $value, 2, '.', '');
  ?>
  <button class="no-print" onclick="window.print()">Print <?php echo e($printType === 'thermal_58' ? '58mm' : '80mm'); ?> Invoice</button>
  <h1><?php echo e($business?->name ?: 'TAX INVOICE'); ?></h1>
  <div class="center"><?php echo e($invoice->branch?->address ?: $business?->address); ?></div>
  <?php if($business?->gstin): ?><div class="center">GSTIN: <?php echo e($business->gstin); ?></div><?php endif; ?>
  <div class="rule"></div>
  <div class="meta"><span>Invoice</span><strong><?php echo e($invoice->document_no); ?></strong><span>Date</span><span><?php echo e(optional($invoice->document_date)->format('d-m-Y')); ?></span><span>Customer</span><span><?php echo e($invoice->customer_name); ?></span><span>Sales Person</span><span><?php echo e($invoice->marketingPerson?->name ?: ($invoice->marketing_person_name ?: '-')); ?></span><?php if($invoice->customer_phone): ?><span>Mobile</span><span><?php echo e($invoice->customer_phone); ?></span><?php endif; ?> <?php if($invoice->customer_gstin): ?><span>GSTIN</span><span><?php echo e($invoice->customer_gstin); ?></span><?php endif; ?></div>
  <div class="rule"></div>
  <table class="items"><thead><tr><th class="description">Item</th><th class="qty">Qty</th><th class="rate">Rate</th><th class="amount">Amount</th></tr></thead><tbody>
    <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
      <?php
        $qty = (float) $item->qty;
        $rate = (float) ($item->rate ?? $item->unit_price);
        $amount = (float) ($item->line_total ?? ($qty * $rate));
      ?>
      <tr><td class="description"><?php echo e($item->item_name); ?><?php if($item->model_number): ?><br><small><?php echo e($item->model_number); ?></small><?php endif; ?></td><td class="qty"><?php echo e(rtrim(rtrim(number_format($qty, 2), '0'), '.')); ?></td><td class="rate"><?php echo e($money($rate)); ?></td><td class="amount"><?php echo e($money($amount)); ?></td></tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="4" class="center">No items</td></tr><?php endif; ?>
  </tbody></table>
  <div class="rule"></div>
  <table class="totals">
    <tr><td>Subtotal</td><td><?php echo e($money($invoice->subtotal)); ?></td></tr>
    <?php if($productDiscount > 0): ?><tr><td>Discount</td><td>-<?php echo e($money($productDiscount)); ?></td></tr><?php endif; ?>
    <?php if($cashDiscount > 0): ?><tr><td>Cash Discount</td><td>-<?php echo e($money($cashDiscount)); ?></td></tr><?php endif; ?>
    <?php if((float)$invoice->tax_total > 0): ?><tr><td>Tax</td><td><?php echo e($money($invoice->tax_total)); ?></td></tr><?php endif; ?>
    <?php $__currentLoopData = [['Courier', $invoice->courier_charge], ['Installation', $invoice->installation_charge], ['Transport', $invoice->transport_charge], ['Freight', $invoice->freight_charge], ['Packing', (float)$invoice->packing_charge + (float)$invoice->wooden_packing_charge]]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $amount]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <?php if((float)$amount > 0): ?><tr><td><?php echo e($label); ?></td><td><?php echo e($money($amount)); ?></td></tr><?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <tr class="bold"><td>GRAND TOTAL</td><td><?php echo e($money($invoice->grand_total)); ?></td></tr>
    <?php if((float)$invoice->paid_amount > 0): ?><tr><td>Paid</td><td><?php echo e($money($invoice->paid_amount)); ?></td></tr><?php endif; ?>
    <?php if((float)$invoice->pending_amount > 0): ?><tr><td>Balance</td><td><?php echo e($money($invoice->pending_amount)); ?></td></tr><?php endif; ?>
  </table>
  <div class="rule"></div>
  <div class="center"><?php echo e($business?->invoice_footer ?: 'Thank you for your business.'); ?></div>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\appngp\resources\views/documents/invoice/thermal.blade.php ENDPATH**/ ?>