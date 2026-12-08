@extends('layouts/layoutMaster')

@section('title', 'Delivery Challan ' . $challan->challan_no)

@section('content')
  <div class="row g-4">
    <div class="col-12">@include('components.app-alerts')</div>

    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h4 class="mb-1">{{ $challan->challan_no }}</h4>
        <p class="text-muted mb-0">{{ $challan->challan_date->format('d M Y') }} · {{ $challan->recipient_name }}</p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('delivery-challans.print', $challan) }}" target="_blank" class="btn btn-label-secondary">Print</a>
        <a href="{{ route('delivery-challans.pdf', $challan) }}" class="btn btn-label-secondary">PDF</a>
        @if ($canManage && $challan->status !== 'cancelled')
          <a href="{{ route('delivery-challans.edit', $challan) }}" class="btn btn-primary">Edit</a>
        @endif
        <a href="{{ route('delivery-challans.index') }}" class="btn btn-label-dark">Back</a>
      </div>
    </div>

    <div class="col-xl-8">
      <div class="card mb-4">
        <div class="card-body">
          <div class="row g-4">
            <div class="col-md-4">
              <small class="text-muted d-block">Status</small>
              <span class="badge bg-label-primary mt-1">
                {{ \App\Models\DeliveryChallan::STATUSES[$challan->status] ?? ucfirst($challan->status) }}
              </span>
            </div>
            <div class="col-md-4">
              <small class="text-muted d-block">Purpose</small>
              <div class="fw-semibold">{{ \App\Models\DeliveryChallan::PURPOSES[$challan->purpose] ?? $challan->purpose }}</div>
            </div>
            <div class="col-md-4">
              <small class="text-muted d-block">Branch</small>
              <div class="fw-semibold">{{ optional($challan->branch)->name ?: '-' }}</div>
            </div>
            <div class="col-md-4">
              <small class="text-muted d-block">Invoice Reference</small>
              <div class="fw-semibold">{{ $challan->invoice?->document_no ?: '-' }}</div>
            </div>
            <div class="col-md-6">
              <small class="text-muted d-block">Recipient</small>
              <div class="fw-semibold">{{ $challan->recipient_name }}</div>
              <div>{{ $challan->recipient_phone }}</div>
              <div>{{ $challan->recipient_gstin }}</div>
            </div>
            <div class="col-md-4"><small class="text-muted d-block">Bill To</small><div>{!! nl2br(e($challan->billing_address ?: '-')) !!}</div></div>
            <div class="col-md-4"><small class="text-muted d-block">Shipping</small><div>{!! nl2br(e($challan->shipping_address ?: '-')) !!}</div></div>
            @if ($challan->dispatch_address)
              <div class="col-md-4"><small class="text-muted d-block">Dispatch</small><div>{!! nl2br(e($challan->dispatch_address)) !!}</div></div>
            @endif
            <div class="col-md-6">
              <small class="text-muted d-block">Delivery address</small>
              <div>{{ $challan->delivery_address }}</div>
              <div>{{ $challan->to_place }}, {{ $challan->to_state }} {{ $challan->to_pincode }}</div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>#</th><th>Item</th><th>HSN</th><th>Qty</th><th>Unit</th>
                <th class="text-end">Value</th><th class="text-end">Tax</th><th class="text-end">Total</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($challan->items as $item)
                <tr>
                  <td>{{ $loop->iteration }}</td>
                  <td class="fw-semibold">{{ $item->item_name }}</td>
                  <td>{{ $item->hsn_code ?: '-' }}</td>
                  <td>{{ number_format((float) $item->qty, 3) }}</td>
                  <td>{{ $item->unit_name ?: '-' }}</td>
                  <td class="text-end">{{ number_format((float) $item->taxable_value, 2) }}</td>
                  <td class="text-end">{{ number_format((float) $item->tax_amount, 2) }} ({{ number_format((float) $item->tax_percent, 2) }}%)</td>
                  <td class="text-end fw-semibold">{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
              @endforeach
            </tbody>
            <tfoot>
              <tr><th colspan="7" class="text-end">Subtotal</th><th class="text-end">{{ number_format((float) $challan->subtotal, 2) }}</th></tr>
              <tr><th colspan="7" class="text-end">Tax</th><th class="text-end">{{ number_format((float) $challan->tax_total, 2) }}</th></tr>
              <tr><th colspan="7" class="text-end">Grand Total</th><th class="text-end">{{ number_format((float) $challan->grand_total, 2) }}</th></tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card mb-4">
        <div class="card-header border-bottom"><h5 class="mb-0">Transport</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-5">Mode</dt><dd class="col-7">{{ ucfirst($challan->transport_mode) }}</dd>
            <dt class="col-5">Transporter</dt><dd class="col-7">{{ $challan->transporter_name ?: '-' }}</dd>
            <dt class="col-5">Vehicle</dt><dd class="col-7">{{ $challan->vehicle_no ?: '-' }}</dd>
            <dt class="col-5">Distance</dt><dd class="col-7">{{ $challan->distance_km ? $challan->distance_km . ' km' : '-' }}</dd>
          </dl>
        </div>
      </div>

      @if ($canManage && $challan->status !== 'cancelled')
        <form method="POST" action="{{ route('delivery-challans.destroy', $challan) }}"
          onsubmit="return confirm('Cancel this challan? The audit record will be retained.')">
          @csrf
          @method('DELETE')
          <button class="btn btn-label-danger w-100">Cancel Challan</button>
        </form>
      @endif
    </div>
  </div>
@endsection
