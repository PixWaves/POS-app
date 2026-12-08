@extends('layouts/layoutMaster')

@section('title', 'Marketing Team Sales Report')

@section('content')
  @php
    $money = fn ($value) => \App\Support\MoneyFormat::display($value);
    $exportQuery = array_filter(request()->query(), fn ($value) => $value !== null && $value !== '');
  @endphp
  <div class="row g-4">
    <div class="col-12">@include('components.app-alerts')</div>
    <div class="col-12">
      <div class="card">
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between gap-3">
          <div><h4 class="mb-1">Marketing Team Sales Report</h4><p class="text-muted mb-0">Performance by marketing person and team, separated by Domestic and Professional sales.</p></div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-label-success" href="{{ route('admin.reports.marketing-sales.excel', $exportQuery) }}">Excel</a>
            <a class="btn btn-label-info" href="{{ route('admin.reports.marketing-sales.csv', $exportQuery) }}">CSV</a>
            <a class="btn btn-label-danger" href="{{ route('admin.reports.marketing-sales.pdf', $exportQuery) }}">PDF</a>
            <a class="btn btn-label-dark" target="_blank" href="{{ route('admin.reports.marketing-sales.print', $exportQuery) }}">Print</a>
          </div>
        </div>
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-2"><label class="form-label">Date From</label><input type="date" name="from_date" class="form-control" value="{{ $filters['from_date'] }}"></div>
            <div class="col-md-2"><label class="form-label">Date To</label><input type="date" name="to_date" class="form-control" value="{{ $filters['to_date'] }}"></div>
            <div class="col-md-3"><label class="form-label">Marketing Person</label><select name="marketing_person_id" class="form-select"><option value="">All people</option>@foreach($people as $person)<option value="{{ $person->id }}" @selected((string)$filters['marketing_person_id'] === (string)$person->id)>{{ $person->name }} ({{ $person->employee_id }}){{ $person->status ? '' : ' — Inactive' }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Marketing Team</label><select name="team" class="form-select"><option value="">All teams</option>@foreach($teams as $team)<option value="{{ $team }}" @selected($filters['team'] === $team)>{{ $team }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Customer</label><input type="search" name="customer" class="form-control" value="{{ $filters['customer'] }}" placeholder="Name or phone"></div>
            <div class="col-md-3"><label class="form-label">Dealer</label><select name="dealer_id" class="form-select"><option value="">All dealers</option>@foreach($dealers as $dealer)<option value="{{ $dealer->id }}" @selected((string)$filters['dealer_id'] === (string)$dealer->id)>{{ $dealer->dealer_code }} - {{ $dealer->business_name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Item Type</label><select name="item_type" class="form-select"><option value="">All</option><option value="domestic" @selected($filters['item_type'] === 'domestic')>Domestic</option><option value="professional" @selected($filters['item_type'] === 'professional')>Professional</option></select></div>
            <div class="col-md-3"><label class="form-label">Invoice Status</label><select name="invoice_status" class="form-select"><option value="">All statuses</option>@foreach(['draft','sent','paid','cancelled','returned'] as $status)<option value="{{ $status }}" @selected($filters['invoice_status'] === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Payment Status</label><select name="payment_status" class="form-select"><option value="">All statuses</option>@foreach(['unpaid','partial','paid','overdue'] as $status)<option value="{{ $status }}" @selected($filters['payment_status'] === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-md-6 d-flex align-items-end gap-2"><button class="btn btn-primary" type="submit">Apply Filters</button><a href="{{ route('admin.reports.marketing-sales') }}" class="btn btn-label-secondary">Reset</a></div>
          </form>
        </div>
      </div>
    </div>

    @foreach ([
      ['Total Sales', $summary->total_sales, 'primary'],
      ['Domestic Sales', $summary->domestic_sales, 'info'],
      ['Professional Sales', $summary->professional_sales, 'warning'],
      ['Total Collection', $summary->total_collection, 'success'],
      ['Outstanding Amount', $summary->outstanding_amount, 'danger'],
      ['Number of Customers', $summary->customer_count, 'info'],
      ['Number of Invoices', $summary->invoice_count, 'secondary'],
    ] as [$label, $value, $color])
      <div class="col-md-6 col-xl"><div class="card h-100"><div class="card-body"><div class="text-muted mb-1">{{ $label }}</div><h4 class="mb-0 text-{{ $color }}">{{ str_contains($label, 'Number') ? number_format((int)$value) : $money($value) }}</h4></div></div></div>
    @endforeach

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Marketing Person</th><th>Team</th><th class="text-end">Invoices</th><th class="text-end">Total Sales</th><th class="text-end">Domestic</th><th class="text-end">Professional</th><th class="text-end">Taxable</th><th class="text-end">Tax</th><th class="text-end">Discount</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th class="text-end">Cancelled / Returned</th></tr></thead>
            <tbody>
              @forelse($rows as $row)
                <tr><td><span class="fw-semibold">{{ $row->marketing_person_name }}</span><div class="small text-muted">{{ $row->employee_id ?: '-' }}</div></td><td>{{ $row->team ?: '-' }}</td><td class="text-end">{{ number_format($row->invoice_count) }}</td><td class="text-end fw-semibold">{{ $money($row->total_sales) }}</td><td class="text-end">{{ $money($row->domestic_sales) }}</td><td class="text-end">{{ $money($row->professional_sales) }}</td><td class="text-end">{{ $money($row->taxable_amount) }}</td><td class="text-end">{{ $money($row->tax_amount) }}</td><td class="text-end text-danger">{{ $money($row->discount_amount) }}</td><td class="text-end text-success">{{ $money($row->paid_amount) }}</td><td class="text-end text-danger">{{ $money($row->balance_amount) }}</td><td class="text-end">{{ $money($row->cancelled_returned_amount) }}</td></tr>
              @empty<tr><td colspan="12" class="text-center text-muted py-5">No marketing sales data found.</td></tr>@endforelse
            </tbody>
          </table>
        </div>
        @if(method_exists($rows, 'links') && $rows->hasPages())<div class="card-body border-top">{{ $rows->links() }}</div>@endif
      </div>
    </div>
  </div>
@endsection
