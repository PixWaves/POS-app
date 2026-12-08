<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Voucher Print</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 24px;
      color: #111827;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 16px;
    }

    th,
    td {
      border: 1px solid #d1d5db;
      padding: 8px 10px;
      vertical-align: top;
    }

    .no-border,
    .no-border td,
    .no-border th {
      border: 0;
      padding: 0;
    }

    .right {
      text-align: right;
    }

    .center {
      text-align: center;
    }

    .title {
      font-size: 22px;
      font-weight: 700;
    }

    .company-name {
      font-size: 18px;
      font-weight: 700;
    }

    .section-head {
      background: #f3f4f6;
      font-weight: 700;
    }

    @media print {
      body {
        margin: 0;
      }
    }
  </style>
</head>

<body onload="window.print()">
  @php
    $business = $voucher->business;
    $branch = $voucher->branch;
    $currencySymbol = $business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
  @endphp

  <table class="no-border">
    <tr>
      <td>
        <div class="company-name">{{ $business?->name ?: 'Business' }}</div>
        <div>{{ $business?->address_line_1 ?: $business?->address ?: '-' }}</div>
        <div>Phone: {{ $business?->phone ?: '-' }}</div>
        <div>Email: {{ $business?->email ?: '-' }}</div>
      </td>
      <td class="right">
        <div class="title">VOUCHER</div>
        <div><strong>{{ $voucher->voucher_no ?: '-' }}</strong></div>
        <div>{{ optional($voucher->voucher_date)->format('d-m-Y') ?: '-' }}</div>
      </td>
    </tr>
  </table>

  <table>
    <tr class="section-head">
      <td>Voucher Details</td>
      <td>Party / Branch</td>
    </tr>
    <tr>
      <td>
        <div><strong>Type:</strong> {{ strtoupper($voucher->type ?: '-') }}</div>
        <div><strong>Category:</strong> {{ $voucher->category_label }}</div>
        <div><strong>Ledger:</strong> {{ optional($voucher->ledger)->name ?: '-' }}</div>
        <div><strong>Payment Account:</strong> {{ optional($voucher->paymentAccount)->name ?: '-' }}</div>
        <div><strong>Reference:</strong> {{ $voucher->reference_number ?: '-' }}</div>
      </td>
      <td>
        <div><strong>Party / Vendor:</strong> {{ $voucher->display_party_name }}</div>
        <div><strong>Receiver GSTIN:</strong> {{ $voucher->receiver_gstin ?: '-' }}</div>
        <div><strong>Branch:</strong> {{ $branch?->name ?: 'Unassigned' }}</div>
        <div><strong>Entry Source:</strong> {{ $voucher->is_system_generated ? 'Auto Generated' : 'Manual' }}</div>
      </td>
    </tr>
  </table>

  <table>
    <tr class="section-head">
      <td>Description</td>
      <td class="right">Taxable</td>
      <td class="right">GST %</td>
      <td class="right">GST</td>
      <td class="right">Amount</td>
    </tr>
    <tr>
      <td>{{ $voucher->narration ?: 'Voucher entry' }}</td>
      <td class="right">{{ $currencySymbol }} {{ number_format((float) $voucher->effective_taxable_amount, 2) }}</td>
      <td class="right">{{ number_format((float) $voucher->effective_gst_percent, 2) }}</td>
      <td class="right">{{ $currencySymbol }} {{ number_format((float) $voucher->effective_gst_amount, 2) }}</td>
      <td class="right"><strong>{{ $currencySymbol }} {{ number_format((float) $voucher->amount, 2) }}</strong></td>
    </tr>
    <tr>
      <td colspan="5"><strong>Amount in Words:</strong> {{ $voucher->amount_in_words ?: '-' }}</td>
    </tr>
  </table>
</body>

</html>
