<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Proforma Invoice</title>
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
    .summary-table td,
    .tax-box th,
    .tax-box td {
      font-size: 10px;
    }

    .items-head th {
      text-align: center;
      vertical-align: middle;
    }

    .item-desc {
      line-height: 1.45;
    }

    .summary-table td {
      padding: 4px 6px;
    }

    .summary-total {
      font-size: 18px;
      font-weight: 700;
      text-align: center;
      padding: 10px 8px !important;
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
    }

    .thank-you {
      text-align: center;
      font-size: 14px;
      padding: 10px 8px;
      font-weight: 500;
    }

    .mt-8 {
      margin-top: 8px;
    }
  </style>
</head>

<body>
  <?php
    $branchLogoPath = $proformaInvoice->branch?->logo_path ? storage_path('app/public/' . $proformaInvoice->branch->logo_path) : null;
    $logoPath = $branchLogoPath && file_exists($branchLogoPath)
        ? $branchLogoPath
        : public_path('assets/img/nextgen_pro.png');
    $signaturePath = public_path('assets/img/s_admin_sign.png');
    $upiQrPath = public_path('assets/img/upi_qr.png');
    $currencySymbol = optional($proformaInvoice->business)->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => \App\Support\MoneyFormat::display($value);

    $companyName =
        $proformaInvoice->company_name ?:
        optional($proformaInvoice->business)->name ?:
        'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED';
    $companyAddress = $proformaInvoice->branch?->address ?: ($proformaInvoice->company_address ?: '# 8/88, VALLUVAR STREET, PALLAVARAM, CHENNAI - 600 043');
    $companyGstin = $proformaInvoice->branch?->gstin ?: ($proformaInvoice->company_gstin ?: '33AALCN3025E1ZU');
    $companyPhone = $proformaInvoice->branch?->phone ?: ($proformaInvoice->company_phone ?: '+91 95 14 14 68 68');
    $companyEmail = $proformaInvoice->branch?->email ?: ($proformaInvoice->company_email ?: 'sales@ngpks.com');
    $companyWebsite = 'www.ngpks.com';

    $docNo = $proformaInvoice->document_no ?: '-';
    $docDate = $proformaInvoice->document_date
        ? \Carbon\Carbon::parse($proformaInvoice->document_date)->format('d/m/Y')
        : '-';

    $validity = '7 Days';
    if (!empty($proformaInvoice->expiry_date) && !empty($proformaInvoice->document_date)) {
        $days = \Carbon\Carbon::parse($proformaInvoice->document_date)->diffInDays(
            \Carbon\Carbon::parse($proformaInvoice->expiry_date),
        );
        $validity = $days . ' Days';
    }

    $placeOfSupply = $proformaInvoice->customer_state ?: '-';
    $salesPerson = $proformaInvoice->marketingPerson?->name ?: ($proformaInvoice->marketing_person_name ?: '-');
    $subtotal = (float) ($proformaInvoice->subtotal ?? 0);
    $discountTotal = (float) ($proformaInvoice->discount_total ?? 0);
    $taxTotal = (float) ($proformaInvoice->tax_total ?? 0);
    $courierCharge = (float) ($proformaInvoice->courier_charge ?? 0);
    $installationCharge = (float) ($proformaInvoice->installation_charge ?? 0);
    $transportCharge = (float) ($proformaInvoice->transport_charge ?? 0);
    $freightCharge = (float) ($proformaInvoice->freight_charge ?? 0);
    $packingCharge = (float) ($proformaInvoice->packing_charge ?? 0);
    $woodenPackingCharge = (float) ($proformaInvoice->wooden_packing_charge ?? 0);
    $cashDiscount = (float) ($proformaInvoice->cash_discount ?? 0);
    $productDiscount = max(0, $discountTotal);
    $roundOff = (float) ($proformaInvoice->round_off ?? 0);
    $grandTotal = (float) ($proformaInvoice->grand_total ?? 0);
    $receivedAmount = (float) ($proformaInvoice->paid_amount ?? 0);
    $balanceAmount = max($grandTotal - $receivedAmount, 0);
    $amountWords = $proformaInvoice->amount_in_words ?: '-';

    $normalizedTaxLabel = strtoupper(trim((string) ($proformaInvoice->tax_label ?? '')));
    $custState = strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($proformaInvoice->customer_state ?? ''))));
    $stateIsTamilNadu = $custState === 'TN' || $custState === 'TAMILNADU' || str_contains($custState, 'TAMIL NADU');
    $singleTaxLabel = $stateIsTamilNadu || in_array($normalizedTaxLabel, ['GST', 'CGST/SGST'], true) ? 'GST' : 'IGST';
    $isSplitTax = false;

    $items = $proformaInvoice->items ?? collect();
    $isTradeCustomer = (int) ($proformaInvoice->dealer_id ?? 0) > 0
        || in_array(strtolower((string) ($proformaInvoice->dealer?->party_type ?? '')), ['dealer', 'reseller'], true);
    $isDomestic = $items->isNotEmpty() && $items->every(
        fn ($item) => strtolower((string) ($item->product_type ?: ($item->product?->invoice_group ?: 'professional'))) === 'domestic'
    );
    $displayPricing = $items->map(fn ($item) => \App\Support\InvoiceItemDisplay::pricing($item, false));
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
    $documentLeadTime = $formatLeadTime($proformaInvoice->lead_time ?? '');
    $showLeadTime = $documentLeadTime !== '' || $items->contains(
        fn ($item) => trim((string) ($item->lead_time ?? '')) !== '',
    );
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
        $pricing = \App\Support\InvoiceItemDisplay::pricing($item, false);
        $qty = $pricing['qty'];
        $rate = $pricing['unit_price'];
        $discountAmount = $pricing['discount_amount'];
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
          <img src="<?php echo e($logoPath); ?>" alt="Company Logo" class="logo">
        <?php endif; ?>
      </td>

      <td style="width:47%; vertical-align:top;">
        <div class="company-name"><?php echo e($companyName); ?></div>
        <div class="small" style="margin-top:6px;">
          <?php echo e($companyAddress); ?><br>
          GSTIN : <?php echo e($companyGstin); ?><br>
          Phone : <?php echo e($companyPhone); ?><br>
          Email : <?php echo e($companyEmail); ?><br>
          Website : <?php echo e($companyWebsite); ?>

        </div>
      </td>

      <td style="width:35%; padding:0; vertical-align:top;">
        <div class="title-box" style="border-bottom:1px solid #000; padding:10px 6px;">PROFORMA INVOICE</div>
        <div class="small" style="padding:8px 10px; line-height:1.7;">
          <div>Date : <strong><?php echo e($docDate); ?></strong></div>
          <div>Proforma Number : <strong><?php echo e($docNo); ?></strong></div>
          <div>Validity : <strong><?php echo e($validity); ?></strong></div>
          <div>Place Of Supply : <strong><?php echo e($placeOfSupply); ?></strong></div>
          <div>Sales Person : <strong><?php echo e($salesPerson); ?></strong></div>
          <div>Payment Type : <strong><?php echo e(ucfirst($proformaInvoice->payment_type ?: '-')); ?></strong></div>
          <?php if(strtoupper((string) $proformaInvoice->payment_mode) === 'CREDIT'): ?>
            <div>Credit Period : <strong><?php echo e((int) $proformaInvoice->credit_period_days); ?> days</strong></div>
          <?php endif; ?>
          <?php if($documentLeadTime !== ''): ?><div>Lead Time : <strong><?php echo e($documentLeadTime); ?></strong></div><?php endif; ?>
        </div>
      </td>
    </tr>
  </table>

  <table class="mt-8">
    <tr class="head">
      <td style="width:50%;">BILL TO</td>
      <td style="width:50%;">SHIP TO</td>
    </tr>
    <tr>
      <td>
        <strong><?php echo e($proformaInvoice->customer_name ?: '-'); ?></strong><br>
        <?php echo nl2br(e($proformaInvoice->billing_address ?: '-')); ?><br>
        <span class="small">
          GSTIN : <?php echo e($proformaInvoice->customer_gstin ?: '-'); ?>

          &nbsp;&nbsp;&nbsp;
          Phone : <?php echo e($proformaInvoice->customer_phone ?: '-'); ?>

        </span>
      </td>
      <td>
        <strong><?php echo e($proformaInvoice->shipping_name ?: $proformaInvoice->customer_name ?: '-'); ?></strong><br>
        <?php echo nl2br(e($proformaInvoice->shipping_address ?: $proformaInvoice->billing_address ?: '-')); ?><br>
        <span class="small">
          GSTIN : <?php echo e($proformaInvoice->customer_gstin ?: '-'); ?>

          &nbsp;&nbsp;&nbsp;
          Phone : <?php echo e($proformaInvoice->customer_phone ?: '-'); ?>

        </span>
      </td>
    </tr>
  </table>

  <table class="mt-8">
    <tr class="head">
      <td style="width:50%;">DISPATCH FROM</td>
      <td style="width:50%;">DISPATCH TO</td>
    </tr>
    <tr>
      <td>
        <?php if(filled($proformaInvoice->dispatch_from_address)): ?>
          <?php echo nl2br(e($proformaInvoice->dispatch_from_address)); ?>

        <?php else: ?>
          <strong><?php echo e($companyName); ?></strong><br>
          <?php echo nl2br(e($companyAddress)); ?>

        <?php endif; ?>
      </td>
      <td>
        <strong><?php echo e($proformaInvoice->shipping_name ?: $proformaInvoice->customer_name ?: '-'); ?></strong><br>
        <?php echo nl2br(e($proformaInvoice->dispatch_address ?: $proformaInvoice->shipping_address ?: $proformaInvoice->billing_address ?: '-')); ?>

      </td>
    </tr>
  </table>

  <table class="items-table mt-8">
    <thead>
      <?php if($isSplitTax): ?>
        <tr class="items-head">
          <th rowspan="2" style="width:4%;">#</th>
          <th rowspan="2" style="width:17%;">ITEM &amp; DESCRIPTION</th>
          <th rowspan="2" style="width:9%;">MODEL<br>NUMBER</th>
          <th rowspan="2" style="width:9%;">HSN/SAC</th>
          <?php if($showLeadTime): ?><th rowspan="2" style="width:11%;">LEAD TIME</th><?php endif; ?>
          <th rowspan="2" style="width:6%;">Qty</th>
          <?php if($showReferenceMrp): ?><th rowspan="2" style="width:8%;">MRP</th><?php endif; ?>
          <th rowspan="2" style="width:9%;"><?php echo e($priceHeading); ?></th>
          <?php if($showDiscount): ?>
            <th rowspan="2" style="width:9%;">Discount Amount</th>
          <?php endif; ?>
          <th rowspan="2" style="width:9%;">Taxable</th>
          <th colspan="2" style="width:10%;">CGST</th>
          <th colspan="2" style="width:10%;">SGST</th>
          <th rowspan="2" style="width:9%;">Amount</th>
        </tr>
        <tr class="items-head">
          <th>%</th>
          <th>Amt</th>
          <th>%</th>
          <th>Amt</th>
        </tr>
      <?php else: ?>
        <tr class="items-head">
          <th rowspan="2" style="width:4%;">#</th>
          <th rowspan="2" style="width:19%;">ITEM &amp; DESCRIPTION</th>
          <th rowspan="2" style="width:9%;">MODEL<br>NUMBER</th>
          <th rowspan="2" style="width:9%;">HSN/SAC</th>
          <?php if($showLeadTime): ?><th rowspan="2" style="width:12%;">LEAD TIME</th><?php endif; ?>
          <th rowspan="2" style="width:6%;">Qty</th>
          <?php if($showReferenceMrp): ?><th rowspan="2" style="width:8%;">MRP</th><?php endif; ?>
          <th rowspan="2" style="width:9%;"><?php echo e($priceHeading); ?></th>
          <?php if($showDiscount): ?>
            <th rowspan="2" style="width:10%;">Discount Amount</th>
          <?php endif; ?>
          <th rowspan="2" style="width:10%;">Taxable</th>
          <th colspan="2" style="width:10%;"><?php echo e($singleTaxLabel); ?></th>
          <th rowspan="2" style="width:9%;">Amount</th>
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
          $pricing = \App\Support\InvoiceItemDisplay::pricing($item, false);
          $qty = $pricing['qty'];
          $rate = $pricing['unit_price'];
          $discountAmount = $pricing['discount_amount'];
          $perUnitDiscount = $pricing['discount_per_unit'];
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
          $qtyDisplay = floor($qty) == $qty ? number_format($qty, 0) : number_format($qty, 2);

          $cgstPercent = $isSplitTax ? $taxPercent / 2 : 0;
          $sgstPercent = $isSplitTax ? $taxPercent / 2 : 0;
          $cgstAmount = $isSplitTax ? $taxAmount / 2 : 0;
          $sgstAmount = $isSplitTax ? $taxAmount / 2 : 0;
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
          <td class="center"><?php echo e($item->hsn_code ?: '-'); ?></td>
          <?php if($showLeadTime): ?><td class="center"><?php echo e($formatLeadTime($item->lead_time ?? '') ?: '-'); ?></td><?php endif; ?>
          <td class="center nowrap"><?php echo e($qtyDisplay); ?></td>
          <?php if($showReferenceMrp): ?><td class="right nowrap"><?php echo e($money($mrpDisplay)); ?></td><?php endif; ?>
          <td class="right nowrap"><?php echo e($money($displayRate)); ?></td>
          <?php if($showDiscount): ?>
            <td class="right nowrap"><?php echo e($money($discountAmount)); ?></td>
          <?php endif; ?>
          <td class="right nowrap"><?php echo e($money($taxable)); ?></td>

          <?php if($isSplitTax): ?>
            <td class="center nowrap"><?php echo e(rtrim(rtrim(number_format($cgstPercent, 2), '0'), '.')); ?>%</td>
            <td class="right nowrap"><?php echo e(number_format($cgstAmount, 2)); ?></td>
            <td class="center nowrap"><?php echo e(rtrim(rtrim(number_format($sgstPercent, 2), '0'), '.')); ?>%</td>
            <td class="right nowrap"><?php echo e(number_format($sgstAmount, 2)); ?></td>
          <?php else: ?>
            <td class="center nowrap"><?php echo e(rtrim(rtrim(number_format($taxPercent, 2), '0'), '.')); ?>%</td>
            <td class="right nowrap"><?php echo e($money($taxAmount)); ?></td>
          <?php endif; ?>

          <td class="right nowrap"><?php echo e($money($lineTotal)); ?></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <tr>
          <td colspan="<?php echo e(($isSplitTax ? 13 : 11) - ($showLeadTime ? 0 : 1) - ($showDiscount ? 0 : 1) + 1 + ($showReferenceMrp ? 1 : 0)); ?>" class="center">No items found</td>
        </tr>
      <?php endif; ?>

      <?php $__currentLoopData = $additionalChargeRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $charge): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <tr class="additional-charge-row">
          <td></td>
          <td class="item-desc"><strong><?php echo e($charge['label']); ?></strong></td>
          <td></td>
          <td></td>
          <?php if($showLeadTime): ?><td></td><?php endif; ?>
          <td></td>
          <?php if($showReferenceMrp): ?><td></td><?php endif; ?>
          <td></td>
          <?php if($showDiscount): ?><td></td><?php endif; ?>
          <td></td>
          <?php if($isSplitTax): ?>
            <td></td><td></td><td></td><td></td>
          <?php else: ?>
            <td></td><td></td>
          <?php endif; ?>
          <td class="right nowrap"><?php echo e(number_format($charge['amount'], 2)); ?></td>
        </tr>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    </tbody>
  </table>

  <table class="mt-8">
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
                      <strong>Name:</strong> <?php echo e($proformaInvoice->bank_account_name ?: $companyName); ?><br>
                      <strong>Account No:</strong> <?php echo e($proformaInvoice->bank_account_no ?: '-'); ?><br>
                      <strong>IFSC Code:</strong> <?php echo e($proformaInvoice->bank_ifsc ?: '-'); ?><br>
                      <strong>Bank:</strong> <?php echo e($proformaInvoice->bank_name ?: '-'); ?>

                      <?php if(!empty($proformaInvoice->upi_id)): ?>
                        <br><strong>UPI ID:</strong> <?php echo e($proformaInvoice->upi_id); ?>

                      <?php endif; ?>
                    </div>
                  </td>
                  <td style="width:32%; text-align:center; vertical-align:top;">
                    <?php if(file_exists($upiQrPath)): ?>
                      <img src="<?php echo e($upiQrPath); ?>" alt="UPI QR" class="qr"><br>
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
          <?php if($showDiscount && $productDiscount > 0): ?>
            <tr>
              <td class="right bold">PRODUCT DISCOUNT AMOUNT</td>
              <td class="right bold"><?php echo e($money($productDiscount)); ?></td>
            </tr>
          <?php endif; ?>
          <?php if($cashDiscount > 0): ?><tr><td class="right">Cash Discount</td><td class="right">-<?php echo e($money($cashDiscount)); ?></td></tr><?php endif; ?>
          <tr>
            <td class="right bold" style="width:70%;">TAXABLE AMOUNT</td>
            <td class="right bold"><?php echo e($money($taxableGrand)); ?></td>
          </tr>
          <?php if($isSplitTax): ?>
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
              <td class="right"><?php echo e($singleTaxLabel); ?></td>
              <td class="right"><?php echo e($money($taxTotal)); ?></td>
            </tr>
          <?php endif; ?>
          <tr>
            <td class="right">Rounding</td>
            <td class="right"><?php echo e($money($roundOff)); ?></td>
          </tr>
          <tr><td class="right">Received Amount</td><td class="right"><?php echo e($money($receivedAmount)); ?></td></tr>
          <tr><td class="right">Balance Amount</td><td class="right"><?php echo e($money($balanceAmount)); ?></td></tr>
          <tr>
            <td colspan="2" class="summary-total">TOTAL : <?php echo e($currencySymbol); ?> <?php echo e($money($grandTotal)); ?></td>
          </tr>
        </table>
      </td>
    </tr>
  </table>



  <table class="mt-8">
    <tr>
      <td style="width:65%;">
        <div class="bold" style="margin-bottom:6px;">Terms and Conditions</div>
        <div class="terms-list">
          <?php echo nl2br(e($proformaInvoice->terms ?? '')); ?>

        </div>
      </td>
      <td style="width:35%; text-align:center; vertical-align:bottom;">
        <?php if(file_exists($signaturePath)): ?>
          <img src="<?php echo e($signaturePath); ?>" alt="Signature" class="sign"><br>
        <?php endif; ?>
        <div class="small" style="margin-top:4px;">Authorized Signature</div>
      </td>
    </tr>
  </table>

  <table class="mt-8">
    <tr>
      <td class="thank-you">Thank you for your purchase! We appreciate your business.</td>
    </tr>
  </table>

  <?php echo $__env->make('documents.partials.final-terms', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>

</html>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/documents/proforma/pdf.blade.php ENDPATH**/ ?>