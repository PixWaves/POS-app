<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <title>Voucher Report</title>
  <style>
    @page {
      margin: 10mm;
    }

    body {
      font-family: DejaVu Sans, sans-serif;
      font-size: 11px;
      color: #111;
      margin: 0;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      border: 1px solid #333;
      padding: 5px 6px;
      vertical-align: top;
    }

    th {
      background: #f3f3f3;
    }

    .text-end {
      text-align: right;
    }

    .title {
      font-size: 18px;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .subtitle {
      color: #555;
      margin-bottom: 10px;
    }

    .section-title {
      font-size: 13px;
      font-weight: 700;
      margin: 12px 0 6px;
    }

    .summary td {
      width: 20%;
    }

    .muted {
      color: #666;
    }
  </style>
</head>

<body>
  @php
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $money = fn ($value) => $currencySymbol . ' ' . number_format((float) $value, 2);
    $salesBase = (float) ($tallyProfitAndLoss['sales_base'] ?? 0);
    $accountPercent = fn ($amount) => $salesBase > 0 ? round(((float) $amount / $salesBase) * 100, 2) : 0;
  @endphp

  <div class="title">Accounting Income & Expense Report</div>
  <div class="subtitle">Generated on {{ now()->format('d-m-Y h:i A') }}</div>

  <table>
    <tbody>
      <tr>
        <td><strong>From Date</strong><br><span class="muted">{{ $filters['from_date'] ?: '-' }}</span></td>
        <td><strong>To Date</strong><br><span class="muted">{{ $filters['to_date'] ?: '-' }}</span></td>
        <td><strong>Branch</strong><br><span class="muted">{{ optional($branches->firstWhere('id', (int) $filters['branch_id']))->name ?: 'All Branches' }}</span></td>
        <td><strong>Type</strong><br><span class="muted">{{ $filters['type'] ? ucfirst($filters['type']) : 'All Types' }}</span></td>
        <td><strong>Payment</strong><br><span class="muted">{{ $filters['payment_mode'] ? strtoupper($filters['payment_mode']) : 'All Modes' }}</span></td>
      </tr>
    </tbody>
  </table>

  <div class="section-title">Summary</div>
  <table class="summary">
    <tbody>
      <tr>
        <td><strong>Income</strong><br>{{ $money($summary['income_total'] ?? 0) }}</td>
        <td><strong>Expense</strong><br>{{ $money($summary['expense_total'] ?? 0) }}</td>
        <td><strong>Taxable</strong><br>{{ $money($summary['taxable_total'] ?? 0) }}</td>
        <td><strong>GST</strong><br>{{ $money($summary['gst_total'] ?? 0) }}</td>
        <td><strong>Net</strong><br>{{ $money($summary['net_total'] ?? 0) }}</td>
      </tr>
      <tr>
        <td><strong>Received GST</strong><br>{{ $money($summary['income_gst_total'] ?? 0) }}</td>
        <td><strong>Paid GST</strong><br>{{ $money($summary['expense_gst_total'] ?? 0) }}</td>
        <td><strong>Filing GST Amount</strong><br>{{ $money($summary['filing_gst_total'] ?? 0) }}</td>
        <td><strong>TDS</strong><br>{{ $money($summary['tds_total'] ?? 0) }}</td>
        <td></td>
      </tr>
    </tbody>
  </table>

  <div class="section-title">Profit &amp; Loss A/c — Tally Style</div>
  <table>
    <thead>
      <tr>
        <th>Particulars</th>
        <th class="text-end">Amount</th>
        <th class="text-end">% of Sales</th>
      </tr>
    </thead>
    <tbody>
      <tr><th colspan="3">Trading Account</th></tr>
      @forelse ($tallyProfitAndLoss['direct_income_accounts'] as $account)
        <tr><td>{{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($accountPercent($account->balance), 2) }}%</td></tr>
      @empty
        <tr><td colspan="3">No direct income postings.</td></tr>
      @endforelse
      @foreach ($tallyProfitAndLoss['direct_expense_accounts'] as $account)
        <tr><td>Less: {{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($accountPercent($account->balance), 2) }}%</td></tr>
      @endforeach
      <tr><th>{{ $tallyProfitAndLoss['gross_result_label'] }}</th><th class="text-end">{{ $money(abs($tallyProfitAndLoss['gross_profit'])) }}</th><th class="text-end">{{ number_format(abs((float) $tallyProfitAndLoss['gross_profit_percent']), 2) }}%</th></tr>
      <tr><th colspan="3">Income Statement</th></tr>
      @foreach ($tallyProfitAndLoss['indirect_income_accounts'] as $account)
        <tr><td>Add: {{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($accountPercent($account->balance), 2) }}%</td></tr>
      @endforeach
      @foreach ($tallyProfitAndLoss['indirect_expense_accounts'] as $account)
        <tr><td>Less: {{ $account->name }}</td><td class="text-end">{{ $money($account->balance) }}</td><td class="text-end">{{ number_format($accountPercent($account->balance), 2) }}%</td></tr>
      @endforeach
      <tr><th>{{ $tallyProfitAndLoss['result_label'] }}</th><th class="text-end">{{ $money(abs($tallyProfitAndLoss['net_profit'])) }}</th><th class="text-end">{{ number_format(abs((float) $tallyProfitAndLoss['net_profit_percent']), 2) }}%</th></tr>
    </tbody>
  </table>

  <div class="section-title">Current Payment Balances</div>
  <table>
    <thead>
      <tr>
        <th>Account</th>
        <th class="text-end">Opening</th>
        <th class="text-end">Journal Activity</th>
        <th class="text-end">Current</th>
      </tr>
    </thead>
    <tbody>
      @foreach (($balances['accounts'] ?? []) as $account)
        <tr>
          <td>{{ $account['name'] }}</td>
          <td class="text-end">{{ number_format((float) $account['opening_balance'], 2) }}</td>
          <td class="text-end">{{ number_format((float) $account['journal_balance'], 2) }}</td>
          <td class="text-end">{{ number_format((float) $account['current_balance'], 2) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="section-title">Branch Wise Income & Expense</div>
  <table>
    <thead>
      <tr>
        <th>Branch</th>
        <th class="text-end">Income</th>
        <th class="text-end">Expense</th>
        <th class="text-end">GST</th>
        <th class="text-end">Net</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($branchWise as $branch)
        <tr>
          <td>{{ $branch->branch_name }}</td>
          <td class="text-end">{{ number_format((float) $branch->income_total, 2) }}</td>
          <td class="text-end">{{ number_format((float) $branch->expense_total, 2) }}</td>
          <td class="text-end">{{ number_format((float) $branch->gst_total, 2) }}</td>
          <td class="text-end">{{ number_format((float) $branch->net_total, 2) }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="5" class="text-center">No branch data found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <div class="section-title">Party / Vendor Wise Summary</div>
  <table>
    <thead>
      <tr>
        <th>Party / Vendor</th>
        <th class="text-end">Income</th>
        <th class="text-end">Expense</th>
        <th class="text-end">GST</th>
        <th class="text-end">TDS</th>
        <th class="text-end">Net</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($partyWise as $party)
        <tr>
          <td>{{ $party->party_name }}</td>
          <td class="text-end">{{ number_format((float) $party->income_total, 2) }}</td>
          <td class="text-end">{{ number_format((float) $party->expense_total, 2) }}</td>
          <td class="text-end">{{ number_format((float) $party->gst_total, 2) }}</td>
          <td class="text-end">{{ number_format((float) $party->tds_total, 2) }}</td>
          <td class="text-end">{{ number_format((float) $party->net_total, 2) }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="6" class="text-center">No party or vendor totals found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <div class="section-title">Accounting Entries</div>
  <table>
    <thead>
      <tr>
        <th>Date</th>
        <th>Source</th>
        <th>Reference No</th>
        <th>Branch</th>
        <th>Type</th>
        <th>Category</th>
        <th>Ledger</th>
        <th>Payment Account</th>
        <th>Party / Vendor</th>
        <th>Receiver GSTIN</th>
        <th>Mode</th>
        <th>Reference</th>
        <th class="text-end">Taxable</th>
        <th class="text-end">GST %</th>
        <th class="text-end">GST</th>
        <th class="text-end">TDS</th>
        <th class="text-end">Net</th>
        <th class="text-end">Amount</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($rows as $row)
        <tr>
          <td>{{ optional($row->entry_date)->format('d-m-Y') }}</td>
          <td>{{ $row->entry_source_label }}</td>
          <td>{{ $row->voucher_no }}</td>
          <td>{{ $row->branch_name }}</td>
          <td>{{ ucfirst($row->type) }}</td>
          <td>{{ $row->category_label }}</td>
          <td>{{ $row->ledger_name }}</td>
          <td>{{ $row->payment_account_name }}</td>
          <td>{{ $row->party_name }}</td>
          <td>{{ $row->receiver_gstin }}</td>
          <td>{{ strtoupper($row->payment_mode ?: '-') }}</td>
          <td>{{ $row->reference_number }}</td>
          <td class="text-end">{{ number_format((float) $row->effective_taxable_amount, 2) }}</td>
          <td class="text-end">{{ number_format((float) $row->effective_gst_percent, 2) }}</td>
          <td class="text-end">{{ number_format((float) $row->effective_gst_amount, 2) }}</td>
          <td class="text-end">{{ number_format((float) ($row->effective_tds_amount ?? 0), 2) }}</td>
          <td class="text-end">{{ number_format(max(0, (float) $row->amount - (float) ($row->effective_tds_amount ?? 0)), 2) }}</td>
          <td class="text-end">{{ number_format((float) $row->amount, 2) }}</td>
        </tr>
      @empty
        <tr>
          <td colspan="18" class="text-center">No accounting data found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</body>

</html>
