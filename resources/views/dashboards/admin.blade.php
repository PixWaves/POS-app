@php
  use Illuminate\Support\Str;
  $configData = Helper::appClasses();

  $currencySymbol = $currencySymbol ?? auth()->user()->business?->currency_symbol ?? html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
  $rolePrefix = $rolePrefix ?? 'admin';

  $dashboard = $dashboard ?? [];
  $monthlySales = $monthlySales ?? [];
  $paymentModeSummary = $paymentModeSummary ?? [];
  $topProducts = $topProducts ?? [];
  $lowStockProducts = $lowStockProducts ?? [];
  $recentInvoices = $recentInvoices ?? [];
  $stateCollections = $stateCollections ?? [];

  $d = array_merge(
      [
          'today_sales' => 0,
          'month_sales' => 0,
          'total_invoices' => 0,
          'paid_invoices' => 0,
          'unpaid_invoices' => 0,
          'partial_invoices' => 0,
          'total_quotations' => 0,
          'total_proforma' => 0,
          'products_count' => 0,
          'customers_count' => 0,
          'low_stock_count' => 0,
          'out_of_stock_count' => 0,
          'stock_value' => 0,
          'pending_amount' => 0,
          'collected_amount' => 0,
          'avg_order_value' => 0,
          'amc_total_count' => 0,
          'amc_active_count' => 0,
          'amc_amount_total' => 0,
          'amc_active_amount' => 0,
          'amc_due_soon_count' => 0,
      ],
      $dashboard,
  );
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Dashboard - POS Overview')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/apex-charts/apex-charts.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/apex-charts/apexcharts.js'])
@endsection

@section('content')
  <div class="row g-6">
    <div class="col-12">
      <div class="card bg-primary text-white">
        <div class="card-body">
          <div class="row align-items-center">
            <div class="col-lg-8">
              <h4 class="text-white mb-2">POS & Billing Dashboard</h4>
              <p class="mb-4 opacity-75">
                Live business summary for sales, invoices, payments, quotations, proforma invoices and stock movement.
              </p>
              <div class="d-flex flex-wrap gap-3">
                <div class="bg-white bg-opacity-10 rounded px-4 py-3">
                  <small class="d-block opacity-75">Today Sales</small>
                  <h5 class="text-white mb-0">{{ $currencySymbol }}{{ number_format((float) $d['today_sales'], 2) }}</h5>
                </div>
                <div class="bg-white bg-opacity-10 rounded px-4 py-3">
                  <small class="d-block opacity-75">This Month</small>
                  <h5 class="text-white mb-0">{{ $currencySymbol }}{{ number_format((float) $d['month_sales'], 2) }}</h5>
                </div>
                <div class="bg-white bg-opacity-10 rounded px-4 py-3">
                  <small class="d-block opacity-75">Collected</small>
                  <h5 class="text-white mb-0">{{ $currencySymbol }}{{ number_format((float) $d['collected_amount'], 2) }}
                  </h5>
                </div>
                <div class="bg-white bg-opacity-10 rounded px-4 py-3">
                  <small class="d-block opacity-75">Pending</small>
                  <h5 class="text-white mb-0">{{ $currencySymbol }}{{ number_format((float) $d['pending_amount'], 2) }}
                  </h5>
                </div>
              </div>
            </div>
            <div class="col-lg-4 text-center d-none d-lg-block">
              <img src="{{ asset('assets/img/illustrations/card-website-analytics-1.png') }}" alt="dashboard"
                height="170">
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="text-body mb-1">Total Invoices</p>
              <h4 class="mb-1">{{ number_format((int) $d['total_invoices']) }}</h4>
              <small class="text-success">Paid: {{ number_format((int) $d['paid_invoices']) }}</small>
            </div>
            <span class="badge bg-label-primary rounded p-2"><i
                class="icon-base ti tabler-file-invoice icon-md"></i></span>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="text-body mb-1">Quotation / Proforma</p>
              <h4 class="mb-1">{{ number_format((int) $d['total_quotations']) }} /
                {{ number_format((int) $d['total_proforma']) }}</h4>
              <small class="text-body-secondary">Draft pipeline documents</small>
            </div>
            <span class="badge bg-label-info rounded p-2"><i class="icon-base ti tabler-files icon-md"></i></span>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="text-body mb-1">Products / Customers</p>
              <h4 class="mb-1">{{ number_format((int) $d['products_count']) }} /
                {{ number_format((int) $d['customers_count']) }}</h4>
              <small class="text-body-secondary">Master records</small>
            </div>
            <span class="badge bg-label-success rounded p-2"><i class="icon-base ti tabler-package icon-md"></i></span>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="text-body mb-1">AMC Subscriptions</p>
              <h4 class="mb-1">{{ number_format((int) $d['amc_active_count']) }} / {{ number_format((int) $d['amc_total_count']) }}</h4>
              <small class="text-body-secondary">Amount {{ $currencySymbol }}{{ number_format((float) $d['amc_amount_total'], 2) }} · Due soon {{ number_format((int) $d['amc_due_soon_count']) }}</small>
            </div>
            <span class="badge bg-label-warning rounded p-2"><i class="icon-base ti tabler-calendar-repeat icon-md"></i></span>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-3 col-md-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <p class="text-body mb-1">Stock Alerts</p>
              <h4 class="mb-1">{{ number_format((int) $d['low_stock_count']) }} Low /
                {{ number_format((int) $d['out_of_stock_count']) }} Out</h4>
              <small class="text-danger">Reorder attention needed</small>
            </div>
            <span class="badge bg-label-warning rounded p-2"><i
                class="icon-base ti tabler-alert-triangle icon-md"></i></span>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-8">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-1">Monthly Sales</h5>
            <p class="mb-0 text-body-secondary">Invoice sales trend for the last 12 months</p>
          </div>
          <span class="badge bg-label-primary">Average Order:
            {{ $currencySymbol }}{{ number_format((float) $d['avg_order_value'], 2) }}</span>
        </div>
        <div class="card-body">
          <div id="monthlySalesChart" style="min-height: 320px;"></div>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-1">Payment Status</h5>
          <p class="mb-0 text-body-secondary">Invoice payment split</p>
        </div>
        <div class="card-body">
          @php
            $totalStatus = max(
                1,
                (int) $d['paid_invoices'] + (int) $d['unpaid_invoices'] + (int) $d['partial_invoices'],
            );
            $paidPct = round(($d['paid_invoices'] / $totalStatus) * 100);
            $partialPct = round(($d['partial_invoices'] / $totalStatus) * 100);
            $unpaidPct = round(($d['unpaid_invoices'] / $totalStatus) * 100);
          @endphp

          <div class="mb-4">
            <div class="d-flex justify-content-between mb-1"><span>Paid</span><span>{{ $d['paid_invoices'] }}</span>
            </div>
            <div class="progress" style="height: 8px;">
              <div class="progress-bar bg-success" style="width: {{ $paidPct }}%"></div>
            </div>
          </div>
          <div class="mb-4">
            <div class="d-flex justify-content-between mb-1">
              <span>Partial</span><span>{{ $d['partial_invoices'] }}</span>
            </div>
            <div class="progress" style="height: 8px;">
              <div class="progress-bar bg-warning" style="width: {{ $partialPct }}%"></div>
            </div>
          </div>
          <div class="mb-4">
            <div class="d-flex justify-content-between mb-1"><span>Unpaid</span><span>{{ $d['unpaid_invoices'] }}</span>
            </div>
            <div class="progress" style="height: 8px;">
              <div class="progress-bar bg-danger" style="width: {{ $unpaidPct }}%"></div>
            </div>
          </div>

          <hr>

          <div class="d-flex justify-content-between mb-2">
            <span>Stock Value</span>
            <strong>{{ $currencySymbol }}{{ number_format((float) ($summary['total_value'] ?? 0), 2) }}</strong>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span>Collected Amount</span>
            <strong
              class="text-success">{{ $currencySymbol }}{{ number_format((float) $d['collected_amount'], 2) }}</strong>
          </div>
          <div class="d-flex justify-content-between">
            <span>Pending Amount</span>
            <strong
              class="text-danger">{{ $currencySymbol }}{{ number_format((float) $d['pending_amount'], 2) }}</strong>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-4 col-md-6">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-1">Collection by Payment Mode</h5>
          <p class="mb-0 text-body-secondary">Based on invoice payment mode</p>
        </div>
        <div class="card-body">
          @forelse($paymentModeSummary as $row)
            @php
              $amount = (float) ($row['amount'] ?? 0);
              $percentage = (float) ($row['percentage'] ?? 0);
            @endphp
            <div class="mb-4">
              <div class="d-flex justify-content-between mb-1">
                <span>{{ strtoupper($row['payment_mode'] ?? 'N/A') }}</span>
                <strong>{{ $currencySymbol }}{{ number_format($amount, 2) }}</strong>
              </div>
              <div class="progress" style="height: 8px;">
                <div class="progress-bar" style="width: {{ min(100, $percentage) }}%"></div>
              </div>
              <small class="text-body-secondary">{{ number_format($percentage, 2) }}%</small>
            </div>
          @empty
            <p class="text-body-secondary mb-0">No payment summary available.</p>
          @endforelse
        </div>
      </div>
    </div>

    <div class="col-xl-4 col-md-6">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-1">State Wise Collection</h5>
          <p class="mb-0 text-body-secondary">Top billing states</p>
        </div>
        <div class="card-body">
          @forelse($stateCollections as $state)
            <div class="d-flex justify-content-between align-items-center mb-4">
              <div>
                <h6 class="mb-0">{{ $state['state'] ?? 'Unknown' }}</h6>
                <small class="text-body-secondary">{{ $state['count'] ?? 0 }} invoices</small>
              </div>
              <strong>{{ $currencySymbol }}{{ number_format((float) ($state['amount'] ?? 0), 2) }}</strong>
            </div>
          @empty
            <p class="text-body-secondary mb-0">No state collection data available.</p>
          @endforelse
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-1">Top Selling Products</h5>
            <p class="mb-0 text-body-secondary">Based on invoice quantity</p>
          </div>
          <a href="{{ route($rolePrefix . '.inventory.items.index') }}" class="btn btn-sm btn-primary">View
            Products</a>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Product</th>
                <th>Model No</th>
                <th class="text-end">Qty Sold</th>
                <th class="text-end">Sales</th>
              </tr>
            </thead>
            <tbody>
              @forelse($topProducts as $item)
                <tr>
                  <td>{{ $item->name ?? '-' }}</td>
                  <td>{{ $item->model_no ?? '-' }}</td>
                  <td class="text-end">{{ number_format((float) ($item->qty_sold ?? 0), 0) }}</td>
                  <td class="text-end">{{ $currencySymbol }}{{ number_format((float) ($item->sales_amount ?? 0), 2) }}
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center text-body-secondary py-4">No top product data found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-1">Low / Out of Stock Items</h5>
            <p class="mb-0 text-body-secondary">Immediate stock attention list</p>
          </div>
          <a href="{{ route($rolePrefix . '.inventory.tracker') }}" class="btn btn-sm btn-warning">Open Tracker</a>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Product</th>
                <th>Model</th>
                <th class="text-end">Current Stock</th>
                <th class="text-end">Reorder Level</th>
              </tr>
            </thead>
            <tbody>
              @forelse($lowStockProducts as $item)
                <tr>
                  <td>
                    {{ $item->name ?? '-' }}
                    @if ((float) ($item->current_stock ?? 0) <= 0)
                      <span class="badge bg-label-danger ms-2">Out</span>
                    @else
                      <span class="badge bg-label-warning ms-2">Low</span>
                    @endif
                  </td>
                  <td>{{ $item->model_no ?? '-' }}</td>
                  <td class="text-end">{{ number_format((float) ($item->current_stock ?? 0), 0) }}</td>
                  <td class="text-end">{{ number_format((float) ($item->reorder_level ?? 0), 0) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center text-body-secondary py-4">No low stock items found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div>
            <h5 class="mb-1">Recent Invoices</h5>
            <p class="mb-0 text-body-secondary">Latest created invoices with payment status</p>
          </div>
          <a href="{{ route($rolePrefix . '.invoices.index') }}" class="btn btn-sm btn-primary">View All</a>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead>
              <tr>
                <th>Invoice No</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Payment Mode</th>
                <th>Status</th>
                <th class="text-end">Total</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Balance</th>
              </tr>
            </thead>
            <tbody>
              @forelse($recentInvoices as $invoice)
                @php
                  $status = strtoupper($invoice->payment_status ?? 'UNPAID');
                  $badge = match ($status) {
                      'PAID' => 'success',
                      'PARTIAL' => 'warning',
                      default => 'danger',
                  };
                @endphp
                <tr>
                  <td>
                    <a href="{{ route($rolePrefix . '.invoices.show', $rolePrefix === 'admin' ? ['invoice' => $invoice->id] : ['branch' => $invoice->branch_id ?: $activeBranchId, 'invoice' => $invoice->id]) }}" class="fw-medium">
                      {{ $invoice->invoice_no ?? 'INV-' . $invoice->id }}
                    </a>
                  </td>
                  <td>
                    {{ optional($invoice->invoice_date)->format('d-m-Y') ?? optional($invoice->created_at)->format('d-m-Y') }}
                  </td>
                  <td>{{ $invoice->customer_name ?? '-' }}</td>
                  <td>{{ strtoupper($invoice->payment_mode ?? '-') }}</td>
                  <td><span class="badge bg-label-{{ $badge }}">{{ $status }}</span></td>
                  <td class="text-end">
                    {{ $currencySymbol }}{{ number_format((float) ($invoice->grand_total ?? 0), 2) }}</td>
                  <td class="text-end">
                    {{ $currencySymbol }}{{ number_format((float) ($invoice->paid_amount ?? 0), 2) }}</td>
                  <td class="text-end">
                    {{ $currencySymbol }}{{ number_format((float) (($invoice->grand_total ?? 0) - ($invoice->paid_amount ?? 0)), 2) }}
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="text-center text-body-secondary py-4">No recent invoices found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('page-script')
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const monthlySales = @json($monthlySales);
      const monthlySalesLabels = monthlySales.map(item => item.label ?? '');
      const monthlySalesValues = monthlySales.map(item => Number(item.amount ?? 0));

      const salesChartEl = document.querySelector('#monthlySalesChart');
      if (salesChartEl && typeof ApexCharts !== 'undefined') {
        const salesChart = new ApexCharts(salesChartEl, {
          chart: {
            type: 'bar',
            height: 320,
            toolbar: {
              show: false
            }
          },
          series: [{
            name: 'Sales',
            data: monthlySalesValues
          }],
          xaxis: {
            categories: monthlySalesLabels
          },
          dataLabels: {
            enabled: false
          },
          stroke: {
            curve: 'smooth',
            width: 2
          },
          plotOptions: {
            bar: {
              borderRadius: 6,
              columnWidth: '45%'
            }
          },
          grid: {
            strokeDashArray: 5
          },
          tooltip: {
            y: {
              formatter: function(val) {
                return '{{ $currencySymbol }}' + Number(val).toFixed(2);
              }
            }
          }
        });
        salesChart.render();
      }
    });
  </script>
@endpush
