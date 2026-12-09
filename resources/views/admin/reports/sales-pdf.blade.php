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

    .page-break {
      page-break-before: always;
    }
  </style>
</head>

<body>
  @php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . \App\Support\MoneyFormat::display($value);
    $salesBase = (float) ($tallyProfitAndLoss['sales_base'] ?? 0);
    $accountPercent = fn ($amount) => $salesBase > 0 ? round(((float) $amount / $salesBase) * 100, 2) : 0;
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
    <tr>
      <th>Month</th>
      <td>{{ $filters['month'] ?: 'Date range' }}</td>
      <th>Collected Via</th>
      <td>{{ $filters['collection_mode'] ?: 'All' }}</td>
      <th>Product / Item Type</th>
      <td>{{ optional($products->firstWhere('id', (int) $filters['product_id']))->name ?: 'All Products' }} / {{ ucfirst($filters['item_type'] ?: 'All') }}</td>
    </tr>
  </table>

  <div class="section-title">Summary</div>
  <table>
    <tr>
      <th>Total Invoices</th>
      <th>Domestic MRP</th>
      <th>Total Selling</th>
      <th>Total Discount</th>
      <th>Total Taxable</th>
      <th>Total Tax</th>
      <th>IGST</th>
      <th>CGST</th>
      <th>SGST</th>
      <th>Purchase Cost</th>
      <th>Profit</th>
      <th>Profit %</th>
    </tr>
    <tr>
      <td class="right">{{ number_format((int) ($summary->total_invoices ?? 0)) }}</td>
      <td class="right">{{ $money($itemSummary->total_mrp_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_selling_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_discount_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_taxable_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_tax_amount ?? $summary->tax_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_igst_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_cgst_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_sgst_amount ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_purchase_cost ?? 0) }}</td>
      <td class="right">{{ $money($itemSummary->total_profit_amount ?? 0) }}</td>
      <td class="right">{{ number_format((float) ($itemSummary->total_profit_percent ?? 0), 2) }}%</td>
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

  <div class="section-title">Tally-Style Monthly Sales Register</div>
  <table>
    <thead>
      <tr>
        <th>Month</th>
        <th>Vouchers</th>
        <th>Transaction Value</th>
        <th>Gross Revenue</th>
        <th>Tax</th>
        <th>Cost</th>
        <th>Gross Profit</th>
        <th>GP %</th>
        <th>Collected</th>
        <th>Outstanding</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($monthWiseCollection as $row)
        <tr>
          <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $row->month_key)->format('M Y') }}</td>
          <td class="right">{{ number_format((int) $row->invoice_count) }}</td>
          <td class="right">{{ $money($row->sales_amount) }}</td>
          <td class="right">{{ $money($row->gross_revenue_amount) }}</td>
          <td class="right">{{ $money($row->tax_amount) }}</td>
          <td class="right">{{ $money($row->purchase_cost) }}</td>
          <td class="right">{{ $money($row->profit_amount) }}</td>
          <td class="right">{{ number_format((float) $row->profit_percent, 2) }}%</td>
          <td class="right">{{ $money($row->collected_amount) }}</td>
          <td class="right">{{ $money($row->pending_amount) }}</td>
        </tr>
      @empty
        <tr><td colspan="10">No month-wise sales found.</td></tr>
      @endforelse
    </tbody>
    <tfoot>
      <tr>
        <th>Grand Total</th>
        <th class="right">{{ number_format((int) ($tallySalesSummary->invoice_count ?? 0)) }}</th>
        <th class="right">{{ $money($tallySalesSummary->transaction_value ?? 0) }}</th>
        <th class="right">{{ $money($tallySalesSummary->gross_revenue ?? 0) }}</th>
        <th class="right">{{ $money($tallySalesSummary->tax_amount ?? 0) }}</th>
        <th class="right">{{ $money($tallySalesSummary->purchase_cost ?? 0) }}</th>
        <th class="right">{{ $money($tallySalesSummary->gross_profit ?? 0) }}</th>
        <th class="right">{{ number_format((float) ($tallySalesSummary->gross_profit_percent ?? 0), 2) }}%</th>
        <th class="right">{{ $money($tallySalesSummary->collected_amount ?? 0) }}</th>
        <th class="right">{{ $money($tallySalesSummary->pending_amount ?? 0) }}</th>
      </tr>
    </tfoot>
  </table>

  <div class="section-title">Tally-Style Profit &amp; Loss A/c</div>
  <table>
    <thead>
      <tr>
        <th>Particulars</th>
        <th>Amount</th>
        <th>% of Sales</th>
      </tr>
    </thead>
    <tbody>
      <tr><th colspan="3">Trading Account</th></tr>
      @forelse ($tallyProfitAndLoss['direct_income_accounts'] as $account)
        <tr>
          <td>{{ $account->name }}</td>
          <td class="right">{{ $money($account->balance) }}</td>
          <td class="right">{{ number_format($accountPercent($account->balance), 2) }}%</td>
        </tr>
      @empty
        <tr><td colspan="3">No direct income postings.</td></tr>
      @endforelse
      @foreach ($tallyProfitAndLoss['direct_expense_accounts'] as $account)
        <tr>
          <td>Less: {{ $account->name }}</td>
          <td class="right">{{ $money($account->balance) }}</td>
          <td class="right">{{ number_format($accountPercent($account->balance), 2) }}%</td>
        </tr>
      @endforeach
      <tr>
        <th>{{ $tallyProfitAndLoss['gross_result_label'] }}</th>
        <th class="right">{{ $money(abs($tallyProfitAndLoss['gross_profit'])) }}</th>
        <th class="right">{{ number_format(abs((float) $tallyProfitAndLoss['gross_profit_percent']), 2) }}%</th>
      </tr>
      <tr><th colspan="3">Income Statement</th></tr>
      @foreach ($tallyProfitAndLoss['indirect_income_accounts'] as $account)
        <tr>
          <td>Add: {{ $account->name }}</td>
          <td class="right">{{ $money($account->balance) }}</td>
          <td class="right">{{ number_format($accountPercent($account->balance), 2) }}%</td>
        </tr>
      @endforeach
      @foreach ($tallyProfitAndLoss['indirect_expense_accounts'] as $account)
        <tr>
          <td>Less: {{ $account->name }}</td>
          <td class="right">{{ $money($account->balance) }}</td>
          <td class="right">{{ number_format($accountPercent($account->balance), 2) }}%</td>
        </tr>
      @endforeach
      <tr>
        <th>{{ $tallyProfitAndLoss['result_label'] }}</th>
        <th class="right">{{ $money(abs($tallyProfitAndLoss['net_profit'])) }}</th>
        <th class="right">{{ number_format(abs((float) $tallyProfitAndLoss['net_profit_percent']), 2) }}%</th>
      </tr>
    </tbody>
  </table>

  <div class="section-title">Payment Method Collections</div>
  <table>
    <thead>
      <tr>
        <th>Method</th>
        <th>Invoices</th>
        <th>Receipts</th>
        <th>Collected</th>
        <th>Last Collection</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($paymentMethodCollection as $row)
        <tr>
          <td>{{ str_replace('_', ' ', $row->payment_mode) }}</td>
          <td class="right">{{ number_format((int) $row->invoice_count) }}</td>
          <td class="right">{{ number_format((int) $row->payment_count) }}</td>
          <td class="right">{{ $money($row->collected_amount) }}</td>
          <td>{{ $row->last_payment_date ? \Carbon\Carbon::parse($row->last_payment_date)->format('d-m-Y') : '-' }}</td>
        </tr>
      @empty
        <tr><td colspan="5">No payment collections found.</td></tr>
      @endforelse
    </tbody>
  </table>

  <div class="section-title">Product Wise Sales</div>
  <table>
    <thead>
      <tr>
        <th>Product</th>
        <th>Type</th>
        <th>Invoices</th>
        <th>Qty</th>
        <th>Gross</th>
        <th>Discount</th>
        <th>Tax</th>
        <th>Sales</th>
        <th>Cost</th>
        <th>Profit</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($productWiseCollection as $row)
        <tr>
          <td>{{ $row->product_name }}{{ $row->model_number ? ' / '.$row->model_number : '' }}</td>
          <td>{{ ucfirst((string) $row->product_type) }}</td>
          <td class="right">{{ number_format((int) $row->invoice_count) }}</td>
          <td class="right">{{ rtrim(rtrim(number_format((float) $row->quantity_sold, 3, '.', ''), '0'), '.') }}</td>
          <td class="right">{{ $money($row->gross_sales_amount) }}</td>
          <td class="right">{{ $money($row->discount_amount) }}</td>
          <td class="right">{{ $money($row->tax_amount) }}</td>
          <td class="right">{{ $money($row->sales_amount) }}</td>
          <td class="right">{{ $money($row->purchase_cost) }}</td>
          <td class="right">{{ $money($row->profit_amount) }}</td>
        </tr>
      @empty
        <tr><td colspan="10">No product sales found.</td></tr>
      @endforelse
    </tbody>
  </table>

  <div class="section-title page-break">Invoice Wise Sales</div>
  <table>
    <thead>
      <tr>
        <th>Date</th>
        <th>Invoice No</th>
        <th>Branch</th>
        <th>Customer</th>
        <th>Type</th>
        <th>Items</th>
        <th>Payment / Credit</th>
        <th>Gross Selling</th>
        <th>Discount</th>
        <th>Cash Disc.</th>
        <th>Taxable</th>
        <th>Tax Type</th>
        <th>Tax Collected</th>
        <th>Grand Total</th>
        <th>Installation</th>
        <th>Purchase Cost</th>
        <th>Profit</th>
        <th>Profit %</th>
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
          <td>{{ ucfirst((string) ($invoice->dealer?->party_type ?: 'customer')) }} / {{ ucfirst((string) ($invoice->invoice_format ?: 'professional')) }}</td>
          <td>{{ $invoice->items->map(fn ($item) => ($item->item_name ?: '-').' ['.ucfirst($item->product_type ?: 'professional').' / '.(\App\Services\ProductPriceService::TYPES[$item->price_type ?? ''] ?? ($item->price_type ?: '-')).']')->implode(', ') }}</td>
          <td>{{ strtoupper($invoice->payment_mode ?: '-') }}{{ strtoupper((string) $invoice->payment_mode) === 'CREDIT' ? ' / '.(int) $invoice->credit_period_days.' days' : '' }}</td>
          <td class="right">{{ $money($invoice->item_selling_total ?? $invoice->subtotal ?? 0) }}</td>
          <td class="right">{{ $money($invoice->item_discount_total ?? $invoice->discount_total ?? 0) }}</td>
          <td class="right">{{ $money($invoice->cash_discount ?? 0) }}</td>
          <td class="right">{{ $money($invoice->taxable_value_total ?? 0) }}</td>
          <td>{{ $invoice->tax_split['label'] ?? ($invoice->tax_label ?: 'IGST') }}</td>
          <td class="right">{{ $money($invoice->tax_total ?? $invoice->item_tax_collected_total ?? 0) }}</td>
          <td class="right">{{ $money($invoice->grand_total ?? 0) }}</td>
          <td class="right">{{ $money($invoice->installation_charge ?? 0) }}</td>
          <td class="right">{{ $money($invoice->purchase_cost_total ?? 0) }}</td>
          <td class="right">{{ $money($invoice->profit_amount ?? 0) }}</td>
          <td class="right">{{ number_format((float) ($invoice->profit_percent ?? 0), 2) }}%</td>
          <td class="right">{{ $money($invoice->paid_amount ?? 0) }}</td>
          <td class="right">{{ $money($invoice->pending_amount ?? 0) }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="20">No sales report data found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</body>

</html>
