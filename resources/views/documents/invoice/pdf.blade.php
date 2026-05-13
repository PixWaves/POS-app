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

    .blank-row {
      height: 24px;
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
        $invoice->company_name ?: optional($invoice->business)->name ?: 'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED';
    $companyAddress = $invoice->company_address ?: '# 8/88, VALLUVAR STREET, PALLAVARAM, CHENNAI - 600 043';
    $companyGstin = $invoice->company_gstin ?: '33AALCN3025E1ZU';
    $companyPhone = $invoice->company_phone ?: '+91 95 14 14 68 68';
    $companyEmail = $invoice->company_email ?: 'sales@ngpks.com';
    $companyWebsite = 'www.ngpks.com';

    $docNo = $invoice->document_no ?: '-';
    $docDate = $invoice->document_date ? \Carbon\Carbon::parse($invoice->document_date)->format('d/m/Y') : '-';
    $paymentMode = $invoice->payment_mode ?: '-';
    $placeOfSupply = $invoice->customer_state ?: '-';
    $salesPerson = optional($invoice->creator)->name ?: 'Business Admin';

    $subtotal = (float) ($invoice->subtotal ?? 0);
    $discount = (float) ($invoice->discount_total ?? 0);
    $taxTotal = (float) ($invoice->tax_total ?? 0);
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

    $taxRows = [];
    $taxableGrand = 0;
    $taxAmountGrand = 0;

    foreach ($items as $item) {
        $qty = (float) ($item->qty ?? 0);
        $rate = (float) ($item->rate ?? ($item->unit_price ?? 0));
        $discountAmount = (float) ($item->discount_amount ?? 0);
        $taxable = (float) ($item->taxable_value ?? max($qty * $rate - $discountAmount, 0));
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
        <div class="title-box" style="border-bottom:1px solid #000; padding:10px 6px;">TAX INVOICE</div>
        <div class="small" style="padding:8px 10px; line-height:1.7;">
          <div>Date : <strong>{{ $docDate }}</strong></div>
          <div>Invoice Number : <strong>{{ $docNo }}</strong></div>
          <div>Payment Mode : <strong>{{ $paymentMode }}</strong></div>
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
        <strong>{{ $invoice->customer_name ?: '-' }}</strong><br>
        {!! nl2br(e($invoice->billing_address ?: '-')) !!}<br>
        <span class="small">
          GSTIN : {{ $invoice->customer_gstin ?: '-' }}
          &nbsp;&nbsp;&nbsp;
          Phone : {{ $invoice->customer_phone ?: '-' }}
        </span>
      </td>
      <td>
        <strong>{{ $invoice->shipping_name ?: $invoice->customer_name ?: '-' }}</strong><br>
        {!! nl2br(e($invoice->shipping_address ?: $invoice->billing_address ?: '-')) !!}<br>
        <span class="small">
          GSTIN : {{ $invoice->customer_gstin ?: '-' }}
          &nbsp;&nbsp;&nbsp;
          Phone : {{ $invoice->customer_phone ?: '-' }}
        </span>
      </td>
    </tr>
  </table>

  <table class="items-table mt-8">
    <thead>
      @if ($isIntraState)
        <tr class="items-head">
          <th rowspan="2" style="width:5%;">#</th>
          <th rowspan="2" style="width:34%;">ITEM &amp; DESCRIPTION / PER RATE</th>
          <th rowspan="2" style="width:11%;">MODEL<br>NUMBER</th>
          <th rowspan="2" style="width:7%;">Qty</th>
          <th rowspan="2" style="width:10%;">Discount<br>Amount</th>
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
      @else
        <tr class="items-head">
          <th rowspan="2" style="width:5%;">#</th>
          <th rowspan="2" style="width:38%;">ITEM &amp; DESCRIPTION / PER RATE</th>
          <th rowspan="2" style="width:11%;">MODEL<br>NUMBER</th>
          <th rowspan="2" style="width:7%;">Qty</th>
          <th rowspan="2" style="width:11%;">Discount<br>Amount</th>
          <th rowspan="2" style="width:11%;">Taxable</th>
          <th colspan="2" style="width:12%;">IGST</th>
          <th rowspan="2" style="width:10%;">Amount</th>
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
          $taxable = (float) ($item->taxable_value ?? max($qty * $rate - $discountAmount, 0));
          $taxPercent = (float) ($item->tax_percent ?? 0);
          $taxAmount = (float) ($item->tax_amount ?? 0);
          $lineTotal = (float) ($item->line_total ?? $taxable + $taxAmount);

          $cgstPercent = $isIntraState ? $taxPercent / 2 : 0;
          $sgstPercent = $isIntraState ? $taxPercent / 2 : 0;
          $cgstAmount = $isIntraState ? $taxAmount / 2 : 0;
          $sgstAmount = $isIntraState ? $taxAmount / 2 : 0;
          $qtyDisplay = floor($qty) == $qty ? number_format($qty, 0) : number_format($qty, 2);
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
          <td class="center nowrap">{{ $qtyDisplay }}</td>
          <td class="right nowrap">{{ $discountAmount > 0 ? number_format($discountAmount, 2) : '0.00' }}</td>
          <td class="right nowrap">{{ number_format($taxable, 2) }}</td>

          @if ($isIntraState)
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
          <td colspan="{{ $isIntraState ? 11 : 9 }}" class="center">No items found</td>
        </tr>
      @endforelse

      <tr>
        <td colspan="{{ $isIntraState ? 10 : 8 }}" class="right bold">Discount</td>
        <td class="right bold">{{ number_format($discount, 2) }}</td>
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
                      <strong>Name:</strong> {{ $invoice->bank_account_name ?: $companyName }}<br>
                      <strong>Account No:</strong> {{ $invoice->bank_account_no ?: '-' }}<br>
                      <strong>IFSC Code:</strong> {{ $invoice->bank_ifsc ?: '-' }}<br>
                      <strong>Bank:</strong> {{ $invoice->bank_name ?: '-' }}
                      @if (!empty($invoice->upi_id))
                        <br><strong>UPI ID:</strong> {{ $invoice->upi_id }}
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
          @if ($isIntraState)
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
              <td class="right">IGST</td>
              <td class="right">{{ number_format($taxTotal, 2) }}</td>
            </tr>
          @endif
          <tr>
            <td class="right">Rounding</td>
            <td class="right">{{ number_format($roundOff, 2) }}</td>
          </tr>
          <tr>
            <td class="right">Paid Amount</td>
            <td class="right">{{ number_format($paidAmount, 2) }}</td>
          </tr>
          <tr>
            <td class="right">Balance Amount</td>
            <td class="right">{{ number_format($balanceAmount, 2) }}</td>
          </tr>
          <tr>
            <td colspan="2" class="summary-total">TOTAL : Rs. {{ number_format($grandTotal, 2) }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="tax-box">
    <tr class="tax-head">
      <th style="width:20%;">HSN/SAC</th>
      <th style="width:21%;">Taxable Value</th>
      @if ($isIntraState)
        <th colspan="2" style="width:18%;">CGST</th>
        <th colspan="2" style="width:18%;">SGST</th>
      @else
        <th colspan="2" style="width:18%;">IGST</th>
      @endif
      <th style="width:15%;">Total Tax Amount</th>
    </tr>
    <tr class="tax-head">
      <th></th>
      <th></th>
      @if ($isIntraState)
        <th>Rate</th>
        <th>Amount</th>
        <th>Rate</th>
        <th>Amount</th>
      @else
        <th>Rate</th>
        <th>Amount</th>
      @endif
      <th></th>
    </tr>

    @forelse ($taxRows as $row)
      <tr>
        <td class="right">{{ $row['hsn'] }}</td>
        <td class="right">{{ number_format($row['taxable'], 2) }}</td>
        @if ($isIntraState)
          <td class="center">{{ rtrim(rtrim(number_format($row['rate'] / 2, 2), '0'), '.') }}%</td>
          <td class="right">{{ number_format($row['tax_amount'] / 2, 2) }}</td>
          <td class="center">{{ rtrim(rtrim(number_format($row['rate'] / 2, 2), '0'), '.') }}%</td>
          <td class="right">{{ number_format($row['tax_amount'] / 2, 2) }}</td>
        @else
          <td class="center">{{ rtrim(rtrim(number_format($row['rate'], 2), '0'), '.') }}%</td>
          <td class="right">{{ number_format($row['tax_amount'], 2) }}</td>
        @endif
        <td class="right bold">{{ number_format($row['tax_amount'], 2) }}</td>
      </tr>
    @empty
      <tr>
        <td colspan="{{ $isIntraState ? 7 : 5 }}" class="center">No tax data found</td>
      </tr>
    @endforelse

    <tr>
      <td class="right bold">Total</td>
      <td class="right bold">{{ number_format($taxableGrand, 2) }}</td>
      @if ($isIntraState)
        <td></td>
        <td class="right bold">{{ number_format($taxAmountGrand / 2, 2) }}</td>
        <td></td>
        <td class="right bold">{{ number_format($taxAmountGrand / 2, 2) }}</td>
      @else
        <td></td>
        <td class="right bold">{{ number_format($taxAmountGrand, 2) }}</td>
      @endif
      <td class="right bold">{{ number_format($taxAmountGrand, 2) }}</td>
    </tr>
  </table>

  <table class="mt-8">
    <tr>
      <td style="width:65%;">
        <div class="bold" style="margin-bottom:6px;">Terms and Conditions</div>
        <div class="terms-list">
          {!! nl2br(e($invoice->terms ?: $defaultTerms)) !!}
        </div>
      </td>
      <td style="width:35%; text-align:center; vertical-align:bottom;">
        @if (file_exists($signaturePath))
          <img src="{{ $signaturePath }}" alt="Signature" class="sign"><br>
        @endif
        <div class="small" style="margin-top:4px;">Authorized Signature</div>
      </td>
    </tr>
  </table>

  <table class="mt-8">
    <tr>
      <td class="thank-you">Thank you for your business - we truly appreciate your trust.</td>
    </tr>
  </table>

  @include('documents.partials.final-terms')
</body>

</html>
