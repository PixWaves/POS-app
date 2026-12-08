<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Quotation Print</title>
  <style>
    @page {
      margin: 12mm 10mm 12mm 10mm;
    }

    body {
      font-family: DejaVu Sans, sans-serif;
      font-size: 12px;
      color: #111;
      margin: 0;
      padding: 0;
    }

    .doc-wrap {
      width: 100%;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      border: 1px solid #7f7f7f;
      padding: 6px 7px;
      vertical-align: top;
    }

    .no-border {
      border: none !important;
    }

    .text-center {
      text-align: center;
    }

    .text-right {
      text-align: right;
    }

    .text-bold {
      font-weight: 700;
    }

    .title {
      font-size: 30px;
      font-weight: 700;
      text-align: right;
      letter-spacing: 0.5px;
    }

    .company-name {
      font-size: 20px;
      font-weight: 700;
      line-height: 1.15;
      margin-bottom: 4px;
    }

    .small {
      font-size: 11px;
      line-height: 1.45;
    }

    .section-head {
      background: #f3f3f3;
      font-weight: 700;
    }

    .logo {
      width: 145px;
      max-height: 120px;
      object-fit: contain;
    }

    .signature {
      max-width: 180px;
      max-height: 70px;
      object-fit: contain;
      margin-bottom: 6px;
    }

    .item-desc {
      line-height: 1.4;
    }

    .amount-box {
      font-size: 18px;
      font-weight: 700;
      text-align: center;
      padding: 14px 8px;
    }

    .thanks {
      text-align: center;
      font-size: 18px;
      font-weight: 500;
      padding: 14px 10px;
    }

    .meta-table td {
      border: none !important;
      padding: 3px 4px;
    }

    .totals-table td {
      border: none !important;
      padding: 4px 6px;
    }

    .sign-box {
      text-align: center;
      vertical-align: middle;
      padding-top: 16px;
      padding-bottom: 16px;
    }

    .min-h-90 {
      min-height: 90px;
    }
  </style>
</head>

<body onload="window.print()">
  @php

    $logoPath = public_path('assets/img/nextgen_pro.png');
    $signaturePath = public_path('assets/img/s_admin_sign.png');
    $currencySymbol = optional($quotation->business)->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => \App\Support\MoneyFormat::display($value);

    $companyName = $quotation->company_name ?: 'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED';
    $companyAddress =
        $quotation->company_address ?: 'No:8/88, Valluvar Street, Pallavaram, Chennai - 600043, Tamil Nadu, India';
    $companyGstin = $quotation->company_gstin ?: '33AALCN3025E1ZU';
    $companyPhone = $quotation->company_phone ?: '+91 9514146868';
    $companyEmail = $quotation->company_email ?: 'sale@nextgenprokitchensolutions.com';
    $companyWebsite = $quotation->company_website ?: 'www.nextgenprokitchensolutions.com';

    $docNo = $quotation->quotation_no ?: '-';
    $docDate = $quotation->quotation_date ? \Carbon\Carbon::parse($quotation->quotation_date)->format('d/m/Y') : '-';

    $validityText = '-';
    if (!empty($quotation->expiry_date) && !empty($quotation->quotation_date)) {
        $days = \Carbon\Carbon::parse($quotation->quotation_date)->diffInDays(
            \Carbon\Carbon::parse($quotation->expiry_date),
            false,
        );
        $validityText = $days . ' Days';
    } elseif (!empty($quotation->validity_text)) {
        $validityText = $quotation->validity_text;
    } else {
        $validityText = '15 Days';
    }

    $placeOfSupply = $quotation->place_of_supply ?: 'Tamil Nadu (33)';
    $salesPerson = $quotation->sales_person ?: '-';

    $billToName = $quotation->customer_name ?: '-';
    $billToAddress = $quotation->billing_address ?: '-';
    $shipToName = $quotation->shipping_name ?: ($quotation->customer_name ?: '-');
    $shipToAddress = $quotation->shipping_address ?: ($quotation->billing_address ?: '-');
    $customerPhone = $quotation->customer_phone ?: '-';
    $customerGstin = $quotation->customer_gstin ?: '-';

    $subtotal = (float) ($quotation->subtotal ?? 0);
    $discount = (float) ($quotation->discount_total ?? 0);
    $taxTotal = (float) ($quotation->tax_total ?? 0);
    $roundOff = (float) ($quotation->round_off ?? 0);
    $grandTotal = (float) ($quotation->grand_total ?? 0);
    $taxableTotal = (float) collect($quotation->items)->sum(fn ($item) => (float) ($item->taxable_value ?? 0));

    $isIntraState = strtoupper(trim((string) ($quotation->tax_label ?? 'IGST'))) !== 'IGST';
    $cgst = $isIntraState ? $taxTotal / 2 : 0;
    $sgst = $isIntraState ? $taxTotal / 2 : 0;

    $bankName = $quotation->bank_name ?: '-';
    $accountName = $quotation->bank_account_name ?: '-';
    $accountNo = $quotation->bank_account_no ?: '-';
    $ifsc = $quotation->bank_ifsc ?: '-';

    $amountWords = $quotation->amount_in_words ?: '-';
  @endphp

  <div class="doc-wrap">
    <table>
      <tr>
        <td style="width: 18%;" class="text-center">
          @if (file_exists($logoPath))
            <img src="{{ asset('assets/img/nextgen_pro.png') }}" alt="Company Logo" class="logo">
          @endif
        </td>
        <td style="width: 54%;">
          <div class="company-name">{{ $companyName }}</div>
          <div class="small">
            {{ $companyAddress }}<br>
            GSTIN : {{ $companyGstin }}<br>
            Phone : {{ $companyPhone }}<br>
            Email : {{ $companyEmail }}
          </div>
        </td>
        <td style="width: 28%;" class="title" align="center"><br><br>
          QUOTATION
        </td>
      </tr>

      <tr>
        <td colspan="2" style="padding: 0;">
          <table class="meta-table">
            <tr>
              <td style="width: 42%;">Quotation Number</td>
              <td style="width: 58%;" class="text-bold">: {{ $docNo }}</td>
            </tr>
            <tr>
              <td>Date</td>
              <td class="text-bold">: {{ $docDate }}</td>
            </tr>
            <tr>
              <td>Quotation Validity</td>
              <td class="text-bold">: {{ $validityText }}</td>
            </tr>
            <tr>
              <td>Payment Mode</td>
              <td class="text-bold">: {{ $quotation->payment_mode ?: '-' }}</td>
            </tr>
            @if (strtoupper((string) $quotation->payment_mode) === 'CREDIT')
              <tr>
                <td>Credit Period</td>
                <td class="text-bold">: {{ (int) $quotation->credit_period_days }} days</td>
              </tr>
            @endif
          </table>
        </td>
        <td style="padding: 0;">
          <table class="meta-table">
            <tr>
              <td style="width: 48%;">Place Of Supply</td>
              <td class="text-bold">: {{ $placeOfSupply }}</td>
            </tr>
            <tr>
              <td>Sales Person</td>
              <td class="text-bold">: Sangeetha</td>
            </tr>
          </table>
        </td>
      </tr>

      <tr>
        <td colspan="2" class="section-head">BILL TO</td>
        <td class="section-head">SHIP TO</td>
      </tr>

      <tr>
        <td colspan="2">
          <div class="text-bold" style="margin-bottom: 5px;">{{ $billToName }}</div>
          <div class="small">{!! nl2br(e($billToAddress)) !!}</div>
          <div class="small" style="margin-top: 8px;">GSTIN : {{ $customerGstin }}</div>
          <div class="small">Phone : {{ $customerPhone }}</div>
        </td>
        <td>
          <div class="text-bold" style="margin-bottom: 5px;">{{ $shipToName }}</div>
          <div class="small">{!! nl2br(e($shipToAddress)) !!}</div>
          <div class="small" style="margin-top: 8px;">GSTIN : {{ $customerGstin }}</div>
          <div class="small">Phone : {{ $customerPhone }}</div>
        </td>
      </tr>
    </table>

    <table style="margin-top: -1px;">
      <thead>
        <tr class="section-head text-center">
          <th style="width: 5%;">#</th>
          <th style="width: 32%;">ITEM & DESCRIPTION</th>
          <th style="width: 10%;">MODEL NUMBER</th>
          <th style="width: 8%;">HSN/SAC</th>
          <th style="width: 7%;">QTY</th>
          <th style="width: 9%;">Unit Price</th>
          <th style="width: 9%;">TAXABLE VALUE</th> <!-- NEW -->
          <th style="width: 6%;">GST</th>

          <th style="width: 8%;">Amount</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($quotation->items as $index => $item)
          @php
            $product = $item->product ?? null;

            $itemName = $item->item_name ?: $product->name ?? '-';
            $modelNumber = $item->model_number ?: $product->model_no ?? '-';
            $hsnCode = $item->hsn_code ?: $product->hsn_sac_code ?? '-';

            $qty = (float) ($item->qty ?? 0);

            // RATE FALLBACK LOGIC
            $rateRaw = $item->rate;
            if ($rateRaw === null || $rateRaw === '' || (float) $rateRaw == 0) {
                $rateRaw = $item->unit_price;
            }
            if ($rateRaw === null || $rateRaw === '' || (float) $rateRaw == 0) {
                $rateRaw = $product->sales_price ?? ($product->price ?? 0);
            }
            $rate = (float) $rateRaw;

            // ✅ DISCOUNT (FIXED + % SUPPORT)
            $discountAmount = (float) ($item->discount_amount ?? 0);

            if ($discountAmount == 0 && !empty($item->discount_percent)) {
                $discountAmount = $qty * $rate * ((float) $item->discount_percent / 100);
            }

            $discountAmount = round($discountAmount, 2);

            $taxPercent = $item->tax_percent;
            if ($taxPercent === null || $taxPercent === '' || (float) $taxPercent == 0) {
                $taxPercent = $product->tax_percent ?? ($product->tax ?? 0);
            }
            $taxPercent = (float) $taxPercent;

            $netAmount = max($qty * $rate - $discountAmount, 0);
            $productType = strtolower((string) ($item->product_type ?: ($product?->invoice_group ?: 'professional')));
            $fallbackTaxable = $productType === 'domestic' && $taxPercent > 0
                ? round($netAmount * 100 / (100 + $taxPercent), 2)
                : round($netAmount, 2);
            $fallbackTax = $productType === 'domestic'
                ? round($netAmount - $fallbackTaxable, 2)
                : round($fallbackTaxable * $taxPercent / 100, 2);
            $taxAmount = (float) ($item->tax_amount ?? $fallbackTax);
            $taxableValue = (float) ($item->taxable_value ?? $fallbackTaxable);
            $lineTotal = (float) ($item->line_total ?? ($productType === 'domestic' ? $netAmount : $fallbackTaxable + $fallbackTax));

          @endphp

          <tr>
            <td class="text-center">{{ $index + 1 }}</td>

            <td class="item-desc">
              <div>{{ $itemName }}</div>
              <div class="small">{{ ucfirst($item->product_type ?: 'professional') }} · {{ \App\Services\ProductPriceService::TYPES[$item->price_type ?? ''] ?? ($item->price_type ?: '-') }}</div>
            </td>

            <td class="text-center">{{ $modelNumber }}</td>
            <td class="text-center">{{ $hsnCode }}</td>

            <td class="text-center">{{ number_format($qty, 2) }}</td>
            <td class="text-right">{{ $money($rate) }}</td>

            <!-- ✅ TAXABLE VALUE FIXED -->
            <td class="text-right">{{ $money($taxableValue) }}</td>

            <td class="text-center">{{ number_format($taxPercent, 0) }}%</td>

            <!-- ✅ FINAL AMOUNT -->
            <td class="text-right">{{ $money($lineTotal) }}</td>
          </tr>
        @endforeach

        <tr>
          <td colspan="4" rowspan="2">
            <div class="text-bold" style="margin-bottom: 6px;">Total Amount (in words)</div>
            <div style="margin-bottom: 12px;">{{ $amountWords }}</div>

            <div class="text-bold" style="margin-bottom: 6px;">Bank Details</div>
            <div>Name: {{ $accountName }}</div>
            <div>Account No: {{ $accountNo }}</div>
            <div>IFSC Code: {{ $ifsc }}</div>
            <div>Bank: {{ $bankName }}</div>
          </td>

          <td colspan="5" style="padding: 0;">
            <table class="totals-table">
              <tr>
                <td class="text-right text-bold" style="width: 70%;">Sub Total</td>
                <td class="text-right text-bold" style="width: 30%;">{{ $money($subtotal) }}</td>
              </tr>
              @if ($discount > 0)
                <tr><td class="text-right">Discount</td><td class="text-right">-{{ $money($discount) }}</td></tr>
              @endif
              <tr><td class="text-right">Taxable Amount</td><td class="text-right">{{ $money($taxableTotal) }}</td></tr>
              @if ($isIntraState)
                <tr><td class="text-right">CGST</td><td class="text-right">{{ $money($cgst) }}</td></tr>
                <tr><td class="text-right">SGST</td><td class="text-right">{{ $money($sgst) }}</td></tr>
              @else
                <tr><td class="text-right">IGST</td><td class="text-right">{{ $money($taxTotal) }}</td></tr>
              @endif
              <tr>
                <td class="text-right">Rounding</td>
                <td class="text-right">{{ $money($roundOff) }}</td>
              </tr>
              <tr>
                <td class="text-right text-bold">TOTAL:</td>
                <td class="text-right text-bold">{{ $currencySymbol }} {{ $money($grandTotal) }}</td>
              </tr>
            </table>
          </td>
        </tr>

        <tr>
          <td colspan="5" class="amount-box">
            TOTAL : {{ $currencySymbol }} {{ $money($grandTotal) }}
          </td>
        </tr>

        <tr>
          <td colspan="4" class="min-h-90">
            <div class="text-bold" style="margin-bottom: 6px;">Terms and Conditions</div>
            @if (!empty($quotation->terms))
              <div>{!! nl2br(e($quotation->terms)) !!}</div>
            @else
              <div>❖ No warranty applicable for these product.</div>
              <div>❖ Goods once sold will not be accepted for return or exchange.</div>
              <div>❖ Transportation charges shall be borne by the customer (To-Pay basis)..</div>
              <div>❖ Any physical damage is not covered under warranty.</div>
            @endif
          </td>
          <td colspan="5" class="sign-box">
            @if (file_exists($signaturePath))
              <img src="{{ asset('assets/img/s_admin_sign.png') }}" alt="Company Logo" class="logo"><br>
            @endif
            <div>Authorized Signature</div>
          </td>
        </tr>

        <tr>
          <td style="width: 18%;" colspan="9" class="thanks">
            Thank you for your business — we truly appreciate your trust.
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</body>

</html>
