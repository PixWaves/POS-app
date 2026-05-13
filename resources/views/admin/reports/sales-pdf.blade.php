<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Sales Report</title>
  <style>
    body {
      font-family: DejaVu Sans, sans-serif;
      font-size: 11px;
      color: #111;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 12px;
    }

    th,
    td {
      border: 1px solid #999;
      padding: 6px;
      vertical-align: top;
    }

    th {
      background: #f3f3f3;
      font-weight: 700;
    }

    .right {
      text-align: right;
    }

    .title {
      font-size: 18px;
      font-weight: 700;
      margin-bottom: 10px;
    }

    .section-title {
      font-size: 13px;
      font-weight: 700;
      margin: 10px 0 6px;
    }
  </style>
</head>

<body>
  @php
    $money = fn ($value) => 'Rs. ' . number_format((float) $value, 2);
  @endphp

  <div class="title">Sales Report</div>

  <table>
    <tr>
      <th>From Date</th>
      <td>{{ $filters['from_date'] }}</td>
      <th>To Date</th>
      <td>{{ $filters['to_date'] }}</td>
      <th>Branch</th>
      <td>{{ optional($branches->firstWhere('id', (int) $filters['branch_id']))->name ?: 'All Branches' }}</td>
    </tr>
    <tr>
      <th>Payment Mode</th>
      <td>{{ $filters['payment_mode'] ?: 'All' }}</td>
      <th>State</th>
      <td>{{ $filters['state'] ?: 'All' }}</td>
      <th>Payment Status</th>
      <td>{{ $filters['payment_status'] ?: 'All' }}</td>
    </tr>
  </table>

  <div class="section-title">Summary</div>
  <table>
    <tr>
      <th>Total Invoices</th>
      <th>Total MRP</th>
      <th>Total Selling</th>
      <th>Total Discount</th>
      <th>Total Taxable</th>
      <th>Total Tax</th>
    </tr>
    <tr>
      <td class="right">{{ number_format((int) ($summary->total_invoices ?? 0)) }}</td>
      <td class="right">{{ $money($itemSummary->total_mrp_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_selling_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_discount_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_taxable_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_tax_amount ?? 0) }}</td>
    </tr>
  </table>

  <table>
    <tr>
      <th>Total Sales</th>
      <th>Collected</th>
      <th>Cash Collect</th>
      <th>Online Payment</th>
      <th>Pending</th>
    </tr>
    <tr>
      <td class="right">{{ $money($summary->grand_total_amount ?? 0) }}</td>
      <td class="right">{{ $money($summary->collected_amount ?? 0) }}</td>
      <td class="right">{{ $money($summary->cash_collected_amount ?? 0) }}</td>
      <td class="right">{{ $money($summary->online_collected_amount ?? 0) }}</td>
      <td class="right">{{ $money($summary->pending_amount ?? 0) }}</td>
    </tr>
  </table>

  <div class="section-title">Branch Wise Sales</div>
  <table>
    <thead>
      <tr>
        <th>Branch</th>
        <th>Invoices</th>
        <th>Sales</th>
        <th>Collected</th>
        <th>Pending</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($branchWiseCollection as $row)
        <tr>
          <td>{{ $row->branch_name }}</td>
          <td class="right">{{ number_format((int) $row->invoice_count) }}</td>
          <td class="right">{{ $money($row->sales_amount) }}</td>
          <td class="right">{{ $money($row->collected_amount) }}</td>
          <td class="right">{{ $money($row->pending_amount) }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="5">No branch sales found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <div class="section-title">Invoice Wise Sales</div>
  <table>
    <thead>
      <tr>
        <th>Date</th>
        <th>Invoice No</th>
        <th>Branch</th>
        <th>Customer</th>
        <th>Selling</th>
        <th>Discount</th>
        <th>Taxable</th>
        <th>Tax</th>
        <th>Total</th>
        <th>Collected</th>
        <th>Pending</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($salesTable as $invoice)
        <tr>
          <td>{{ optional($invoice->document_date)->format('d-m-Y') }}</td>
          <td>{{ $invoice->document_no }}</td>
          <td>{{ optional($invoice->branch)->name ?: 'Unassigned' }}</td>
          <td>{{ $invoice->customer_name ?: '-' }}</td>
          <td class="right">{{ $money($invoice->item_selling_total ?? $invoice->subtotal ?? 0) }}</td>
          <td class="right">{{ $money($invoice->item_discount_total ?? $invoice->discount_total ?? 0) }}</td>
          <td class="right">{{ $money($invoice->taxable_value_total ?? 0) }}</td>
          <td class="right">{{ $money($invoice->tax_total ?? 0) }}</td>
          <td class="right">{{ $money($invoice->grand_total ?? 0) }}</td>
          <td class="right">{{ $money($invoice->paid_amount ?? 0) }}</td>
          <td class="right">{{ $money($invoice->pending_amount ?? 0) }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="11">No sales report data found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</body>

</html>
