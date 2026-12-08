@extends('layouts/layoutMaster')

@section('title', 'Delivery Challans')

@section('content')
  <div class="row g-4">
    <div class="col-12">@include('components.app-alerts')</div>

    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h4 class="mb-1">Delivery Challans</h4>
        <p class="text-muted mb-0">Create and track partial dispatches against tax invoices.</p>
      </div>
      @if ($canManage)
        <a href="{{ route('delivery-challans.create') }}" class="btn btn-primary">
          <i class="icon-base ti tabler-plus me-1"></i>Create Challan
        </a>
      @endif
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control" value="{{ request('search') }}"
                placeholder="Challan, invoice, or recipient">
            </div>
            @if ($branches->count() > 1)
              <div class="col-md-3">
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select">
                  <option value="">All branches</option>
                  @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>
                      {{ $branch->name }}
                    </option>
                  @endforeach
                </select>
              </div>
            @endif
            <div class="col-md-2">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="">All</option>
                @foreach (\App\Models\DeliveryChallan::STATUSES as $value => $label)
                  <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-1 d-flex align-items-end">
              <button class="btn btn-primary w-100">Go</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Challan</th>
                <th>Date</th>
                <th>Recipient</th>
                <th>Invoice</th>
                <th>Branch</th>
                <th>Items</th>
                <th>Value</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($challans as $challan)
                <tr>
                  <td class="fw-semibold">{{ $challan->challan_no }}</td>
                  <td>{{ $challan->challan_date->format('d-m-Y') }}</td>
                  <td>{{ $challan->recipient_name }}</td>
                  <td>{{ $challan->invoice?->document_no ?: '-' }}</td>
                  <td>{{ optional($challan->branch)->name ?: '-' }}</td>
                  <td>{{ $challan->items_count }}</td>
                  <td>{{ number_format((float) $challan->grand_total, 2) }}</td>
                  <td>
                    <span class="badge bg-label-{{ $challan->status === 'cancelled' ? 'danger' : ($challan->status === 'delivered' ? 'success' : 'primary') }}">
                      {{ \App\Models\DeliveryChallan::STATUSES[$challan->status] ?? ucfirst($challan->status) }}
                    </span>
                  </td>
                  <td class="text-end">
                    <a href="{{ route('delivery-challans.show', $challan) }}" class="btn btn-sm btn-label-info">View</a>
                    @if ($canManage && $challan->status !== 'cancelled')
                      <a href="{{ route('delivery-challans.edit', $challan) }}" class="btn btn-sm btn-primary">Edit</a>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="9" class="text-center text-muted py-5">No Delivery Challans found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-body border-top">{{ $challans->links() }}</div>
      </div>
    </div>
  </div>
@endsection
