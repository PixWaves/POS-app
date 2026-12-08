<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Voucher</title>
  <style>
    @page {
      margin: 12mm;
    }

    body {
      font-family: DejaVu Sans, sans-serif;
      font-size: 11px;
      color: #111;
      margin: 0;
      line-height: 1.4;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      border: 1px solid #000;
      padding: 6px 8px;
      vertical-align: top;
    }

    .no-border,
    .no-border td,
    .no-border th {
      border: none !important;
      padding: 0;
    }

    .title {
      font-size: 18px;
      font-weight: 700;
      text-align: center;
    }

    .company-name {
      font-size: 16px;
      font-weight: 700;
      line-height: 1.2;
    }

    .small {
      font-size: 10px;
    }

    .muted {
      color: #555;
    }

    .right {
      text-align: right;
    }

    .center {
      text-align: center;
    }

    .head {
      background: #f3f3f3;
      font-weight: 700;
    }

    .amount-box {
      font-size: 20px;
      font-weight: 700;
      text-align: center;
      padding: 16px 8px;
    }

    .section-title {
      font-size: 12px;
      font-weight: 700;
      margin-bottom: 6px;
    }

    .signature-space {
      height: 52px;
    }
  </style>
</head>

<body>
  @php
    $business = $voucher->business;
    $branch = $voucher->branch;
    $currencySymbol = $business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');

    $businessName = $business?->name ?: 'Business';
    $businessAddress = collect([
        $business?->address_line_1 ?: $business?->address,
        $business?->address_line_2,
        trim(collect([$business?->city, $business?->state, $business?->postal_code])->filter()->implode(' - ')),
    ])->filter()->implode(', ');
  @endphp

  <table>
    <tr>
      <td style="width: 66%;">
        <div class="company-name">{{ $businessName }}</div>
        <div class="small">
          @if ($businessAddress)
            <div>{{ $businessAddress }}</div>
          @endif
          <div>Phone: {{ $business?->phone ?: '-' }}</div>
          <div>Email: {{ $business?->email ?: '-' }}</div>
          <div>GSTIN: {{ $business?->gstin ?: '-' }}</div>
        </div>
      </td>
      <td style="width: 34%;">
        <div class="title">VOUCHER</div>
        <table class="no-border small" style="margin-top: 10px;">
          <tr>
            <td><strong>Voucher No</strong></td>
            <td class="right">{{ $voucher->voucher_no ?: '-' }}</td>
          </tr>
          <tr>
            <td><strong>Date</strong></td>
            <td class="right">{{ optional($voucher->voucher_date)->format('d/m/Y') ?: '-' }}</td>
          </tr>
          <tr>
            <td><strong>Type</strong></td>
            <td class="right">{{ strtoupper($voucher->type ?: '-') }}</td>
          </tr>
          <tr>
            <td><strong>Mode</strong></td>
            <td class="right">{{ strtoupper($voucher->payment_mode ?: '-') }}</td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <table style="margin-top: 10px;">
    <tr class="head">
      <td style="width: 50%;">Voucher Details</td>
      <td style="width: 50%;">Branch / Party</td>
    </tr>
    <tr>
      <td>
        <div><strong>Ledger:</strong> {{ optional($voucher->ledger)->name ?: '-' }}</div>
        <div><strong>Payment Account:</strong> {{ optional($voucher->paymentAccount)->name ?: '-' }}</div>
        <div><strong>Reference No:</strong> {{ $voucher->reference_number ?: '-' }}</div>
        <div><strong>Created By:</strong> {{ optional($voucher->creator)->name ?: '-' }}</div>
      </td>
      <td>
        <div><strong>Branch:</strong> {{ $branch?->name ?: 'Unassigned' }}</div>
        <div><strong>Party / Vendor Name:</strong> {{ $voucher->display_party_name }}</div>
        <div><strong>Receiver GSTIN:</strong> {{ $voucher->receiver_gstin ?: '-' }}</div>
      </td>
    </tr>
  </table>

  <table style="margin-top: 10px;">
    <tr class="head">
      <td>Description</td>
      <td style="width: 14%;">Taxable</td>
      <td style="width: 12%;">GST %</td>
      <td style="width: 14%;">GST</td>
      <td style="width: 20%;">Total Amount</td>
    </tr>
    <tr>
      <td>{{ $voucher->narration ?: 'Voucher payment entry.' }}</td>
      <td class="right">{{ $currencySymbol }} {{ number_format((float) $voucher->effective_taxable_amount, 2) }}</td>
      <td class="right">{{ number_format((float) $voucher->effective_gst_percent, 2) }}</td>
      <td class="right">{{ $currencySymbol }} {{ number_format((float) $voucher->effective_gst_amount, 2) }}</td>
      <td class="amount-box">{{ $currencySymbol }} {{ number_format((float) $voucher->amount, 2) }}</td>
    </tr>
    <tr>
      <td colspan="5"><strong>Amount in Words:</strong> {{ $voucher->amount_in_words ?: '-' }}</td>
    </tr>
  </table>

  <table style="margin-top: 18px;">
    <tr>
      <td style="width: 65%;">
        <div class="section-title">Notes</div>
        <div class="small muted">
          This is a system-generated voucher document for internal financial reference.
        </div>
      </td>
      <td style="width: 35%;" class="center">
        <div class="signature-space"></div>
        <div><strong>Authorized Signature</strong></div>
      </td>
    </tr>
  </table>
</body>

</html>
