<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Tax Invoice</title>
  <style>
    @page {
      margin: 8mm;
    }

    body {
      font-family: DejaVu Sans, sans-serif;
      font-size: 11px;
      color: #111;
      margin: 0;
      line-height: 1.3;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      border: 1px solid #000;
      padding: 4px 6px;
      vertical-align: top;
    }

    .no-border,
    .no-border td,
    .no-border th {
      border: none !important;
    }

    .right {
      text-align: right;
    }

    .center {
      text-align: center;
    }

    .bold {
      font-weight: 700;
    }

    .nowrap {
      white-space: nowrap;
    }

    .company-name {
      font-size: 15px;
      font-weight: 700;
      line-height: 1.15;
    }

    .title-box {
      font-size: 18px;
      font-weight: 700;
      text-align: center;
      line-height: 1.2;
    }

    .small {
      font-size: 10px;
      line-height: 1.35;
    }

    .head,
    .items-head th,
    .tax-head {
      background: #f3f3f3;
      font-weight: 700;
    }

    .items-table th,
    .items-table td,
    .summary-table td {
      font-size: 10px;
    }

    .items-head th {
      text-align: center;
      vertical-align: middle;
    }

    .item-desc {
      line-height: 1.45;
    }

    .blank-row {
      height: 24px;
    }

    .summary-total {
      font-size: 22px;
      font-weight: 700;
      text-align: center;
      padding: 10px 8px !important;
    }

    .thank-you {
      text-align: center;
      font-size: 14px;
      padding: 10px 8px;
      font-weight: 500;
    }

    .page-break {
      page-break-before: always;
    }

    .terms-list {
      font-size: 10px;
      line-height: 1.45;
    }

    .logo {
      width: 120px;
      max-height: 105px;
      object-fit: contain;
    }

    .sign {
      width: 120px;
      max-height: 70px;
      object-fit: contain;
    }

    .qr {
      width: 95px;
      height: 95px;
      object-fit: contain;
    }

    .tax-box {
      margin-top: 8px;
      border: 1px solid #000;
    }

    .tax-box th,
    .tax-box td {
      font-size: 10px;
      padding: 4px 6px;
    }
  </style>
</head>

<body onload="window.print()">
  <?php
    $branchLogoPath = $invoice->branch?->logo_path ? storage_path('app/public/' . $invoice->branch->logo_path) : null;
    $logoPath = $branchLogoPath && file_exists($branchLogoPath) ? $branchLogoPath : public_path('assets/img/nextgen_pro.png');
    $signaturePath = public_path('assets/img/s_admin_sign.png');
    $qrPath = public_path('assets/img/upi_qr.png');
    $currencySymbol = optional($invoice->business)->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => \App\Support\MoneyFormat::display($value);

    $companyName =
        $invoice->company_name ?: $invoice->business->name ?? 'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED';
    $companyAddress = $invoice->branch?->address ?: ($invoice->company_address ?: '# 8/88, VALLUVAR STREET, PALLAVARAM, CHENNAI - 600 043');
    $companyGstin = $invoice->branch?->gstin ?: ($invoice->company_gstin ?: '33AALCN3025E1ZU');
    $companyPhone = $invoice->branch?->phone ?: ($invoice->company_phone ?: '+91 95 14 14 68 68');
    $companyEmail = $invoice->branch?->email ?: ($invoice->company_email ?: 'sales@ngpks.com');
    $companyWebsite = 'www.ngpks.com';

    $docNo = $invoice->document_no ?: '-';
    $docDate = $invoice->document_date ? \Carbon\Carbon::parse($invoice->document_date)->format('d/m/Y') : '-';
    $paymentMode = $invoice->payment_mode ?: '-';
    $dueDate = $invoice->due_date?->format('d/m/Y');
    $placeOfSupply = $invoice->customer_state ?: '-';
    $salesPerson = $invoice->marketingPerson?->name ?: ($invoice->marketing_person_name ?: '-');
    $subtotal = (float) ($invoice->subtotal ?? 0);
    $discount = (float) ($invoice->discount_total ?? 0);
    $taxTotal = (float) ($invoice->tax_total ?? 0);
    $courierCharge = (float) ($invoice->courier_charge ?? 0);
    $installationCharge = (float) ($invoice->installation_charge ?? 0);
    $transportCharge = (float) ($invoice->transport_charge ?? 0);
    $freightCharge = (float) ($invoice->freight_charge ?? 0);
    $packingCharge = (float) ($invoice->packing_charge ?? 0);
    $woodenPackingCharge = (float) ($invoice->wooden_packing_charge ?? 0);
    $cashDiscount = (float) ($invoice->cash_discount ?? 0);
    $productDiscount = max(0, $discount);
    $roundOff = (float) ($invoice->round_off ?? 0);
    $grandTotal = (float) ($invoice->grand_total ?? 0);
    $paidAmount = (float) ($invoice->paid_amount ?? 0);
    $balanceAmount = max($grandTotal - $paidAmount, 0);
    $amountWords = $invoice->amount_in_words ?: '-';

    $companyState = 'TAMIL NADU';
    $custState = strtoupper(trim($invoice->customer_state ?? ''));
    $isIntraState = str_contains($custState, 'TAMIL') || $custState === 'TN' || $custState === $companyState;

    if ($custState === '' && !empty($invoice->tax_label)) {
        $isIntraState = strtoupper(trim($invoice->tax_label)) !== 'IGST';
    }

    $items = $invoice->items ?? collect();
    $isTradeCustomer = (int) ($invoice->dealer_id ?? 0) > 0
        || in_array(strtolower((string) ($invoice->dealer?->party_type ?? '')), ['dealer', 'reseller'], true);
    $isDomestic = $items->isNotEmpty() && $items->every(
        fn ($item) => strtolower((string) ($item->product_type ?: ($item->product?->invoice_group ?: 'professional'))) === 'domestic'
    );
    $displayPricing = $items->map(fn ($item) => \App\Support\InvoiceItemDisplay::pricing($item));
    if ($isDomestic) {
        $subtotal = (float) $displayPricing->sum('gross_amount');
        $productDiscount = (float) $displayPricing->sum('discount_amount');
    }
    $formatLeadTime = static function ($value): string {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        return is_numeric($value) ? $value.' days' : $value;
    };
    $documentLeadTime = $formatLeadTime($invoice->lead_time ?? '');
    $showLeadTime = false;
    $showDiscount = $isDomestic;
    $showReferenceMrp = $isDomestic;
    $priceHeading = 'UNIT PRICE';
    $additionalChargeRows = collect([
        ['label' => 'Installation Charges', 'amount' => $installationCharge],
        ['label' => 'Transport Charges', 'amount' => $transportCharge],
        ['label' => 'Courier Charges', 'amount' => $courierCharge],
        ['label' => 'Freight Charges', 'amount' => $freightCharge],
        ['label' => 'Packing Charges', 'amount' => $packingCharge],
        ['label' => 'Wooden Packing Charges', 'amount' => $woodenPackingCharge],
    ])->filter(fn (array $charge) => $charge['amount'] > 0)->values();
    $taxRows = [];
    $taxableGrand = 0;
    $taxAmountGrand = 0;

    foreach ($items as $item) {
        $pricing = \App\Support\InvoiceItemDisplay::pricing($item);
        $qty = $pricing['qty'];
        $rate = $pricing['unit_price'];
        $discountAmount = $pricing['discount_per_unit'];
        $taxPercent = (float) ($item->tax_percent ?? 0);
        $netAmount = round($pricing['net_unit_price'] * $qty, 2);
        $productType = strtolower((string) ($item->product_type ?: ($item->product?->invoice_group ?: 'professional')));
        $fallbackTaxable = $productType === 'domestic' && $taxPercent > 0
            ? round($netAmount * 100 / (100 + $taxPercent), 2)
            : round($netAmount, 2);
        $fallbackTax = $productType === 'domestic'
            ? round($netAmount - $fallbackTaxable, 2)
            : round($fallbackTaxable * $taxPercent / 100, 2);
        $taxAmount = (float) ($item->tax_amount ?? $fallbackTax);
        $taxable = (float) ($item->taxable_value ?? $fallbackTaxable);
        $hsn = trim((string) ($item->hsn_code ?? '-'));

        $taxableGrand += $taxable;
        $taxAmountGrand += $taxAmount;

        $taxRows[] = [
            'hsn' => $hsn,
            'taxable' => $taxable,
            'rate' => $taxPercent,
            'tax_amount' => $taxAmount,
        ];
    }

  ?>

  <table>
    <tr>
      <td style="width:18%; text-align:center; vertical-align:middle;">
        <?php if(file_exists($logoPath)): ?>
          <img src="<?php echo e($branchLogoPath && file_exists($branchLogoPath) ? asset('storage/' . $invoice->branch->logo_path) : asset('assets/img/nextgen_pro.png')); ?>" alt="Company Logo" class="logo">
        <?php endif; ?>
      </td>

      <td style="width:44%; vertical-align:top;">
        <div class="company-name"><?php echo e($companyName); ?></div>
        <div class="small" style="margin-top:6px;">
          <?php echo e($companyAddress); ?><br>
          GSTIN : <?php echo e($companyGstin); ?><br>
          Phone : <?php echo e($companyPhone); ?><br>
          Email : <?php echo e($companyEmail); ?><br>
          Website : <?php echo e($companyWebsite); ?>

        </div>
      </td>

      <td style="width:38%; padding:0;">
        <table class="no-border" style="height:100%;">
          <tr>
            <td class="title-box" style="border-bottom:1px solid #000 !important; padding:10px 6px;">TAX INVOICE</td>
          </tr>
          <tr>
            <td style="padding:6px 8px;">
              <table class="meta">
                <tr>
                  <td style="width:48%;">Date</td>
                  <td style="width:52%;"><strong>: <?php echo e($docDate); ?></strong></td>
                </tr>
                <tr>
                  <td>Invoice Number</td>
                  <td><strong>: <?php echo e($docNo); ?></strong></td>
                </tr>
                <tr>
                  <td>Payment Mode</td>
                  <td><strong>: <?php echo e($paymentMode); ?></strong></td>
                </tr>
                <tr><td>Payment Type</td><td><strong>: <?php echo e(ucfirst($invoice->payment_type ?: '-')); ?></strong></td></tr>
                <?php if(strtoupper($paymentMode) === 'CREDIT'): ?>
                  <tr><td>Credit Period</td><td><strong>: <?php echo e((int) $invoice->credit_period_days); ?> days</strong></td></tr>
                  <tr><td>Due Date</td><td><strong>: <?php echo e($dueDate ?: '-'); ?></strong></td></tr>
                <?php endif; ?>
                <tr>
                  <td>Place Of Supply</td>
                  <td><strong>: <?php echo e($placeOfSupply); ?></strong></td>
                </tr>
                <tr>
                  <td>Sales Person</td>
                  <td><strong>: <?php echo e($salesPerson); ?></strong></td>
                </tr>
              </table>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <table>
    <tr class="head">
      <td style="width:50%;">BILL TO</td>
      <td style="width:50%;">SHIP TO</td>
    </tr>
    <tr>
      <td>
        <strong><?php echo e($invoice->customer_name ?: '-'); ?></strong><br>
        <?php echo nl2br(e($invoice->billing_address ?: '-')); ?><br>
        <span class="small">
          GSTIN : <?php echo e($invoice->customer_gstin ?: '-'); ?>

          &nbsp;&nbsp;&nbsp;
          Phone : <?php echo e($invoice->customer_phone ?: '-'); ?>

        </span>
      </td>
      <td>
        <strong><?php echo e($invoice->shipping_name ?: $invoice->customer_name ?: '-'); ?></strong><br>
        <?php echo nl2br(e($invoice->shipping_address ?: $invoice->billing_address ?: '-')); ?><br>
        <span class="small">
          GSTIN : <?php echo e($invoice->customer_gstin ?: '-'); ?>

          &nbsp;&nbsp;&nbsp;
          Phone : <?php echo e($invoice->customer_phone ?: '-'); ?>

        </span>
      </td>
    </tr>
  </table>

  <table>
    <tr class="head">
      <td style="width:50%;">DISPATCH FROM</td>
      <td style="width:50%;">DISPATCH TO</td>
    </tr>
    <tr>
      <td>
        <?php if(filled($invoice->dispatch_from_address)): ?>
          <?php echo nl2br(e($invoice->dispatch_from_address)); ?>

        <?php else: ?>
          <strong><?php echo e($companyName); ?></strong><br>
          <?php echo nl2br(e($companyAddress)); ?>

        <?php endif; ?>
      </td>
      <td>
        <strong><?php echo e($invoice->shipping_name ?: $invoice->customer_name ?: '-'); ?></strong><br>
        <?php echo nl2br(e($invoice->dispatch_address ?: $invoice->shipping_address ?: $invoice->billing_address ?: '-')); ?>

      </td>
    </tr>
  </table>

  <table class="items-table">
    <thead>
      <?php if($isIntraState): ?>
        <tr class="items-head">
          <th rowspan="2" style="width:5%;">#</th>
          <th rowspan="2" style="width:25%;">ITEM &amp; DESCRIPTION</th>
          <th rowspan="2" style="width:11%;">MODEL<br>NUMBER</th>
          <?php if($showLeadTime): ?><th rowspan="2">LEAD TIME</th><?php endif; ?>
          <th rowspan="2" style="width:7%;">Qty</th>
          <?php if($showReferenceMrp): ?><th rowspan="2" style="width:9%;">MRP</th><?php endif; ?>
          <th rowspan="2" style="width:10%;"><?php echo e($priceHeading); ?></th>
          <?php if($showDiscount): ?>
            <th rowspan="2" style="width:10%;">Discount Amount</th>
          <?php endif; ?>
          <th rowspan="2" style="width:11%;">Taxable</th>
          <th colspan="2" style="width:12%;">CGST</th>
          <th colspan="2" style="width:12%;">SGST</th>
          <th rowspan="2" style="width:10%;">Amount</th>
        </tr>
        <tr class="items-head">
          <th>%</th>
          <th>Amt</th>
          <th>%</th>
          <th>Amt</th>
        </tr>
      <?php else: ?>
        <tr class="items-head">
          <th rowspan="2" style="width:5%;">#</th>
          <th rowspan="2" style="width:29%;">ITEM &amp; DESCRIPTION</th>
          <th rowspan="2" style="width:11%;">MODEL<br>NUMBER</th>
          <?php if($showLeadTime): ?><th rowspan="2">LEAD TIME</th><?php endif; ?>
          <th rowspan="2" style="width:7%;">Qty</th>
          <?php if($showReferenceMrp): ?><th rowspan="2" style="width:9%;">MRP</th><?php endif; ?>
          <th rowspan="2" style="width:10%;"><?php echo e($priceHeading); ?></th>
          <?php if($showDiscount): ?>
            <th rowspan="2" style="width:11%;">Discount Amount</th>
          <?php endif; ?>
          <th rowspan="2" style="width:11%;">Taxable</th>
          <th colspan="2" style="width:12%;">IGST</th>
          <th rowspan="2" style="width:10%;">Amount</th>
        </tr>
        <tr class="items-head">
          <th>%</th>
          <th>Amt</th>
        </tr>
      <?php endif; ?>
    </thead>

    <tbody>
      <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php
          $pricing = \App\Support\InvoiceItemDisplay::pricing($item);
          $qty = $pricing['qty'];
          $rate = $pricing['unit_price'];
          $discAmt = $pricing['discount_per_unit'];
          $lineDiscount = $pricing['discount_amount'];
          $netRate = $pricing['net_unit_price'];
          $displayRate = $pricing['unit_price'];
          $mrpDisplay = $pricing['mrp'];
          $taxPercent = (float) ($item->tax_percent ?? 0);
          $netAmount = round($pricing['net_unit_price'] * $qty, 2);
          $productType = strtolower((string) ($item->product_type ?: ($item->product?->invoice_group ?: 'professional')));
          $fallbackTaxable = $productType === 'domestic' && $taxPercent > 0
              ? round($netAmount * 100 / (100 + $taxPercent), 2)
              : round($netAmount, 2);
          $fallbackTax = $productType === 'domestic'
              ? round($netAmount - $fallbackTaxable, 2)
              : round($fallbackTaxable * $taxPercent / 100, 2);
          $taxAmount = (float) ($item->tax_amount ?? $fallbackTax);
          $taxable = (float) ($item->taxable_value ?? $fallbackTaxable);
          $lineTotal = (float) ($item->line_total ?? ($productType === 'domestic' ? $netAmount : $fallbackTaxable + $fallbackTax));

          $cgstPercent = $isIntraState ? $taxPercent / 2 : 0;
          $sgstPercent = $isIntraState ? $taxPercent / 2 : 0;
          $cgstAmount = $isIntraState ? $taxAmount / 2 : 0;
          $sgstAmount = $isIntraState ? $taxAmount / 2 : 0;
        ?>

        <tr>
          <td class="center"><?php echo e($index + 1); ?></td>
          <td class="item-desc">
            <strong><?php echo e($item->item_name ?: '-'); ?></strong>
            <?php if(!empty($item->description)): ?>
              <br><?php echo e($item->description); ?>

            <?php endif; ?>
            <?php if(!empty($item->serial_numbers)): ?><br><strong>S/N:</strong> <?php echo e($item->serial_numbers); ?><?php endif; ?>
          </td>
          <td class="center"><?php echo e($item->model_number ?: '-'); ?></td>
          <?php if($showLeadTime): ?><td class="center"><?php echo e($formatLeadTime($item->lead_time ?? '') ?: '-'); ?></td><?php endif; ?>
          <td class="center nowrap"><?php echo e(floor($qty) == $qty ? number_format($qty, 0) : number_format($qty, 2)); ?></td>
          <?php if($showReferenceMrp): ?><td class="right nowrap"><?php echo e($money($mrpDisplay)); ?></td><?php endif; ?>
          <td class="right nowrap"><?php echo e($money($displayRate)); ?></td>
          <?php if($showDiscount): ?>
            <td class="right nowrap"><?php echo e($money($lineDiscount)); ?></td>
          <?php endif; ?>
          <td class="right nowrap"><?php echo e($money($taxable)); ?></td>

          <?php if($isIntraState): ?>
            <td class="center nowrap"><?php echo e(rtrim(rtrim(number_format($cgstPercent, 2), '0'), '.')); ?>%</td>
            <td class="right nowrap"><?php echo e($money($cgstAmount)); ?></td>
            <td class="center nowrap"><?php echo e(rtrim(rtrim(number_format($sgstPercent, 2), '0'), '.')); ?>%</td>
            <td class="right nowrap"><?php echo e($money($sgstAmount)); ?></td>
          <?php else: ?>
            <td class="center nowrap"><?php echo e(rtrim(rtrim(number_format($taxPercent, 2), '0'), '.')); ?>%</td>
            <td class="right nowrap"><?php echo e($money($taxAmount)); ?></td>
          <?php endif; ?>

          <td class="right nowrap"><?php echo e($money($lineTotal)); ?></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr>
          <td class="center">1</td>
          <td></td>
          <td></td>
          <?php if($showLeadTime): ?><td></td><?php endif; ?>
          <?php if($showReferenceMrp): ?><td></td><?php endif; ?>
          <td></td>
          <?php if($showDiscount): ?>
            <td></td>
          <?php endif; ?>
          <td></td>
          <td></td>
          <?php if($isIntraState): ?>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
          <?php else: ?>
            <td></td>
            <td></td>
          <?php endif; ?>
          <td></td>
        </tr>
      <?php endif; ?>

      <?php $__currentLoopData = $additionalChargeRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $charge): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr class="additional-charge-row">
          <td></td>
          <td class="item-desc"><strong><?php echo e($charge['label']); ?></strong></td>
          <td></td>
          <?php if($showLeadTime): ?><td></td><?php endif; ?>
          <td></td>
          <?php if($showReferenceMrp): ?><td></td><?php endif; ?>
          <td></td>
          <?php if($showDiscount): ?><td></td><?php endif; ?>
          <td></td>
          <?php if($isIntraState): ?>
            <td></td><td></td><td></td><td></td>
          <?php else: ?>
            <td></td><td></td>
          <?php endif; ?>
          <td class="right nowrap"><?php echo e(number_format($charge['amount'], 2)); ?></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    </tbody>
  </table>

  <table>
    <tr>
      <td style="width:55%; padding:0;">
        <table class="no-border">
          <tr>
            <td style="border-bottom:1px solid #000 !important; padding:6px;">
              <div class="bold">Total Amount (in words)</div>
              <div style="margin-top:4px;"><?php echo e($amountWords); ?></div>
            </td>
          </tr>
          <tr>
            <td style="padding:6px;">
              <table class="no-border">
                <tr>
                  <td style="width:68%; vertical-align:top;">
                    <div class="bold" style="margin-bottom:6px;">Bank Details</div>
                    <div class="small">
                      <strong>Name:</strong> <?php echo e($invoice->bank_account_name ?: $companyName); ?><br>
                      <strong>Account No:</strong> <?php echo e($invoice->bank_account_no ?: '-'); ?><br>
                      <strong>IFSC Code:</strong> <?php echo e($invoice->bank_ifsc ?: '-'); ?><br>
                      <strong>Bank:</strong> <?php echo e($invoice->bank_name ?: '-'); ?><br>
                      <?php if(!empty($invoice->upi_id)): ?>
                        <strong>UPI ID:</strong> <?php echo e($invoice->upi_id); ?>

                      <?php endif; ?>
                    </div>
                  </td>
                  <td style="width:32%; text-align:center; vertical-align:top;">
                    <?php if(file_exists($qrPath)): ?>
                      <img src="<?php echo e(asset('assets/img/upi_qr.png')); ?>" alt="UPI QR" class="qr"><br>
                    <?php endif; ?>
                    <div class="small bold" style="margin-top:4px;">UPI QR Code</div>
                  </td>
                </tr>
              </table>
            </td>
          </tr>
        </table>
      </td>

      <td style="width:45%; padding:0;">
        <table class="summary-table">
          <tr>
            <td class="right bold" style="width:70%;">TOTAL PRODUCT AMOUNT</td>
            <td class="right bold"><?php echo e($money($subtotal)); ?></td>
          </tr>
          <?php if($showDiscount): ?>
            <tr>
              <td class="right bold">TOTAL DISCOUNT AMOUNT</td>
              <td class="right bold"><?php echo e($money($productDiscount)); ?></td>
            </tr>
          <?php endif; ?>
          <?php if($cashDiscount > 0): ?><tr><td class="right">Cash Discount</td><td class="right">-<?php echo e($money($cashDiscount)); ?></td></tr><?php endif; ?>
          <tr>
            <td class="right bold" style="width:70%;">TAXABLE AMOUNT</td>
            <td class="right bold"><?php echo e($money($taxableGrand)); ?></td>
          </tr>
          <?php if($isIntraState): ?>
            <tr>
              <td class="right">CGST</td>
              <td class="right"><?php echo e($money($taxTotal / 2)); ?></td>
            </tr>
            <tr>
              <td class="right">SGST</td>
              <td class="right"><?php echo e($money($taxTotal / 2)); ?></td>
            </tr>
          <?php else: ?>
            <tr>
              <td class="right">IGST</td>
              <td class="right"><?php echo e($money($taxTotal)); ?></td>
            </tr>
          <?php endif; ?>
          <tr>
            <td class="right">Rounding</td>
            <td class="right"><?php echo e($money($roundOff)); ?></td>
          </tr>
          <tr>
            <td class="right">Received Amount</td>
            <td class="right"><?php echo e($money($paidAmount)); ?></td>
          </tr>
          <tr>
            <td class="right">Balance Amount</td>
            <td class="right"><?php echo e($money($balanceAmount)); ?></td>
          </tr>
          <tr>
            <td colspan="2" class="summary-total">TOTAL : <?php echo e($currencySymbol); ?> <?php echo e($money($grandTotal)); ?></td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="tax-box">
    <tr class="tax-head">
      <th style="width:20%;">HSN/SAC</th>
      <th style="width:21%;">Taxable Value</th>
      <?php if($isIntraState): ?>
        <th colspan="2" style="width:18%;">CGST</th>
        <th colspan="2" style="width:18%;">SGST</th>
      <?php else: ?>
        <th colspan="2" style="width:18%;">IGST</th>
      <?php endif; ?>
      <th style="width:15%;">Total Tax Amount</th>
    </tr>
    <tr class="tax-head">
      <th></th>
      <th></th>
      <?php if($isIntraState): ?>
        <th>Rate</th>
        <th>Amount</th>
        <th>Rate</th>
        <th>Amount</th>
      <?php else: ?>
        <th>Rate</th>
        <th>Amount</th>
      <?php endif; ?>
      <th></th>
    </tr>

    <?php $__currentLoopData = $taxRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <tr>
        <td class="right"><?php echo e($row['hsn']); ?></td>
        <td class="right"><?php echo e($money($row['taxable'])); ?></td>
        <?php if($isIntraState): ?>
          <td class="center"><?php echo e(rtrim(rtrim(number_format($row['rate'] / 2, 2), '0'), '.')); ?>%</td>
          <td class="right"><?php echo e($money($row['tax_amount'] / 2)); ?></td>
          <td class="center"><?php echo e(rtrim(rtrim(number_format($row['rate'] / 2, 2), '0'), '.')); ?>%</td>
          <td class="right"><?php echo e($money($row['tax_amount'] / 2)); ?></td>
        <?php else: ?>
          <td class="center"><?php echo e(rtrim(rtrim(number_format($row['rate'], 2), '0'), '.')); ?>%</td>
          <td class="right"><?php echo e($money($row['tax_amount'])); ?></td>
        <?php endif; ?>
        <td class="right bold"><?php echo e($money($row['tax_amount'])); ?></td>
      </tr>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <tr>
      <td class="right bold">Total</td>
      <td class="right bold"><?php echo e($money($taxableGrand)); ?></td>
      <?php if($isIntraState): ?>
        <td></td>
        <td class="right bold"><?php echo e($money($taxAmountGrand / 2)); ?></td>
        <td></td>
        <td class="right bold"><?php echo e($money($taxAmountGrand / 2)); ?></td>
      <?php else: ?>
        <td></td>
        <td class="right bold"><?php echo e($money($taxAmountGrand)); ?></td>
      <?php endif; ?>
      <td class="right bold"><?php echo e($money($taxAmountGrand)); ?></td>
    </tr>
  </table>

  <table>
    <tr>
      <td style="width:65%;">
        <div class="bold" style="margin-bottom:6px;">Terms and Conditions</div>
        <div class="terms-list">
          <?php echo nl2br(e($invoice->terms ?? '')); ?>

        </div>
      </td>
      <td style="width:35%; text-align:center; vertical-align:bottom;">
        <?php if(file_exists($signaturePath)): ?>
          <img src="<?php echo e(asset('assets/img/s_admin_sign.png')); ?>" alt="Signature" class="sign"><br>
        <?php endif; ?>
        <div class="small" style="margin-top:4px;">Authorized Signature</div>
      </td>
    </tr>
  </table>

  <table>
    <tr>
      <td class="thank-you">Thank you for your purchase! We appreciate your business.</td>
    </tr>
  </table>



  <?php echo $__env->make('documents.partials.final-terms', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

  
</body>

</html>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/documents/invoice/print.blade.php ENDPATH**/ ?>