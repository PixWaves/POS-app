@extends('layouts/layoutMaster')

@section('title', 'Dealer Sales Report')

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
          <div><h4 class="mb-1">Dealer Sales Report</h4><p class="text-muted mb-0">Invoice-level dealer sales, collections, outstanding balances, and item-type split.</p></div>
          <div class="d-flex flex-wrap gap-2"><a class="btn btn-label-success" href="{{ route('admin.reports.dealer-sales.excel', $exportQuery) }}">Excel</a><a class="btn btn-label-info" href="{{ route('admin.reports.dealer-sales.csv', $exportQuery) }}">CSV</a><a class="btn btn-label-danger" href="{{ route('admin.reports.dealer-sales.pdf', $exportQuery) }}">PDF</a><a class="btn btn-label-dark" target="_blank" href="{{ route('admin.reports.dealer-sales.print', $exportQuery) }}">Print</a></div>
        </div>
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-2"><label class="form-label">From Date</label><input type="date" name="from_date" class="form-control" value="{{ $filters['from_date'] }}"></div>
            <div class="col-md-2"><label class="form-label">To Date</label><input type="date" name="to_date" class="form-control" value="{{ $filters['to_date'] }}"></div>
            <div class="col-md-3"><label class="form-label">Dealer</label><select name="dealer_id" class="form-select"><option value="">All dealers</option>@foreach($dealers as $dealer)<option value="{{ $dealer->id }}" @selected((string)$filters['dealer_id'] === (string)$dealer->id)>{{ $dealer->dealer_code }} - {{ $dealer->business_name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Customer</label><input type="search" name="customer" class="form-control" value="{{ $filters['customer'] }}" placeholder="Name or phone"></div>
            <div class="col-md-2"><label class="form-label">Item Type</label><select name="item_type" class="form-select"><option value="">All</option><option value="domestic" @selected($filters['item_type'] === 'domestic')>Domestic</option><option value="professional" @selected($filters['item_type'] === 'professional')>Professional</option></select></div>
            <div class="col-md-3"><label class="form-label">Marketing Person</label><select name="marketing_person_id" class="form-select"><option value="">All people</option>@foreach($people as $person)<option value="{{ $person->id }}" @selected((string)$filters['marketing_person_id'] === (string)$person->id)>{{ $person->name }} ({{ $person->employee_id }})</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Marketing Team</label><select name="team" class="form-select"><option value="">All teams</option>@foreach($teams as $team)<option value="{{ $team }}" @selected($filters['team'] === $team)>{{ $team }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Invoice Status</label><select name="invoice_status" class="form-select"><option value="">All statuses</option>@foreach(['draft','sent','paid','cancelled','returned'] as $status)<option value="{{ $status }}" @selected($filters['invoice_status'] === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Payment Status</label><select name="payment_status" class="form-select"><option value="">All statuses</option>@foreach(['unpaid','partial','paid','overdue'] as $status)<option value="{{ $status }}" @selected($filters['payment_status'] === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-primary">Apply Filters</button><a class="btn btn-label-secondary" href="{{ route('admin.reports.dealer-sales') }}">Reset</a></div>
          </form>
        </div>
      </div>
    </div>

    @foreach ([['Total Dealer Sales',$summary->total_sales,'primary'],['Invoice Count',$summary->invoice_count,'secondary'],['Paid Amount',$summary->paid_amount,'success'],['Outstanding',$summary->outstanding_amount,'danger'],['Domestic Sales',$summary->domestic_sales,'info'],['Professional Sales',$summary->professional_sales,'warning']] as [$label,$value,$color])
      <div class="col-md-6 col-xl"><div class="card h-100"><div class="card-body"><div class="text-muted mb-1">{{ $label }}</div><h4 class="mb-0 text-{{ $color }}">{{ $label === 'Invoice Count' ? number_format((int)$value) : $money($value) }}</h4></div></div></div>
    @endforeach

    <div class="col-12"><div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead><tr><th>Dealer</th><th>Invoice</th><th>Date</th><th>Customer</th><th>Sales Person</th><th>Item Type</th><th class="text-end">Taxable</th><th class="text-end">Tax</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Payment</th></tr></thead>
      <tbody>@forelse($invoices as $invoice)<tr><td><span class="fw-semibold">{{ $invoice->dealer?->business_name ?: '-' }}</span><div class="small text-muted">{{ $invoice->dealer?->dealer_code }}</div></td><td><a href="{{ route('admin.invoices.show', $invoice) }}">{{ $invoice->document_no }}</a></td><td>{{ optional($invoice->document_date)->format('d-m-Y') }}</td><td>{{ $invoice->customer_name }}</td><td>{{ $invoice->marketingPerson?->name ?: ($invoice->marketing_person_name ?: '-') }}</td><td><span class="badge bg-label-{{ $invoice->invoice_format === 'domestic' ? 'info' : 'primary' }}">{{ ucfirst($invoice->invoice_format ?: 'professional') }}</span></td><td class="text-end">{{ $money($invoice->taxable_amount) }}</td><td class="text-end">{{ $money($invoice->tax_total) }}</td><td class="text-end fw-semibold">{{ $money($invoice->grand_total) }}</td><td class="text-end text-success">{{ $money($invoice->paid_amount) }}</td><td class="text-end text-danger">{{ $money($invoice->pending_amount) }}</td><td>{{ ucfirst($invoice->payment_status ?: 'unpaid') }}</td></tr>@empty<tr><td colspan="12" class="text-center text-muted py-5">No dealer sales found.</td></tr>@endforelse</tbody>
    </table></div>@if(method_exists($invoices, 'links') && $invoices->hasPages())<div class="card-body border-top">{{ $invoices->links() }}</div>@endif</div></div>
  </div>
@endsection
