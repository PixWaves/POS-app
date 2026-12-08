@php
  $money = fn($value) => number_format((float) $value, 2);
  $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
  $rolePrefix = $rolePrefix ?? 'admin';
  $financeRole = in_array($rolePrefix, ['admin', 'accounts', 'auditor', 'directors'], true);
  $billingRole = $rolePrefix === 'billing';
@endphp

<div class="row g-4">
  @if ($billingRole)
    <div class="col-md-6 col-sm-6">
      <div class="card border border-success border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Today Received Cash</span>
          <h4 class="mb-0 text-success">{{ $currencySymbol }} {{ $money($dashboard['today_cash_collected'] ?? 0) }}</h4>
          <small class="text-muted">Cash payments received today only</small>
        </div>
      </div>
    </div>

    <div class="col-md-6 col-sm-6">
      <div class="card border border-warning border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Yesterday Cash Drawer</span>
          <h4 class="mb-0 text-warning">{{ $currencySymbol }} {{ $money($dashboard['yesterday_cash_collected'] ?? 0) }}</h4>
          <small class="text-muted">Use as cash drawer start amount</small>
        </div>
      </div>
    </div>
  @elseif ($financeRole)
    <div class="col-md-3 col-sm-6">
      <div class="card border border-success border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Today Cash Collected</span>
          <h4 class="mb-0 text-success">{{ $currencySymbol }} {{ $money($dashboard['today_cash_collected'] ?? 0) }}</h4>
        </div>
      </div>
    </div>

    <div class="col-md-3 col-sm-6">
      <div class="card border border-info border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Today Online Collected</span>
          <h4 class="mb-0 text-info">{{ $currencySymbol }} {{ $money($dashboard['today_online_collected'] ?? 0) }}</h4>
        </div>
      </div>
    </div>

    <div class="col-md-3 col-sm-6">
      <div class="card border border-success border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Current Cash Balance</span>
          <h4 class="mb-0 text-success">{{ $currencySymbol }} {{ $money($dashboard['current_cash_balance'] ?? 0) }}</h4>
        </div>
      </div>
    </div>

    <div class="col-md-3 col-sm-6">
      <div class="card border border-primary border-opacity-25">
        <div class="card-body">
          <span class="text-muted d-block mb-1">Current Online Balance</span>
          <h4 class="mb-0 text-primary">{{ $currencySymbol }} {{ $money($dashboard['current_online_balance'] ?? 0) }}</h4>
        </div>
      </div>
    </div>
  @endif

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Today Sales</span>
        <h4 class="mb-0">{{ $currencySymbol }} {{ $money($dashboard['today_sales'] ?? 0) }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Month Sales</span>
        <h4 class="mb-0">{{ $currencySymbol }} {{ $money($dashboard['month_sales'] ?? 0) }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Collected Amount</span>
        <h4 class="mb-0">{{ $currencySymbol }} {{ $money($dashboard['collected_amount'] ?? 0) }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Pending Amount</span>
        <h4 class="mb-0">{{ $currencySymbol }} {{ $money($dashboard['pending_amount'] ?? 0) }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Invoices</span>
        <h4 class="mb-0">{{ $dashboard['total_invoices'] ?? 0 }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Quotations</span>
        <h4 class="mb-0">{{ $dashboard['total_quotations'] ?? 0 }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Proforma</span>
        <h4 class="mb-0">{{ $dashboard['total_proforma'] ?? 0 }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Customers</span>
        <h4 class="mb-0">{{ $dashboard['customers_count'] ?? 0 }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Products</span>
        <h4 class="mb-0">{{ $dashboard['products_count'] ?? 0 }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Low Stock</span>
        <h4 class="mb-0">{{ $dashboard['low_stock_count'] ?? 0 }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Out Of Stock</span>
        <h4 class="mb-0">{{ $dashboard['out_of_stock_count'] ?? 0 }}</h4>
      </div>
    </div>
  </div>

  <div class="col-md-3 col-sm-6">
    <div class="card">
      <div class="card-body">
        <span class="text-muted d-block mb-1">Stock Value</span>
        <h4 class="mb-0">{{ $currencySymbol }} {{ $money($dashboard['stock_value'] ?? 0) }}</h4>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-xl-6">
    <div class="card border border-warning border-opacity-25">
      <div class="card-header">
        <h5 class="mb-0">Repeated Buyer Customers</h5>
        <small class="text-muted">Customers with 2 or more invoices this month</small>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Customer</th>
              <th class="text-end">Invoices</th>
              <th class="text-end">Purchase</th>
            </tr>
          </thead>
          <tbody>
            @forelse($repeatMonthlyCustomers ?? [] as $buyer)
              <tr class="table-warning">
                <td class="fw-semibold">{{ $buyer->name ?: '-' }}</td>
                <td class="text-end">{{ (int) $buyer->invoice_count }}</td>
                <td class="text-end">{{ $currencySymbol }} {{ $money($buyer->purchase_amount) }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="3" class="text-center py-4">No repeated customer buyers this month.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-6">
    <div class="card border border-info border-opacity-25">
      <div class="card-header">
        <h5 class="mb-0">Repeated Buyer Dealers</h5>
        <small class="text-muted">Dealers with 2 or more invoices this month</small>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Dealer</th>
              <th class="text-end">Invoices</th>
              <th class="text-end">Purchase</th>
            </tr>
          </thead>
          <tbody>
            @forelse($repeatMonthlyDealers ?? [] as $buyer)
              <tr class="table-info">
                <td class="fw-semibold">{{ $buyer->name ?: '-' }}</td>
                <td class="text-end">{{ (int) $buyer->invoice_count }}</td>
                <td class="text-end">{{ $currencySymbol }} {{ $money($buyer->purchase_amount) }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="3" class="text-center py-4">No repeated dealer buyers this month.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-xl-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Recent Invoices</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Document No</th>
              <th>Date</th>
              <th>Customer</th>
              <th>Payment</th>
              <th>Status</th>
              <th class="text-end">Grand Total</th>
            </tr>
          </thead>
          <tbody>
            @forelse($recentInvoices as $invoice)
              <tr>
                <td>{{ $invoice->document_no }}</td>
                <td>{{ \Carbon\Carbon::parse($invoice->document_date)->format('d-m-Y') }}</td>
                <td>{{ $invoice->customer_name }}</td>
                <td>{{ $invoice->payment_mode ?: '-' }}</td>
                <td>
                  <span
                    class="badge bg-label-{{ $invoice->payment_status === 'PAID' ? 'success' : ($invoice->payment_status === 'PARTIAL' ? 'warning' : 'danger') }}">
                    {{ $invoice->payment_status }}
                  </span>
                </td>
                <td class="text-end">{{ $currencySymbol }} {{ $money($invoice->grand_total) }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center py-4">No invoices found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0">Payment Summary</h5>
      </div>
      <div class="card-body">
        @forelse($paymentModeSummary as $item)
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h6 class="mb-0">{{ $item['payment_mode'] }}</h6>
              <small class="text-muted">{{ $item['count'] }} invoices</small>
            </div>
            <strong>{{ $currencySymbol }} {{ $money($item['amount']) }}</strong>
          </div>
        @empty
          <p class="text-muted mb-0">No payment summary available.</p>
        @endforelse
      </div>
    </div>
  </div>
</div>

<div class="row g-4 mt-1">
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0">Top Products</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Item</th>
              <th>Model</th>
              <th class="text-end">Qty Sold</th>
              <th class="text-end">Sales</th>
            </tr>
          </thead>
          <tbody>
            @forelse($topProducts as $product)
              <tr>
                <td>{{ $product->name }}</td>
                <td>{{ $product->model_no ?: '-' }}</td>
                <td class="text-end">{{ (int) $product->qty_sold }}</td>
                <td class="text-end">{{ $currencySymbol }} {{ $money($product->sales_amount) }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="text-center py-4">No product sales available.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-6">
    <div class="card">
      <div class="card-header">
        <h5 class="mb-0">Low Stock Products</h5>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Product</th>
              <th>Model</th>
              <th>Branch</th>
              <th class="text-end">Stock</th>
              <th class="text-end">Reorder</th>
            </tr>
          </thead>
          <tbody>
            @forelse($lowStockProducts as $item)
              <tr>
                <td>{{ $item->name }}</td>
                <td>{{ $item->model_no ?: '-' }}</td>
                <td>{{ $item->branch_name }}</td>
                <td class="text-end">{{ (int) $item->current_stock }}</td>
                <td class="text-end">{{ (int) $item->reorder_level }}</td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="text-center py-4">No low stock products found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
