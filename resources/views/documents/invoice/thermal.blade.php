<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>{{ $invoice->document_no }} - Thermal Invoice</title>
  @php
    $paperWidth = $printType === 'thermal_58' ? '58mm' : '80mm';
  @endphp
  <style>
    @page { size: {{ $paperWidth }} auto; margin: 2.5mm; }
    * { box-sizing: border-box; }
    body { width: {{ $paperWidth }}; margin: 0 auto; padding: 2.5mm; color: #000; font-family: "Courier New", monospace; font-size: {{ $printType === 'thermal_58' ? '9px' : '11px' }}; line-height: 1.28; }
    h1 { font-size: 1.35em; margin: 0 0 2px; text-align: center; }
    .center { text-align: center; }
    .right { text-align: right; }
    .bold { font-weight: 700; }
    .rule { border-top: 1px dashed #000; margin: 5px 0; }
    .meta { display: grid; grid-template-columns: 38% 62%; gap: 2px; }
    .items { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .items { border: 1px solid #000; }
    .items th, .items td { padding: 3px 2px; vertical-align: top; border-right: 1px solid #000; }
    .items th:last-child, .items td:last-child { border-right: 0; }
    .items th { border-bottom: 1px solid #000; text-align: center; }
    .items tbody tr:not(:last-child) td { border-bottom: 1px dashed #777; }
    .items .description { width: 48%; overflow-wrap: anywhere; }
    .items .qty { width: 16%; text-align: center; }
    .items .rate { width: 18%; text-align: right; }
    .items .amount { width: 18%; text-align: right; }
    .totals { width: 100%; border-collapse: collapse; }
    .totals td { padding: 1px 0; }
    .totals td:last-child { text-align: right; white-space: nowrap; }
    .no-print { width: 100%; margin-bottom: 8px; padding: 7px; }
    @media print { .no-print { display: none; } body { padding: 0; } }
  </style>
</head>
<body>
  @php
    $business = $invoice->business;
    $items = $invoice->items ?? collect();
    $isDomestic = $items->isNotEmpty() && $items->every(
      fn ($item) => strtolower((string) ($item->product_type ?: ($item->product?->invoice_group ?: 'professional'))) === 'domestic'
    );
    $isProfessional = ! $isDomestic;
    $displayPricing = $items->map(fn ($item) => \App\Support\InvoiceItemDisplay::pricing($item));
    $displaySubtotal = $isDomestic
      ? (float) $displayPricing->sum('gross_amount')
      : (float) ($invoice->subtotal ?? 0);
    $cashDiscount = (float) ($invoice->cash_discount ?? 0);
    $productDiscount = $isProfessional ? 0 : (float) $displayPricing->sum('discount_amount');
    $dueDate = $invoice->due_date?->format('d-m-Y');
    $money = fn ($value) => number_format((float) $value, 2, '.', '');
  @endphp
  <button class="no-print" onclick="window.print()">Print {{ $printType === 'thermal_58' ? '58mm' : '80mm' }} Invoice</button>
  <h1>{{ $business?->name ?: 'TAX INVOICE' }}</h1>
  <div class="center">{{ $invoice->branch?->address ?: $business?->address }}</div>
  @if($business?->gstin)<div class="center">GSTIN: {{ $business->gstin }}</div>@endif
  <div class="rule"></div>
  <div class="meta"><span>Invoice</span><strong>{{ $invoice->document_no }}</strong><span>Date</span><span>{{ optional($invoice->document_date)->format('d-m-Y') }}</span><span>Customer</span><span>{{ $invoice->customer_name }}</span><span>Sales Person</span><span>{{ $invoice->marketingPerson?->name ?: ($invoice->marketing_person_name ?: '-') }}</span>@if($invoice->customer_phone)<span>Mobile</span><span>{{ $invoice->customer_phone }}</span>@endif @if($invoice->customer_gstin)<span>GSTIN</span><span>{{ $invoice->customer_gstin }}</span>@endif @if(strtoupper((string) $invoice->payment_mode) === 'CREDIT')<span>Credit Period</span><span>{{ (int) $invoice->credit_period_days }} days</span><span>Due Date</span><strong>{{ $dueDate ?: '-' }}</strong>@endif</div>
  <div class="rule"></div>
  <table class="items"><thead><tr><th class="description">Item</th><th class="qty">Qty</th><th class="rate">Rate</th><th class="amount">Amount</th></tr></thead><tbody>
    @forelse($items as $item)
      @php
        $pricing = \App\Support\InvoiceItemDisplay::pricing($item);
        $qty = $pricing['qty'];
        $rate = $pricing['unit_price'];
        $amount = (float) ($item->line_total ?? ($qty * $rate));
      @endphp
      <tr><td class="description">{{ $item->item_name }}@if($item->model_number)<br><small>{{ $item->model_number }}</small>@endif</td><td class="qty">{{ rtrim(rtrim(number_format($qty, 2), '0'), '.') }}<br><small>{{ $item->unit_name ?: 'PCS' }}</small></td><td class="rate">{{ $money($rate) }}</td><td class="amount">{{ $money($amount) }}</td></tr>
    @empty<tr><td colspan="4" class="center">No items</td></tr>@endforelse
  </tbody></table>
  <div class="rule"></div>
  <table class="totals">
    <tr><td>Subtotal</td><td>{{ $money($displaySubtotal) }}</td></tr>
    @if(!$isProfessional)<tr><td>Total Discount Amount</td><td>-{{ $money($productDiscount) }}</td></tr>@endif
    @if($cashDiscount > 0)<tr><td>Cash Discount</td><td>-{{ $money($cashDiscount) }}</td></tr>@endif
    @if((float)$invoice->tax_total > 0)<tr><td>Tax</td><td>{{ $money($invoice->tax_total) }}</td></tr>@endif
    @foreach ([['Courier', $invoice->courier_charge], ['Installation', $invoice->installation_charge], ['Transport', $invoice->transport_charge], ['Freight', $invoice->freight_charge], ['Packing', (float)$invoice->packing_charge + (float)$invoice->wooden_packing_charge]] as [$label, $amount])
      @if((float)$amount > 0)<tr><td>{{ $label }}</td><td>{{ $money($amount) }}</td></tr>@endif
    @endforeach
    <tr class="bold"><td>GRAND TOTAL</td><td>{{ $money($invoice->grand_total) }}</td></tr>
    @if((float)$invoice->paid_amount > 0)<tr><td>Paid</td><td>{{ $money($invoice->paid_amount) }}</td></tr>@endif
    @if((float)$invoice->pending_amount > 0)<tr><td>Balance</td><td>{{ $money($invoice->pending_amount) }}</td></tr>@endif
  </table>
  <div class="rule"></div>
  <div class="center">{{ $business?->invoice_footer ?: 'Thank you for your business.' }}</div>
</body>
</html>
