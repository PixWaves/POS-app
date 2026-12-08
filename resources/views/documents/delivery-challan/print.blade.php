<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $challan->challan_no }}</title>
  <style>
    body { font-family: DejaVu Sans, Arial, sans-serif; color: #222; font-size: 12px; margin: 24px; }
    h1, h2, p { margin: 0; }
    .header { text-align: center; margin-bottom: 18px; }
    .title { border: 1px solid #222; padding: 7px; text-align: center; font-size: 17px; font-weight: bold; margin: 16px 0; }
    .grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    .grid th, .grid td { border: 1px solid #444; padding: 7px; vertical-align: top; }
    .grid th { background: #f0f0f0; text-align: left; }
    .right { text-align: right; }
    .muted { color: #666; }
    .footer { margin-top: 40px; display: table; width: 100%; }
    .footer > div { display: table-cell; width: 50%; vertical-align: bottom; }
    @media print { .no-print { display: none; } body { margin: 0; } }
  </style>
</head>
<body>
  <div class="no-print" style="text-align:right;margin-bottom:10px">
    <button onclick="window.print()">Print</button>
  </div>

  <div class="header">
    <h1>{{ $challan->business->name }}</h1>
    <p>{{ $challan->branch?->address ?: $challan->business->address }}</p>
    <p>GSTIN: {{ $challan->branch?->gstin ?: $challan->business->gstin ?: '-' }}</p>
  </div>

  <div class="title">DELIVERY CHALLAN</div>

  <table class="grid">
    <tr>
      <th>Challan No.</th><td>{{ $challan->challan_no }}</td>
      <th>Date</th><td>{{ $challan->challan_date->format('d-m-Y') }}</td>
    </tr>
    <tr>
      <th>Purpose</th><td>{{ \App\Models\DeliveryChallan::PURPOSES[$challan->purpose] ?? $challan->purpose }}</td>
      <th>Invoice Reference</th><td>{{ $challan->invoice?->document_no ?: '-' }}</td>
    </tr>
    <tr>
      <th>Bill To</th><td>{!! nl2br(e($challan->billing_address ?: '-')) !!}</td>
      <th>Shipping Address</th><td>{!! nl2br(e($challan->shipping_address ?: '-')) !!}</td>
    </tr>
    @if ($challan->dispatch_address)
      <tr><th>Dispatch Address</th><td colspan="3">{!! nl2br(e($challan->dispatch_address)) !!}</td></tr>
    @endif
    <tr>
      <th>Recipient</th>
      <td colspan="3">
        <strong>{{ $challan->recipient_name }}</strong><br>
        {{ $challan->delivery_address }}<br>
        {{ $challan->to_place }}, {{ $challan->to_state }} {{ $challan->to_pincode }}<br>
        GSTIN: {{ $challan->recipient_gstin ?: 'URP' }}
      </td>
    </tr>
    <tr>
      <th>Transport</th><td>{{ ucfirst($challan->transport_mode) }} / {{ $challan->transporter_name ?: '-' }}</td>
      <th>Vehicle / Distance</th><td>{{ $challan->vehicle_no ?: '-' }} / {{ $challan->distance_km ?: 0 }} km</td>
    </tr>
  </table>

  <table class="grid">
    <thead>
      <tr>
        <th>#</th><th>Description</th><th>HSN</th><th>Qty</th><th>Unit</th>
        <th class="right">Taxable Value</th><th class="right">Tax</th><th class="right">Total</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($challan->items as $item)
        <tr>
          <td>{{ $loop->iteration }}</td>
          <td>{{ $item->item_name }}</td>
          <td>{{ $item->hsn_code }}</td>
          <td>{{ number_format((float) $item->qty, 3) }}</td>
          <td>{{ $item->unit_name }}</td>
          <td class="right">{{ number_format((float) $item->taxable_value, 2) }}</td>
          <td class="right">{{ number_format((float) $item->tax_amount, 2) }}</td>
          <td class="right">{{ number_format((float) $item->line_total, 2) }}</td>
        </tr>
      @endforeach
      <tr><th colspan="7" class="right">Subtotal</th><th class="right">{{ number_format((float) $challan->subtotal, 2) }}</th></tr>
      <tr><th colspan="7" class="right">Tax</th><th class="right">{{ number_format((float) $challan->tax_total, 2) }}</th></tr>
      <tr><th colspan="7" class="right">Grand Total</th><th class="right">{{ number_format((float) $challan->grand_total, 2) }}</th></tr>
    </tbody>
  </table>

  @if ($challan->notes)
    <p><strong>Notes:</strong> {{ $challan->notes }}</p>
  @endif

  <div class="footer">
    <div>Receiver's Signature</div>
    <div class="right">For {{ $challan->business->name }}<br><br><br>Authorised Signatory</div>
  </div>
</body>
</html>
