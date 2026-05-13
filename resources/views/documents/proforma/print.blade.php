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
      line-height: 1.25;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      border: 1px solid #000;
      padding: 4px 5px;
      vertical-align: top;
    }

    .no-border,
    .no-border td,
    .no-border th {
      border: none !important;
    }

    .center {
      text-align: center;
    }

    .right {
      text-align: right;
    }

    .bold {
      font-weight: 700;
    }

    .logo {
      width: 100px;
      max-height: 95px;
      object-fit: contain;
    }

    .sign {
      width: 110px;
      max-height: 70px;
      object-fit: contain;
    }

    .qr {
      width: 92px;
      height: 92px;
      object-fit: contain;
    }

    .company-name {
      font-size: 15px;
      font-weight: 700;
      line-height: 1.1;
    }

    .title-box {
      font-size: 17px;
      font-weight: 700;
      text-align: center;
      padding: 8px 6px;
    }

    .small {
      font-size: 10px;
      line-height: 1.35;
    }

    .head {
      background: #f2f2f2;
      font-weight: 700;
    }

    .meta td {
      border: none;
      padding: 2px 0;
      font-size: 10px;
    }

    .items-table th,
    .items-table td {
      font-size: 10px;
    }

    .items-head th {
      text-align: center;
      font-weight: 700;
      background: #f2f2f2;
      vertical-align: middle;
    }

    .item-desc {
      line-height: 1.35;
    }

    .summary-table td {
      font-size: 10px;
      padding: 5px 6px;
    }

    .summary-total {
      font-size: 18px;
      font-weight: 700;
      text-align: center;
      padding: 10px 6px !important;
    }

    .terms-list {
      font-size: 10px;
      line-height: 1.5;
    }

    .nowrap {
      white-space: nowrap;
    }

    .mt-6 {
      margin-top: 6px;
    }

    .mt-8 {
      margin-top: 8px;
    }

    .mt-10 {
      margin-top: 10px;
    }

    .page-break {
      page-break-before: always;
    }

    .box-title {
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 5px;
    }

    ol.custom-terms {
      margin: 0;
      padding-left: 18px;
      line-height: 1.55;
    }

    ol.custom-terms li {
      margin-bottom: 7px;
    }

    ul.segment-list {
      margin: 4px 0 0 14px;
      padding: 0;
    }
  </style>
</head>

<body onload="window.print()">
  @php
    $companyName =
        $proformaInvoice->company_name ?:
        $proformaInvoice->business->name ?? 'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED';
    $companyAddress =
        $proformaInvoice->company_address ?:
        'No.8/88, Valluvar Street, Pallavaram, Chennai - 600043, Tamil Nadu, India';
    $companyGstin = $proformaInvoice->company_gstin ?: '33AALCN3025E1ZU';
    $companyPhone = $proformaInvoice->company_phone ?: '+91 95141 46868';
    $companyEmail = $proformaInvoice->company_email ?: 'sales@nextgenprokitchensolutions.com';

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
    $salesPerson = optional($proformaInvoice->creator)->name ?? 'Sangeetha';

    $subtotal = (float) ($proformaInvoice->subtotal ?? 0);
    $discountTotal = (float) ($proformaInvoice->discount_total ?? 0);
    $taxTotal = (float) ($proformaInvoice->tax_total ?? 0);
    $roundOff = (float) ($proformaInvoice->round_off ?? 0);
    $grandTotal = (float) ($proformaInvoice->grand_total ?? 0);
    $amountWords = $proformaInvoice->amount_in_words ?: '-';

    $normalizedTaxLabel = strtoupper(trim((string) ($proformaInvoice->tax_label ?? '')));
    $custState = strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($proformaInvoice->customer_state ?? ''))));
    $stateIsTamilNadu = $custState === 'TN' || $custState === 'TAMILNADU' || str_contains($custState, 'TAMIL NADU');
    $singleTaxLabel = $stateIsTamilNadu || in_array($normalizedTaxLabel, ['GST', 'CGST/SGST'], true) ? 'GST' : 'IGST';
    $isIntraState = false;

    $items = $proformaInvoice->items ?? collect();

    $defaultTerms =
        "❖ No warranty applicable for these product.\n❖ Goods once sold will not be accepted for return or exchange.\n❖ Transportation charges shall be borne by the customer (To-Pay basis).\n❖ Any physical damage is not covered under warranty.";
  @endphp

  <table>
    <tr>
      <td style="width:20%; text-align:center; vertical-align:middle;">
        <img src="{{ asset('assets/img/nextgen_pro.png') }}" alt="Company Logo" class="logo">
      </td>

      <td style="width:44%;">
        <div class="company-name">{{ $companyName }}</div>
        <div class="small" style="margin-top:6px;">
          {{ $companyAddress }}<br>
          GSTIN : {{ $companyGstin }}<br>
          Phone : {{ $companyPhone }}<br>
          Email : {{ $companyEmail }}
        </div>
      </td>

      <td style="width:36%; padding:0;">
        <table class="no-border" style="height:100%;">
          <tr>
            <td class="title-box" style="border-bottom:1px solid #000 !important;">PROFORMA INVOICE</td>
          </tr>
          <tr>
            <td style="padding:6px 8px;">
              <table class="meta">
                <tr>
                  <td style="width:46%;">Date</td>
                  <td style="width:54%;"><strong>: {{ $docDate }}</strong></td>
                </tr>
                <tr>
                  <td>Proforma Number</td>
                  <td><strong>: {{ $docNo }}</strong></td>
                </tr>
                <tr>
                  <td>Validity</td>
                  <td><strong>: {{ $validity }}</strong></td>
                </tr>
                <tr>
                  <td>Place Of Supply</td>
                  <td><strong>: {{ $placeOfSupply }}</strong></td>
                </tr>
                <tr>
                  <td>Sales Person</td>
                  <td><strong>: {{ $salesPerson }}</strong></td>
                </tr>
              </table>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="mt-6">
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
      @if ($isIntraState)
        <tr class="items-head">
          <th rowspan="2" style="width:4%;">#</th>
          <th rowspan="2" style="width:24%;">ITEM &amp; DESCRIPTION</th>
          <th rowspan="2" style="width:10%;">MODEL<br>NUMBER</th>
          <th rowspan="2" style="width:9%;">HSN/SAC</th>
          <th rowspan="2" style="width:13%;">LEAD TIME</th>
          <th rowspan="2" style="width:6%;">Qty</th>
          <th rowspan="2" style="width:9%;">Discount<br>Amount</th>
          <th rowspan="2" style="width:9%;">Taxable</th>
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
          <th rowspan="2" style="width:4%;">#</th>
          <th rowspan="2" style="width:26%;">ITEM &amp; DESCRIPTION</th>
          <th rowspan="2" style="width:10%;">MODEL<br>NUMBER</th>
          <th rowspan="2" style="width:9%;">HSN/SAC</th>
          <th rowspan="2" style="width:14%;">LEAD TIME</th>
          <th rowspan="2" style="width:6%;">Qty</th>
          <th rowspan="2" style="width:10%;">Discount<br>Amount</th>
          <th rowspan="2" style="width:10%;">Taxable</th>
          <th colspan="2" style="width:11%;">{{ $singleTaxLabel }}</th>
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
          $discountAmount = (float) ($item->discount_amount ?? 0);
          $taxable =
              (float) (($item->amount ?? $qty * ((float) ($item->rate ?? ($item->unit_price ?? 0)))) - $discountAmount);
          $taxPercent = (float) ($item->tax_percent ?? 0);
          $taxAmount = (float) ($item->tax_amount ?? 0);
          $lineTotal = (float) ($item->line_total ?? 0);

          $cgstPercent = $isIntraState ? $taxPercent / 2 : 0;
          $sgstPercent = $isIntraState ? $taxPercent / 2 : 0;
          $cgstAmount = $isIntraState ? $taxAmount / 2 : 0;
          $sgstAmount = $isIntraState ? $taxAmount / 2 : 0;
        @endphp
        <tr>
          <td class="center">{{ $index + 1 }}</td>
          <td class="item-desc">
            {{ $item->item_name ?: '-' }}
            @if (!empty($item->description))
              <br>{{ $item->description }}
            @endif
          </td>
          <td class="center">{{ $item->model_number ?: '-' }}</td>
          <td class="center">{{ $item->hsn_code ?: '-' }}</td>
          <td class="center">{{ $item->lead_time ?: '-' }}</td>
          <td class="center nowrap">{{ number_format($qty, 0) }}</td>
          <td class="right nowrap">{{ $discountAmount > 0 ? number_format($discountAmount, 2) : '' }}</td>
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
          <td colspan="{{ $isIntraState ? 13 : 11 }}" class="center">No items found</td>
        </tr>
      @endforelse

      <tr>
        <td colspan="{{ $isIntraState ? 12 : 10 }}" class="right bold">Discount</td>
        <td class="right bold">{{ number_format($discountTotal, 2) }}</td>
      </tr>
    </tbody>
  </table>

  <table class="mt-8">
    <tr>
      <td style="width:55%; padding:0;">
        <table>
          <tr>
            <td colspan="2">
              <div class="bold">Total Amount (in words)</div>
              <div style="margin-top:4px;">{{ $amountWords }}</div>
            </td>
          </tr>
          <tr>
            <td style="width:68%; vertical-align:top;">
              <div class="box-title">Bank Details</div>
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
              <img src="{{ asset('assets/img/upi_qr.png') }}" alt="UPI QR" class="qr">
              <div class="small bold" style="margin-top:4px;">Payment QR Code</div>
            </td>
          </tr>
        </table>
      </td>

      <td style="width:45%; padding:0;">
        <table class="summary-table">
          <tr>
            <td class="right bold" style="width:72%;">TAXABLE AMOUNT</td>
            <td class="right bold">{{ number_format($subtotal - $discountTotal, 2) }}</td>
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
              <td class="right">{{ $singleTaxLabel }}</td>
              <td class="right">{{ number_format($taxTotal, 2) }}</td>
            </tr>
          @endif
          @if ((float) ($proformaInvoice->courier_charge ?? 0) > 0)
            <tr>
              <td class="right">Courier Charge</td>
              <td class="right">{{ number_format((float) ($proformaInvoice->courier_charge ?? 0), 2) }}</td>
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
      </td>
      <td style="width:35%; text-align:center; vertical-align:bottom;">
        <img src="{{ asset('assets/img/s_admin_sign.png') }}" alt="Signature" class="sign">
        <div class="small" style="margin-top:6px;">Authorized Signature</div>
      </td>
    </tr>
  </table>

  @include('documents.partials.final-terms')

  {{--

  <div class="box-title" style="font-size:14px;">Terms and Conditions</div>

  <ol class="custom-terms">
    <li><strong>Flexible Discount Entry</strong><br>Discount can be applied either as a percentage (%) or fixed amount,
      based on user preference.</li>
    <li><strong>Courier Charges Column</strong><br>A dedicated column for courier charges with an editable amount field
      for easy updates.</li>
    <li><strong>Warehouse Stock Visibility</strong><br>Ability to track opening and closing stock for each item, both
      quantity-wise and value-wise.</li>
    <li><strong>Showroom Stock Segregation</strong><br>Showroom display stock to be maintained separately for Chennai
      and Coimbatore locations.</li>
    <li><strong>Warehouse Stock Management</strong><br>Efficient stock tracking to be maintained individually for
      Chennai and Coimbatore warehouses.</li>
    <li><strong>Spares Inventory Management</strong><br>Separate tracking and maintenance of spare parts inventory at
      both Chennai and Coimbatore warehouses.</li>
    <li><strong>Top-Selling Items Report</strong><br>Generate reports identifying top-selling products, downloadable in
      Excel format.</li>
    <li><strong>Non-Moving Items Report</strong><br>Ability to identify and track non-moving / slow-moving inventory.
    </li>
    <li><strong>Segment-wise Closing Stock Report</strong><br>View and download product closing stock reports
      segment-wise in Excel format.</li>
    <li><strong>Month-on-Month Comparison</strong><br>Generate monthly performance comparison reports for better
      analysis and decision-making.</li>
    <li><strong>Periodic Sales Comparison Reports</strong><br>Access Daily, quarterly, half-yearly, and annual sales
      comparison reports.</li>
    <li><strong>Service Sales & Profit/Loss Report</strong><br>Detailed report on service sales along with profit and
      loss analysis.</li>
    <li><strong>Spares Sales & Profit/Loss</strong><br>Separate report for spare sales performance and P&amp;L analysis.
    </li>
    <li><strong>Sales Personnel Performance Report</strong><br>Track salesperson-wise tax invoice values and number of
      proforma invoices with value.</li>
    <li><strong>Regional & State-wise Sales Reports</strong><br>View sales performance region-wise and state-wise for
      better market insights.</li>
    <li><strong>Segment-wise Sales Classification</strong><br>Sales categorization based on segments such as: Kitchen
      Consultants, Vending Dealers, Restaurants, Hotels, Café Chains, Industrial Canteens, Corporate Segment, Bakery
      Segment, General customers.</li>
    <li><strong>Consumables Sales Report (Coffee & Tea)</strong><br>Track coffee and tea powder sales with brand-wise
      analysis.</li>
    <li><strong>Demo & Free Sample Delivery Challan Facility to create</strong><br>Demo Delivery Challan<br>Free Sample
      Delivery Challan (for coffee & tea consumables)</li>
  </ol>
  --}}
</body>

</html>
