@extends('layouts/layoutMaster')

@section('title', 'Invoice Report')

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
          <div><h4 class="mb-1">Invoice Report</h4><p class="text-muted mb-0">A paginated invoice register with product, category, payment, and marketing filters.</p></div>
          <div class="d-flex flex-wrap gap-2"><a class="btn btn-label-success" href="{{ route('admin.reports.invoices.excel', $exportQuery) }}">Excel</a><a class="btn btn-label-info" href="{{ route('admin.reports.invoices.csv', $exportQuery) }}">CSV</a><a class="btn btn-label-danger" href="{{ route('admin.reports.invoices.pdf', $exportQuery) }}">PDF</a><a class="btn btn-label-dark" target="_blank" href="{{ route('admin.reports.invoices.print', $exportQuery) }}">Print</a></div>
        </div>
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-2"><label class="form-label">From Date</label><input type="date" name="from_date" class="form-control" value="{{ $filters['from_date'] }}"></div>
            <div class="col-md-2"><label class="form-label">To Date</label><input type="date" name="to_date" class="form-control" value="{{ $filters['to_date'] }}"></div>
            <div class="col-md-2"><label class="form-label">Invoice Number</label><input type="search" name="invoice_number" class="form-control" value="{{ $filters['invoice_number'] }}"></div>
            <div class="col-md-3"><label class="form-label">Customer</label><input type="search" name="customer" class="form-control" value="{{ $filters['customer'] }}" placeholder="Name, phone, or email"></div>
            <div class="col-md-3"><label class="form-label">Marketing Person</label><select name="marketing_person_id" class="form-select"><option value="">All people</option>@foreach($people as $person)<option value="{{ $person->id }}" @selected((string)$filters['marketing_person_id'] === (string)$person->id)>{{ $person->name }} ({{ $person->employee_id }})</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Payment Method</label><select name="payment_method" class="form-select"><option value="">All methods</option>@foreach(['CASH','UPI','CARD','ONLINE','BANK_TRANSFER','CHEQUE','OTHER','CREDIT'] as $mode)<option value="{{ $mode }}" @selected($filters['payment_method'] === $mode)>{{ str_replace('_',' ',$mode) }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Invoice Status</label><select name="invoice_status" class="form-select"><option value="">All statuses</option>@foreach(['draft','sent','paid','cancelled','returned'] as $status)<option value="{{ $status }}" @selected($filters['invoice_status'] === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Payment Status</label><select name="payment_status" class="form-select"><option value="">All statuses</option>@foreach(['unpaid','partial','paid','overdue'] as $status)<option value="{{ $status }}" @selected($filters['payment_status'] === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Category</label><select name="category_id" class="form-select"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string)$filters['category_id'] === (string)$category->id)>{{ $category->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Item / Product</label><input type="search" name="product" class="form-control" value="{{ $filters['product'] }}" placeholder="Item name or model"></div>
            <div class="col-md-3"><label class="form-label">Item Type</label><select name="item_type" class="form-select"><option value="">All</option><option value="domestic" @selected($filters['item_type'] === 'domestic')>Domestic</option><option value="professional" @selected($filters['item_type'] === 'professional')>Professional</option></select></div>
            <div class="col-12 d-flex gap-2"><button type="submit" class="btn btn-primary">Apply Filters</button><a class="btn btn-label-secondary" href="{{ route('admin.reports.invoices') }}">Reset</a></div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Date</th><th>Invoice</th><th>Customer</th><th>Marketing Person</th><th>Item Type</th><th class="text-end">Taxable</th><th class="text-end">Tax</th><th class="text-end">Total</th><th class="text-end">Cash Discount</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Payment</th><th>Statuses</th><th class="text-end">Actions</th></tr></thead>
        <tbody>@forelse($invoices as $invoice)
          @php
            $params = ['invoice' => $invoice->id];
          @endphp
          <tr><td>{{ optional($invoice->document_date)->format('d-m-Y') }}</td><td><a class="fw-semibold" href="{{ route('admin.invoices.show', $params) }}">{{ $invoice->document_no }}</a><div class="small text-muted">{{ $invoice->branch?->name ?: '-' }}</div></td><td>{{ $invoice->customer_name }}</td><td>{{ $invoice->marketingPerson?->name ?: ($invoice->marketing_person_name ?: ($invoice->marketer_id ?: '-')) }}</td><td>{{ ucfirst($invoice->invoice_format ?: 'professional') }}</td><td class="text-end">{{ $money($invoice->taxable_amount) }}</td><td class="text-end">{{ $money($invoice->tax_total) }}</td><td class="text-end fw-semibold">{{ $money($invoice->grand_total) }}</td><td class="text-end">{{ (float)$invoice->cash_discount > 0 ? $money($invoice->cash_discount) : '-' }}</td><td class="text-end text-success">{{ $money($invoice->paid_amount) }}</td><td class="text-end text-danger">{{ $money($invoice->pending_amount) }}</td><td>{{ str_replace('_',' ',strtoupper($invoice->payment_mode ?: '-')) }}</td><td><span class="badge bg-label-secondary">{{ strtoupper($invoice->payment_status ?: '-') }}</span><div class="small text-muted mt-1">{{ strtoupper($invoice->status ?: '-') }}</div></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-icon btn-label-primary" title="View" href="{{ route('admin.invoices.show', $params) }}"><i class="icon-base ti tabler-eye"></i></a><a class="btn btn-sm btn-icon btn-label-dark" title="Print" target="_blank" href="{{ route('admin.invoices.print', $params) }}"><i class="icon-base ti tabler-printer"></i></a><a class="btn btn-sm btn-icon btn-label-danger" title="Download PDF" href="{{ route('admin.invoices.pdf', $params) }}"><i class="icon-base ti tabler-file-type-pdf"></i></a>@if($invoice->customer_email)<form class="d-inline" method="POST" action="{{ route('admin.invoices.email', $params) }}">@csrf<button class="btn btn-sm btn-icon btn-label-success" title="Send Email"><i class="icon-base ti tabler-mail"></i></button></form>@endif</td></tr>
        @empty<tr><td colspan="14" class="text-center text-muted py-5">No invoices found.</td></tr>@endforelse</tbody>
      </table></div>@if($invoices->hasPages())<div class="card-body border-top">{{ $invoices->links() }}</div>@endif</div>
    </div>
  </div>
@endsection
