@extends('layouts/layoutMaster')

@section('title', 'Deleted Invoices')

@section('content')
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <h4 class="mb-1">Deleted Invoices</h4>
      <p class="text-body-secondary mb-0">Admin audit history for soft-deleted tax and proforma invoices.</p>
    </div>
  </div>

  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.deleted-invoices.index') }}" class="row g-3 align-items-end">
        <div class="col-md-5">
          <label class="form-label" for="deleted-invoice-search">Invoice number</label>
          <input id="deleted-invoice-search" type="search" name="search" value="{{ request('search') }}"
            class="form-control" placeholder="Search invoice number">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="deleted-invoice-type">Invoice type</label>
          <select id="deleted-invoice-type" name="type" class="form-select">
            <option value="">All invoice types</option>
            <option value="tax_invoice" @selected(request('type') === 'tax_invoice')>Tax Invoice</option>
            <option value="proforma_invoice" @selected(request('type') === 'proforma_invoice')>Proforma Invoice</option>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button class="btn btn-primary" type="submit"><i class="icon-base ti tabler-search me-1"></i>Filter</button>
          <a class="btn btn-label-secondary" href="{{ route('admin.deleted-invoices.index') }}">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Invoice Number</th>
            <th>Type</th>
            <th>Branch</th>
            <th>Deleted By</th>
            <th>Deleted At</th>
            <th>Reason</th>
            <th>Stock Restoration</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($records as $record)
            @php($restoredLines = collect($record->restored_stock_details ?? []))
            <tr>
              <td class="fw-semibold">{{ $record->invoice_number }}</td>
              <td>
                <span class="badge bg-label-{{ $record->invoice_type === 'tax_invoice' ? 'primary' : 'info' }}">
                  {{ $record->invoice_type === 'tax_invoice' ? 'Tax Invoice' : 'Proforma Invoice' }}
                </span>
              </td>
              <td>{{ $record->branch?->name ?: '-' }}</td>
              <td>{{ $record->deleter?->name ?: 'Deleted user' }}</td>
              <td>{{ $record->deleted_on?->format('d/m/Y h:i A') ?: '-' }}</td>
              <td style="min-width: 220px">{{ \Illuminate\Support\Str::limit($record->deletion_reason, 90) }}</td>
              <td>
                @if ($restoredLines->isNotEmpty())
                  <span class="badge bg-label-success">{{ $restoredLines->count() }} product(s) restored</span>
                @elseif ($record->invoice_type === 'proforma_invoice')
                  <span class="badge bg-label-secondary">No stock was reserved</span>
                @else
                  <span class="badge bg-label-secondary">No tracked stock</span>
                @endif
              </td>
              <td class="text-center">
                <a href="{{ route('admin.deleted-invoices.show', $record) }}"
                  class="btn btn-sm btn-icon btn-label-info" title="View deletion details">
                  <i class="icon-base ti tabler-eye"></i>
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-body-secondary py-5">No deleted invoices found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($records->hasPages())
      <div class="card-body border-top">{{ $records->links() }}</div>
    @endif
  </div>
@endsection
