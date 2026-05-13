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
  @php
    $logoPath = public_path('assets/img/nextgen_pro.png');
    $signaturePath = public_path('assets/img/s_admin_sign.png');
    $qrPath = public_path('assets/img/upi_qr.png');

    $companyName =
        $invoice->company_name ?: $invoice->business->name ?? 'NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED';
    $companyAddress = $invoice->company_address ?: '# 8/88, VALLUVAR STREET, PALLAVARAM, CHENNAI - 600 043';
    $companyGstin = $invoice->company_gstin ?: '33AALCN3025E1ZU';
    $companyPhone = $invoice->company_phone ?: '+91 95 14 14 68 68';
    $companyEmail = $invoice->company_email ?: 'sales@ngpks.com';
    $companyWebsite = 'www.ngpks.com';

    $docNo = $invoice->document_no ?: '-';
    $docDate = $invoice->document_date ? \Carbon\Carbon::parse($invoice->document_date)->format('d/m/Y') : '-';
    $paymentMode = $invoice->payment_mode ?: '-';
    $placeOfSupply = $invoice->customer_state ?: '-';
    $salesPerson = optional($invoice->creator)->name ?? 'Sangeetha';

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
    $itemCount = $items->count();
    $minVisualRows = 7;
    $blankRows = max(0, $minVisualRows - $itemCount);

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
        "❖ No warranty applicable for these product.\n❖ Goods once sold will not be accepted for return or exchange.\n❖ Transportation charges shall be borne by the customer (To-Pay basis).\n❖ Any physical damage is not covered under warranty.";
  @endphp

  <table>
    <tr>
      <td style="width:18%; text-align:center; vertical-align:middle;">
        @if (file_exists($logoPath))
          <img src="{{ asset('assets/img/nextgen_pro.png') }}" alt="Company Logo" class="logo">
        @endif
      </td>

      <td style="width:44%; vertical-align:top;">
        <div class="company-name">{{ $companyName }}</div>
        <div class="small" style="margin-top:6px;">
          {{ $companyAddress }}<br>
          GSTIN : {{ $companyGstin }}<br>
          Phone : {{ $companyPhone }}<br>
          Email : {{ $companyEmail }}<br>
          Website : {{ $companyWebsite }}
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
                  <td style="width:52%;"><strong>: {{ $docDate }}</strong></td>
                </tr>
                <tr>
                  <td>Invoice Number</td>
                  <td><strong>: {{ $docNo }}</strong></td>
                </tr>
                <tr>
                  <td>Payment Mode</td>
                  <td><strong>: {{ $paymentMode }}</strong></td>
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

  <table>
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

  <table class="items-table">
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
          $discAmt = (float) ($item->discount_amount ?? 0);
          $taxable = (float) ($item->taxable_value ?? max($qty * $rate - $discAmt, 0));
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
            <strong>{{ $item->item_name ?: '-' }}</strong><br>
            Per Rate : {{ number_format($rate, 2) }}
            @if (!empty($item->description))
              <br>{{ $item->description }}
            @endif
          </td>
          <td class="center">{{ $item->model_number ?: '-' }}</td>
          <td class="center nowrap">{{ floor($qty) == $qty ? number_format($qty, 0) : number_format($qty, 2) }}</td>
          <td class="right nowrap">{{ $discAmt > 0 ? number_format($discAmt, 2) : '0.00' }}</td>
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
          <td class="center">1</td>
          <td></td>
          <td></td>
          <td></td>
          <td></td>
          <td></td>
          @if ($isIntraState)
            <td></td>
            <td></td>
            <td></td>
            <td></td>
          @else
            <td></td>
            <td></td>
          @endif
          <td></td>
        </tr>
      @endforelse

      @for ($i = 0; $i < $blankRows; $i++)
        <tr class="blank-row">
          <td>&nbsp;</td>
          <td></td>
          <td></td>
          <td></td>
          <td></td>
          <td></td>
          @if ($isIntraState)
            <td></td>
            <td></td>
            <td></td>
            <td></td>
          @else
            <td></td>
            <td></td>
          @endif
          <td></td>
        </tr>
      @endfor

      <tr>
        <td colspan="{{ $isIntraState ? 10 : 8 }}" class="right bold">Discount</td>
        <td class="right bold">{{ number_format($discount, 2) }}</td>
      </tr>
    </tbody>
  </table>

  <table>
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
                      <strong>Bank:</strong> {{ $invoice->bank_name ?: '-' }}<br>
                      @if (!empty($invoice->upi_id))
                        <strong>UPI ID:</strong> {{ $invoice->upi_id }}
                      @endif
                    </div>
                  </td>
                  <td style="width:32%; text-align:center; vertical-align:top;">
                    @if (file_exists($qrPath))
                      <img src="{{ asset('assets/img/upi_qr.png') }}" alt="UPI QR" class="qr"><br>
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
            <td class="right bold">{{ number_format($subtotal - $discount, 2) }}</td>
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

    @foreach ($taxRows as $row)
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
    @endforeach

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

  <table>
    <tr>
      <td style="width:65%;">
        <div class="bold" style="margin-bottom:6px;">Terms and Conditions</div>
        <div class="terms-list">
          {!! nl2br(e($invoice->terms ?: $defaultTerms)) !!}
        </div>
      </td>
      <td style="width:35%; text-align:center; vertical-align:bottom;">
        @if (file_exists($signaturePath))
          <img src="{{ asset('assets/img/s_admin_sign.png') }}" alt="Signature" class="sign"><br>
        @endif
        <div class="small" style="margin-top:4px;">Authorized Signature</div>
      </td>
    </tr>
  </table>

  <table>
    <tr>
      <td class="thank-you">Thank you for your business — we truly appreciate your trust.</td>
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
