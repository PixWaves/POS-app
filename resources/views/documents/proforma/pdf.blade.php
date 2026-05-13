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
  @php
    $logoPath = public_path('assets/img/nextgen_pro.png');
    $signaturePath = public_path('assets/img/s_admin_sign.png');
    $upiQrPath = public_path('assets/img/upi_qr.png');

    $companyName =
        $proformaInvoice->company_name ?:
        optional($proformaInvoice->business)->name ?:
        'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED';
    $companyAddress = $proformaInvoice->company_address ?: '# 8/88, VALLUVAR STREET, PALLAVARAM, CHENNAI - 600 043';
    $companyGstin = $proformaInvoice->company_gstin ?: '33AALCN3025E1ZU';
    $companyPhone = $proformaInvoice->company_phone ?: '+91 95 14 14 68 68';
    $companyEmail = $proformaInvoice->company_email ?: 'sales@ngpks.com';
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
    $salesPerson = optional($proformaInvoice->creator)->name ?: 'Business Admin';

    $discountTotal = (float) ($proformaInvoice->discount_total ?? 0);
    $taxTotal = (float) ($proformaInvoice->tax_total ?? 0);
    $roundOff = (float) ($proformaInvoice->round_off ?? 0);
    $grandTotal = (float) ($proformaInvoice->grand_total ?? 0);
    $amountWords = $proformaInvoice->amount_in_words ?: '-';

    $normalizedTaxLabel = strtoupper(trim((string) ($proformaInvoice->tax_label ?? '')));
    $custState = strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($proformaInvoice->customer_state ?? ''))));
    $stateIsTamilNadu = $custState === 'TN' || $custState === 'TAMILNADU' || str_contains($custState, 'TAMIL NADU');
    $singleTaxLabel = $stateIsTamilNadu || in_array($normalizedTaxLabel, ['GST', 'CGST/SGST'], true) ? 'GST' : 'IGST';
    $isSplitTax = false;

    $items = $proformaInvoice->items ?? collect();

    $taxRows = [];
    $taxableGrand = 0;
    $taxAmountGrand = 0;

    foreach ($items as $item) {
        $qty = (float) ($item->qty ?? 0);
        $rate = (float) ($item->rate ?? ($item->unit_price ?? 0));
        $discountAmount = (float) ($item->discount_amount ?? 0);
        $taxable =
            (float) (($item->taxable_value ?? null) !== null
                ? $item->taxable_value
                : max($qty * $rate - $discountAmount, 0));
        $taxPercent = (float) ($item->tax_percent ?? 0);
        $taxAmount = (float) ($item->tax_amount ?? 0);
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

    $defaultTerms =
        "- No warranty applicable for these products.\n- Goods once sold will not be accepted for return or exchange.\n- Transportation charges shall be borne by the customer (To-Pay basis).\n- Any physical damage is not covered under warranty.";
  @endphp

  <table>
    <tr>
      <td style="width:18%; text-align:center; vertical-align:middle;">
        @if (file_exists($logoPath))
          <img src="{{ $logoPath }}" alt="Company Logo" class="logo">
        @endif
      </td>

      <td style="width:47%; vertical-align:top;">
        <div class="company-name">{{ $companyName }}</div>
        <div class="small" style="margin-top:6px;">
          {{ $companyAddress }}<br>
          GSTIN : {{ $companyGstin }}<br>
          Phone : {{ $companyPhone }}<br>
          Email : {{ $companyEmail }}<br>
          Website : {{ $companyWebsite }}
        </div>
      </td>

      <td style="width:35%; padding:0; vertical-align:top;">
        <div class="title-box" style="border-bottom:1px solid #000; padding:10px 6px;">PROFORMA INVOICE</div>
        <div class="small" style="padding:8px 10px; line-height:1.7;">
          <div>Date : <strong>{{ $docDate }}</strong></div>
          <div>Proforma Number : <strong>{{ $docNo }}</strong></div>
          <div>Validity : <strong>{{ $validity }}</strong></div>
          <div>Place Of Supply : <strong>{{ $placeOfSupply }}</strong></div>
          <div>Sales Person : <strong>{{ $salesPerson }}</strong></div>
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
        <strong>{{ $proformaInvoice->customer_name ?: '-' }}</strong><br>
        {!! nl2br(e($proformaInvoice->billing_address ?: '-')) !!}<br>
        <span class="small">
          GSTIN : {{ $proformaInvoice->customer_gstin ?: '-' }}
          &nbsp;&nbsp;&nbsp;
          Phone : {{ $proformaInvoice->customer_phone ?: '-' }}
        </span>
      </td>
      <td>
        <strong>{{ $proformaInvoice->shipping_name ?: $proformaInvoice->customer_name ?: '-' }}</strong><br>
        {!! nl2br(e($proformaInvoice->shipping_address ?: $proformaInvoice->billing_address ?: '-')) !!}<br>
        <span class="small">
          GSTIN : {{ $proformaInvoice->customer_gstin ?: '-' }}
          &nbsp;&nbsp;&nbsp;
          Phone : {{ $proformaInvoice->customer_phone ?: '-' }}
        </span>
      </td>
    </tr>
  </table>

  <table class="items-table mt-8">
    <thead>
      @if ($isSplitTax)
        <tr class="items-head">
          <th rowspan="2" style="width:4%;">#</th>
          <th rowspan="2" style="width:24%;">ITEM &amp; DESCRIPTION / PER RATE</th>
          <th rowspan="2" style="width:9%;">MODEL<br>NUMBER</th>
          <th rowspan="2" style="width:9%;">HSN/SAC</th>
          <th rowspan="2" style="width:11%;">LEAD TIME</th>
          <th rowspan="2" style="width:6%;">Qty</th>
          <th rowspan="2" style="width:9%;">Discount<br>Amount</th>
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
      @else
        <tr class="items-head">
          <th rowspan="2" style="width:4%;">#</th>
          <th rowspan="2" style="width:26%;">ITEM &amp; DESCRIPTION / PER RATE</th>
          <th rowspan="2" style="width:9%;">MODEL<br>NUMBER</th>
          <th rowspan="2" style="width:9%;">HSN/SAC</th>
          <th rowspan="2" style="width:12%;">LEAD TIME</th>
          <th rowspan="2" style="width:6%;">Qty</th>
          <th rowspan="2" style="width:10%;">Discount<br>Amount</th>
          <th rowspan="2" style="width:10%;">Taxable</th>
          <th colspan="2" style="width:10%;">{{ $singleTaxLabel }}</th>
          <th rowspan="2" style="width:9%;">Amount</th>
        </tr>
        <tr class="items-head">
          <th>%</th>
          <th>Amt</th>
        </tr>
      @endif
    </thead>

    <tbody>
      @forelse($items as $index => $item)
        @php
          $qty = (float) ($item->qty ?? 0);
          $rate = (float) ($item->rate ?? ($item->unit_price ?? 0));
          $discountAmount = (float) ($item->discount_amount ?? 0);
          $taxable =
              (float) (($item->taxable_value ?? null) !== null
                  ? $item->taxable_value
                  : max($qty * $rate - $discountAmount, 0));
          $taxPercent = (float) ($item->tax_percent ?? 0);
          $taxAmount = (float) ($item->tax_amount ?? 0);
          $lineTotal = (float) ($item->line_total ?? $taxable + $taxAmount);
          $qtyDisplay = floor($qty) == $qty ? number_format($qty, 0) : number_format($qty, 2);

          $cgstPercent = $isSplitTax ? $taxPercent / 2 : 0;
          $sgstPercent = $isSplitTax ? $taxPercent / 2 : 0;
          $cgstAmount = $isSplitTax ? $taxAmount / 2 : 0;
          $sgstAmount = $isSplitTax ? $taxAmount / 2 : 0;
        @endphp

        <tr>
          <td class="center">{{ $index + 1 }}</td>
          <td class="item-desc">
            <strong>{{ $item->item_name ?: '-' }}</strong><br>
            Per Rate : {{ number_format($rate, 2) }}
            @if (!empty($item->description))
              <br>{{ $item->description }}
            @endif
          </td>
          <td class="center">{{ $item->model_number ?: '-' }}</td>
          <td class="center">{{ $item->hsn_code ?: '-' }}</td>
          <td class="center">{{ $item->lead_time ?: '-' }}</td>
          <td class="center nowrap">{{ $qtyDisplay }}</td>
          <td class="right nowrap">{{ $discountAmount > 0 ? number_format($discountAmount, 2) : '0.00' }}</td>
          <td class="right nowrap">{{ number_format($taxable, 2) }}</td>

          @if ($isSplitTax)
            <td class="center nowrap">{{ rtrim(rtrim(number_format($cgstPercent, 2), '0'), '.') }}%</td>
            <td class="right nowrap">{{ number_format($cgstAmount, 2) }}</td>
            <td class="center nowrap">{{ rtrim(rtrim(number_format($sgstPercent, 2), '0'), '.') }}%</td>
            <td class="right nowrap">{{ number_format($sgstAmount, 2) }}</td>
          @else
            <td class="center nowrap">{{ rtrim(rtrim(number_format($taxPercent, 2), '0'), '.') }}%</td>
            <td class="right nowrap">{{ number_format($taxAmount, 2) }}</td>
          @endif

          <td class="right nowrap">{{ number_format($lineTotal, 2) }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="{{ $isSplitTax ? 13 : 11 }}" class="center">No items found</td>
        </tr>
      @endforelse

      <tr>
        <td colspan="{{ $isSplitTax ? 12 : 10 }}" class="right bold">Discount</td>
        <td class="right bold">{{ number_format($discountTotal, 2) }}</td>
      </tr>
    </tbody>
  </table>

  <table class="mt-8">
    <tr>
      <td style="width:55%; padding:0;">
        <table class="no-border">
          <tr>
            <td style="border-bottom:1px solid #000 !important; padding:6px;">
              <div class="bold">Total Amount (in words)</div>
              <div style="margin-top:4px;">{{ $amountWords }}</div>
            </td>
          </tr>
          <tr>
            <td style="padding:6px;">
              <table class="no-border">
                <tr>
                  <td style="width:68%; vertical-align:top;">
                    <div class="bold" style="margin-bottom:6px;">Bank Details</div>
                    <div class="small">
                      <strong>Name:</strong> {{ $proformaInvoice->bank_account_name ?: $companyName }}<br>
                      <strong>Account No:</strong> {{ $proformaInvoice->bank_account_no ?: '-' }}<br>
                      <strong>IFSC Code:</strong> {{ $proformaInvoice->bank_ifsc ?: '-' }}<br>
                      <strong>Bank:</strong> {{ $proformaInvoice->bank_name ?: '-' }}
                      @if (!empty($proformaInvoice->upi_id))
                        <br><strong>UPI ID:</strong> {{ $proformaInvoice->upi_id }}
                      @endif
                    </div>
                  </td>
                  <td style="width:32%; text-align:center; vertical-align:top;">
                    @if (file_exists($upiQrPath))
                      <img src="{{ $upiQrPath }}" alt="UPI QR" class="qr"><br>
                    @endif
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
            <td class="right bold" style="width:70%;">TAXABLE AMOUNT</td>
            <td class="right bold">{{ number_format($taxableGrand, 2) }}</td>
          </tr>
          @if ($isSplitTax)
            <tr>
              <td class="right">CGST</td>
              <td class="right">{{ number_format($taxTotal / 2, 2) }}</td>
            </tr>
            <tr>
              <td class="right">SGST</td>
              <td class="right">{{ number_format($taxTotal / 2, 2) }}</td>
            </tr>
          @else
            <tr>
              <td class="right">{{ $singleTaxLabel }}</td>
              <td class="right">{{ number_format($taxTotal, 2) }}</td>
            </tr>
          @endif
          <tr>
            <td class="right">Rounding</td>
            <td class="right">{{ number_format($roundOff, 2) }}</td>
          </tr>
          <tr>
            <td colspan="2" class="summary-total">TOTAL : Rs. {{ number_format($grandTotal, 2) }}</td>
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
          {!! nl2br(e($proformaInvoice->terms ?: $defaultTerms)) !!}
        </div>
        <div class="small center" style="margin-top:8px;">Thank you for your business - we truly appreciate your
          trust.</div>
      </td>
      <td style="width:35%; text-align:center; vertical-align:bottom;">
        @if (file_exists($signaturePath))
          <img src="{{ $signaturePath }}" alt="Signature" class="sign"><br>
        @endif
        <div class="small" style="margin-top:4px;">Authorized Signature</div>
      </td>
    </tr>
  </table>

  @include('documents.partials.final-terms')
</body>

</html>
